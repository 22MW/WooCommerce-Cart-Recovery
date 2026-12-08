<?php
defined('ABSPATH') || exit;

/**
 * Detect unpaid WooCommerce orders that should enter the recovery flow.
 */
final class WCCR_Pending_Order_Detector
{
	/**
	 * Order meta set when the recovery row of an order is deleted: the order is never imported again.
	 */
	public const IMPORT_BLOCKED_META = '_wccr_import_blocked';

	/**
	 * Order meta set once the unpaid order sync has reviewed an order: the periodic sync skips it afterwards.
	 */
	public const REVIEWED_META = '_wccr_reviewed';

	private const SYNC_LIMIT   = 50;
	private const IMPORT_LIMIT = 200;

	public function __construct(
		private WCCR_Cart_Repository $cart_repository,
		private WCCR_Locale_Resolver_Manager $locale_resolver,
		private WCCR_Settings_Repository $settings_repository,
		private WCCR_Exclusion_Service $exclusion_service
	) {}

	/**
	 * Register order hooks used by the recovery flow.
	 */
	public function register_hooks(): void
	{
		add_action('woocommerce_checkout_order_processed', WCCR_Safe_Hooks::wrap(array($this, 'link_recovered_order')), 30, 1);
		add_action('woocommerce_store_api_checkout_order_processed', WCCR_Safe_Hooks::wrap(array($this, 'link_recovered_store_api_order')), 30, 1);
		add_action('woocommerce_order_status_failed', WCCR_Safe_Hooks::wrap(array($this, 'capture_failed_order')), 20, 1);
		add_action('woocommerce_order_status_on-hold', WCCR_Safe_Hooks::wrap(array($this, 'mark_order_recovered')), 20, 1);
		add_action('woocommerce_order_status_processing', WCCR_Safe_Hooks::wrap(array($this, 'mark_order_recovered')), 20, 1);
		add_action('woocommerce_order_status_completed', WCCR_Safe_Hooks::wrap(array($this, 'mark_order_recovered')), 20, 1);
		add_action('woocommerce_payment_complete', WCCR_Safe_Hooks::wrap(array($this, 'mark_order_recovered')), 20, 1);
	}

	/**
	 * Sync stale pending or failed orders into the recovery table.
	 */
	public function sync_stale_pending_orders(): void
	{
		$this->sync_unpaid_orders(false);
	}

	/**
	 * Manually import existing pending and failed orders into the recovery table.
	 *
	 * @return array{reviewed:int,imported:int,merged:int,updated:int,skipped:int}
	 */
	public function import_existing_unpaid_orders(): array
	{
		return $this->sync_unpaid_orders(true);
	}

	/**
	 * Sync eligible pending and failed orders into the recovery table.
	 *
	 * @return array{reviewed:int,imported:int,merged:int,updated:int,skipped:int}
	 */
	private function sync_unpaid_orders(bool $manual_import): array
	{
		$results  = $this->get_empty_import_results();
		$settings = $this->settings_repository->get();
		$minutes  = max(1, absint($settings['abandon_after_minutes'] ?? 60));

		$query = array(
			'status'       => array('pending', 'failed'),
			'orderby'      => 'date',
			'date_created' => '<=' . gmdate('Y-m-d H:i:s', time() - ($minutes * MINUTE_IN_SECONDS)),
			'return'       => 'ids',
		);

		if (! $manual_import) {
			// Numeric range: the only format WooCommerce compares to the second on both storages.
			$query['date_created'] = WCCR_Installer::order_sync_cutoff() . '...' . (time() - ($minutes * MINUTE_IN_SECONDS));
		}

		$orders = $manual_import ? $this->get_manual_import_order_ids($query) : $this->get_unreviewed_order_ids($query);

		foreach ($orders as $order_id) {
			++$results['reviewed'];
			$outcome = $this->capture_unpaid_order(absint($order_id), true);
			if ('deferred' !== $outcome) {
				$this->mark_order_as_reviewed(absint($order_id));
			}

			if (isset($results[$outcome])) {
				++$results[$outcome];
				continue;
			}

			++$results['skipped'];
		}

		return $results;
	}

	/**
	 * Oldest orders the periodic sync has not reviewed yet, so the backlog drains round after round.
	 *
	 * @param array<string, mixed> $query Base order query.
	 * @return array<int, int>
	 */
	private function get_unreviewed_order_ids(array $query): array
	{
		$query['limit'] = self::SYNC_LIMIT;
		$query['order'] = 'ASC';

		return $this->query_orders_by_meta($query, array($this->meta_clause(self::REVIEWED_META)));
	}

	/**
	 * Orders for the manual import, newest first. Imported and blocked orders never use the quota.
	 * Never reviewed orders go first; the remaining quota is used to review older decisions again.
	 *
	 * @param array<string, mixed> $query Base order query.
	 * @return array<int, int>
	 */
	private function get_manual_import_order_ids(array $query): array
	{
		$query['limit'] = self::IMPORT_LIMIT;
		$query['order'] = 'DESC';

		$importable = array(
			$this->meta_clause(self::IMPORT_BLOCKED_META),
			$this->meta_clause('_wccr_managed_unpaid_order'),
			$this->meta_clause('_wccr_recovered_cart_id'),
		);

		$ids       = $this->query_orders_by_meta($query, array_merge($importable, array($this->meta_clause(self::REVIEWED_META))));
		$remaining = self::IMPORT_LIMIT - count($ids);

		// Both queries run before any order is processed, so they cannot overlap.
		if ($remaining > 0) {
			$query['limit'] = $remaining;
			$ids            = array_merge(
				$ids,
				$this->query_orders_by_meta($query, array_merge($importable, array($this->meta_clause(self::REVIEWED_META, 'EXISTS'))))
			);
		}

		return $ids;
	}

	/**
	 * @return array{key:string,compare:string}
	 */
	private function meta_clause(string $key, string $compare = 'NOT EXISTS'): array
	{
		return array(
			'key'     => $key,
			'compare' => $compare,
		);
	}

	/**
	 * Run an order query filtered by order meta on both order storages.
	 *
	 * HPOS reads `meta_query` directly. The legacy posts storage silently ignores it, so there
	 * the clauses travel in an own query var and are added through the data store filter.
	 *
	 * @param array<string, mixed>                          $query   Order query.
	 * @param array<int, array{key:string,compare:string}>  $clauses Meta clauses, all required.
	 * @return array<int, int>
	 */
	private function query_orders_by_meta(array $query, array $clauses): array
	{
		if (
			class_exists('\Automattic\WooCommerce\Utilities\OrderUtil')
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
		) {
			$query['meta_query'] = $clauses;
			return wc_get_orders($query);
		}

		$query['wccr_meta_query'] = $clauses;

		add_filter('woocommerce_order_data_store_cpt_get_orders_query', array($this, 'add_posts_storage_meta_query'), 10, 2);
		$ids = wc_get_orders($query);
		remove_filter('woocommerce_order_data_store_cpt_get_orders_query', array($this, 'add_posts_storage_meta_query'), 10);

		return $ids;
	}

	/**
	 * Add the plugin meta clauses to the legacy posts storage order query.
	 *
	 * @param array<string, mixed> $wp_query_args WP_Query arguments.
	 * @param array<string, mixed> $query_vars    Order query vars.
	 * @return array<string, mixed>
	 */
	public function add_posts_storage_meta_query(array $wp_query_args, array $query_vars): array
	{
		foreach ((array) ($query_vars['wccr_meta_query'] ?? array()) as $clause) {
			$wp_query_args['meta_query'][] = $clause;
		}

		return $wp_query_args;
	}

	/**
	 * Flag an unpaid order as reviewed.
	 */
	private function mark_order_as_reviewed(int $order_id): void
	{
		$order = wc_get_order($order_id);
		if (! $order || ! in_array($order->get_status(), array('pending', 'failed'), true) || absint($order->get_meta(self::REVIEWED_META, true))) {
			return;
		}

		self::write_order_meta($order, self::REVIEWED_META, 1);
	}

	/**
	 * Write one plugin mark on an order without saving the order or touching its modification date.
	 *
	 * Every plugin write on orders goes through here. Only the meta row is written: a full save
	 * would fire the "order updated" hooks and webhooks. On HPOS a meta write alone would still
	 * save the order and bump the modification date, which WooCommerce uses to cancel unpaid
	 * orders, so that is switched off for this write.
	 *
	 * @param mixed $value Meta value.
	 */
	public static function write_order_meta(WC_Order $order, string $key, $value): void
	{
		$order->update_meta_data($key, $value);

		$no_order_save = static fn(): bool => false;
		add_filter('woocommerce_orders_table_datastore_should_save_after_meta_change', $no_order_save, PHP_INT_MAX);

		try {
			$order->save_meta_data();
		} finally {
			remove_filter('woocommerce_orders_table_datastore_should_save_after_meta_change', $no_order_save, PHP_INT_MAX);
		}
	}

	/**
	 * Capture a failed order immediately.
	 */
	public function capture_failed_order(int $order_id): void
	{
		$this->capture_unpaid_order($order_id, false);
	}

	/**
	 * Capture an unpaid order if it should be treated as abandoned.
	 *
	 * Returns the repository outcome, 'skipped' for a settled decision, or 'deferred' when the
	 * order must be looked at again (still too recent, or its recovery row was not stored).
	 */
	private function capture_unpaid_order(int $order_id, bool $respect_age): string
	{
		$order = wc_get_order($order_id);
		if (! $order || ! in_array($order->get_status(), array('pending', 'failed'), true)) {
			return 'skipped';
		}

		if (absint($order->get_meta(self::IMPORT_BLOCKED_META, true))) {
			return 'skipped';
		}

		if ($this->cart_repository->has_linked_order_row($order_id)) {
			return 'skipped';
		}

		if (absint($order->get_meta('_wccr_recovered_cart_id', true))) {
			return 'skipped';
		}

		if ($respect_age) {
			$settings = $this->settings_repository->get();
			$minutes  = max(1, absint($settings['abandon_after_minutes'] ?? 60));
			$created  = $order->get_date_created();

			if ($created && $created->getTimestamp() > time() - ($minutes * MINUTE_IN_SECONDS)) {
				return 'deferred';
			}
		}

		$items = $this->get_order_items_snapshot($order);

		if (empty($items)) {
			return 'skipped';
		}

		if ($this->exclusion_service->payload_is_excluded($items)) {
			return 'skipped';
		}

		$user_id    = $order->get_user_id() ? absint($order->get_user_id()) : null;
		$email      = $order->get_billing_email() ? sanitize_email($order->get_billing_email()) : null;
		$order_date = $order->get_date_created();
		$order_ts   = $order_date ? $order_date->getTimestamp() : 0;

		if ($email && $order_ts && $this->customer_has_later_completed_order($email, $order_ts)) {
			return 'skipped';
		}

		if ($email && $this->cart_repository->has_open_recovery_row_for_email($email)) {
			return 'skipped';
		}

		if (WCCR_Unsubscribe::is_unsubscribed($email)) {
			return 'skipped';
		}

		$name   = trim(trim((string) $order->get_billing_first_name()) . ' ' . trim((string) $order->get_billing_last_name()));
		$locale = $order->get_meta('_wccr_locale', true);
		$locale = is_string($locale) && '' !== $locale ? sanitize_text_field($locale) : sanitize_text_field($this->locale_resolver->resolve_locale($user_id));

		$order_date_gmt = $order_date ? $order_date->date('Y-m-d H:i:s') : '';

		$result = $this->cart_repository->upsert_unpaid_order(
			absint($order->get_id()),
			$user_id,
			$email,
			'' !== $name ? $name : null,
			$locale,
			$items,
			(float) $order->get_total('edit'),
			$order->get_currency(),
			$order_date_gmt,
		);

		// The repository does not report database errors: without a stored row, retry later.
		if (! $this->cart_repository->has_linked_order_row($order_id)) {
			return 'deferred';
		}

		$this->mark_order_as_plugin_managed($order);
		return $result;
	}

	/**
	 * Mark a linked recovery cart as recovered once the order is paid.
	 */
	public function mark_order_recovered(int $order_id): void
	{
		$order = wc_get_order($order_id);
		if (! $order) {
			return;
		}

		$cart_id = $this->resolve_recovered_cart_id($order);
		if (! $cart_id) {
			return;
		}

		// Four hooks end up here: a case already recovered by this order is not recovered again.
		$cart = $this->cart_repository->find_by_id($cart_id);
		if ($cart && 'recovered' === ($cart['status'] ?? '') && absint($cart['recovered_order_id'] ?? 0) === $order_id) {
			return;
		}

		$this->cart_repository->mark_recovered_order($cart_id, absint($order_id), (float) $order->get_total('edit'));
		do_action('wccr_cart_recovered', $cart_id, $order_id);
	}

	/**
	 * Link a newly created order to the clicked recovery cart in session.
	 */
	public function link_recovered_order(int $order_id): void
	{
		$order = wc_get_order($order_id);
		if (! $order) {
			return;
		}

		$this->link_recovered_order_object($order);
	}

	/**
	 * Link a newly created Store API order to the clicked recovery cart in session.
	 *
	 * @param mixed $order WooCommerce order object.
	 */
	public function link_recovered_store_api_order($order): void
	{
		if (! $order) {
			return;
		}

		if (! $order instanceof WC_Order) {
			return;
		}

		$this->link_recovered_order_object($order);
	}

	/**
	 * Link a WooCommerce order object to the current recovered cart in session.
	 */
	private function link_recovered_order_object(WC_Order $order): void
	{
		if (! function_exists('WC') || ! WC()->session) {
			return;
		}

		$cart_id = absint(WC()->session->get('wccr_recovered_cart_id', 0));
		if (! $cart_id) {
			return;
		}

		self::write_order_meta($order, '_wccr_recovered_cart_id', $cart_id);
		$this->clear_recovery_session();
	}

	/**
	 * Build a normalized item snapshot from a WooCommerce order.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_order_items_snapshot(WC_Order $order): array
	{
		return WCCR_Order_Snapshot_Builder::from_order($order);
	}

	/**
	 * Flag a WooCommerce order so the unpaid order sync never imports it again.
	 *
	 * Called when the recovery row linked to the order is deleted. Only order meta is
	 * written: the order itself, its status and its data are never changed or deleted.
	 */
	public static function block_reimport(int $order_id): void
	{
		$order = $order_id ? wc_get_order($order_id) : null;
		if (! $order || absint($order->get_meta(self::IMPORT_BLOCKED_META, true))) {
			return;
		}

		self::write_order_meta($order, self::IMPORT_BLOCKED_META, 1);
	}

	/**
	 * Mark an unpaid WooCommerce order as owned by the recovery plugin flow.
	 */
	private function mark_order_as_plugin_managed(WC_Order $order): void
	{
		self::write_order_meta($order, '_wccr_managed_unpaid_order', 1);
	}

	/**
	 * Resolve the recovery row that should be marked as paid.
	 */
	private function resolve_recovered_cart_id(WC_Order $order): int
	{
		$cart_id = absint($order->get_meta('_wccr_recovered_cart_id', true));
		if ($cart_id) {
			return $cart_id;
		}

		$linked_cart = $this->cart_repository->find_by_linked_order_id(absint($order->get_id()));
		return $linked_cart ? absint($linked_cart['id'] ?? 0) : 0;
	}

	/**
	 * Clear the temporary session flag once the recovery cart is linked to an order.
	 */
	private function clear_recovery_session(): void
	{
		if (function_exists('WC') && WC()->session) {
			WC()->session->__unset('wccr_recovered_cart_id');
		}
	}

	/**
	 * Return true if the customer has a later completed/processing/on-hold order.
	 */
	private function customer_has_later_completed_order(string $email, int $order_timestamp): bool
	{
		$later_orders = wc_get_orders(
			array(
				'billing_email' => $email,
				'status'        => array('completed', 'processing', 'on-hold'),
				// Numeric: a date string would be compared by day, counting earlier same-day purchases.
				'date_created'  => '>=' . ($order_timestamp + 1),
				'limit'         => 1,
				'return'        => 'ids',
			)
		);

		return ! empty($later_orders);
	}

	/**
	 * Return the default import counters structure.
	 *
	 * @return array{reviewed:int,imported:int,merged:int,updated:int,skipped:int}
	 */
	private function get_empty_import_results(): array
	{
		return array(
			'reviewed' => 0,
			'imported' => 0,
			'merged'   => 0,
			'updated'  => 0,
			'skipped'  => 0,
		);
	}
}
