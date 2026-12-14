<?php
defined('ABSPATH') || exit;

/**
 * Render and manage the main recovery admin screen.
 */
final class WCCR_Abandoned_Carts_Page
{
	/**
	 * Cards per page in the dashboard list.
	 */
	public const PER_PAGE = 20;

	/** Id of the list form: the cards or rows and, tied to it from above, the bulk action. */
	private const BULK_FORM = 'wccr-bulk-form';

	public function __construct(
		private WCCR_Cart_Repository $cart_repository,
		private WCCR_Email_Log_Repository $email_log_repository,
		private WCCR_Stats_Repository $stats_repository,
		private WCCR_Email_Eligibility_Service $email_eligibility_service,
		private WCCR_Stats_Service $stats_service,
		private WCCR_Audit_Logger $audit_logger,
		private WCCR_Recovery_Service $recovery_service
	) {}

	/**
	 * Handle the delete forms. Runs on the page `load-` hook, before wp-admin prints anything,
	 * so the redirect after deleting can still be sent.
	 */
	public function handle_requests(): void
	{
		$this->maybe_handle_delete();
		$this->maybe_handle_bulk_delete();
	}

	/**
	 * Carts screen with kit pieces: statistics, "Run now" and "Import", sort and view, the list (cards or
	 * a table) inside one bulk form, and the pages.
	 */
	public function render_content(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'woocommerce-cart-recovery'));
		}

		if (! wccr_licencia()->abierto()) {
			(new WCCR_License_Page(wccr_licencia()))->render_content();
			return;
		}

		$sort     = $this->get_current_sort();
		$view     = $this->get_current_view();
		$total    = $this->cart_repository->count_recovery_items();
		$pages    = max(1, (int) ceil($total / self::PER_PAGE));
		$paged    = min($this->get_current_page(), $pages);
		$carts    = $this->cart_repository->list_recovery_items($sort, self::PER_PAGE, ($paged - 1) * self::PER_PAGE);
		$stats    = $this->stats_service->get_stats();

		\VF_Admin_Kit::panel_start(__('Carts', 'woocommerce-cart-recovery'), array('wide' => true));
		$this->render_deleted_notice();
		$this->render_stats_grid($stats);
		$this->render_dashboard_actions();

		// The bulk action, sort and view, the list and the pages in one grey block (white cards inside).
		\VF_Admin_Kit::card_start();

		// One row of controls: on the left the bulk action (it belongs to the list form below, through
		// 'form'), on the right sort and view (a GET form that applies itself when they change).
		\VF_Admin_Kit::listbar_start();
		if (! empty($carts)) {
			\VF_Admin_Kit::bulk_actions(
				array(
					'options'    => array('delete' => __('Delete', 'woocommerce-cart-recovery')),
					'name'       => 'wccr_bulk_action',
					'button'     => __('Apply', 'woocommerce-cart-recovery'),
					'select_all' => __('Select all', 'woocommerce-cart-recovery'),
					'confirm'    => __('Are you sure you want to delete the selected carts?', 'woocommerce-cart-recovery'),
					'form'       => self::BULK_FORM,
				)
			);
		}
		\VF_Admin_Kit::listbar_side();
		$this->render_toolbar($sort, $view);
		\VF_Admin_Kit::listbar_end();

		if (empty($carts)) {
			\VF_Admin_Kit::empty_state(__('There are no carts to recover yet.', 'woocommerce-cart-recovery'));
		} else {
			// One form for the whole list: the boxes of the cards or rows (the bulk action is above, tied by 'form').
			\VF_Admin_Kit::form_start(array('id' => self::BULK_FORM, 'savebar' => false));
			wp_nonce_field('wccr_bulk_delete', 'wccr_bulk_nonce');
			\VF_Admin_Kit::hint(__('Recovery emails will not be sent to deleted carts.', 'woocommerce-cart-recovery'));
			if ('list' === $view) {
				$this->render_list($carts);
			} else {
				$this->render_cards_grid($carts);
			}
			\VF_Admin_Kit::ajax_form_end();
		}

		$this->render_pagination($paged, $pages, $total);
		\VF_Admin_Kit::card_end();
		\VF_Admin_Kit::panel_end();
	}

	/**
	 * Delete multiple recovery items after nonce and capability validation.
	 */
	private function maybe_handle_bulk_delete(): void
	{
		if (! isset($_POST['wccr_bulk_nonce'], $_POST['wccr_cart_ids'])) {
			return;
		}

		// The only bulk action of the kit selector.
		if ('delete' !== sanitize_key(wp_unslash($_POST['wccr_bulk_action'] ?? ''))) {
			return;
		}

		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		if (! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wccr_bulk_nonce'])), 'wccr_bulk_delete')) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		$ids   = array_map('absint', (array) wp_unslash($_POST['wccr_cart_ids']));
		$count = 0;
		foreach ($ids as $cart_id) {
			if ($cart_id <= 0) {
				continue;
			}
			$cart = $this->cart_repository->find_by_id($cart_id);
			if (! $cart) {
				continue;
			}
			WCCR_Pending_Order_Detector::block_reimport(absint($cart['linked_order_id'] ?? 0));
			$this->stats_repository->archive_cart_metrics($cart, $this->email_log_repository->count_sent_for_cart($cart_id));
			$this->email_log_repository->delete_for_cart($cart_id);
			$this->cart_repository->delete_by_id($cart_id);
			$this->audit_logger->log('cart_deleted', 'cart', $cart_id);
			++$count;
		}

		wp_safe_redirect($this->get_dashboard_url(array('wccr_deleted' => 'bulk', 'wccr_deleted_count' => $count)));
		exit;
	}

	/**
	 * Delete a recovery item after nonce and capability validation.
	 */
	private function maybe_handle_delete(): void
	{
		if (! isset($_POST['wccr_delete_cart_id'], $_POST['wccr_delete_nonce'])) {
			return;
		}

		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		$cart_id = absint(wp_unslash($_POST['wccr_delete_cart_id']));
		$nonce   = sanitize_text_field(wp_unslash($_POST['wccr_delete_nonce']));
		if (! wp_verify_nonce($nonce, 'wccr_delete_cart_' . $cart_id)) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		$cart = $this->cart_repository->find_by_id($cart_id);
		if (! $cart) {
			return;
		}

		WCCR_Pending_Order_Detector::block_reimport(absint($cart['linked_order_id'] ?? 0));
		$this->stats_repository->archive_cart_metrics($cart, $this->email_log_repository->count_sent_for_cart($cart_id));
		$this->email_log_repository->delete_for_cart($cart_id);
		$this->cart_repository->delete_by_id($cart_id);
		$this->audit_logger->log('cart_deleted', 'cart', $cart_id);

		wp_safe_redirect($this->get_dashboard_url(array('wccr_deleted' => 'item')));
		exit;
	}

	/**
	 * Success notice after deleting.
	 */
	private function render_deleted_notice(): void
	{
		$deleted = isset($_GET['wccr_deleted']) ? sanitize_key(wp_unslash($_GET['wccr_deleted'])) : '';
		if ('' === $deleted) {
			return;
		}

		if ('bulk' === $deleted) {
			$bulk_count = absint($_GET['wccr_deleted_count'] ?? 0);
			/* translators: %d: number of deleted items */
			$text = sprintf(_n('%d item deleted.', '%d items deleted.', $bulk_count, 'woocommerce-cart-recovery'), $bulk_count);
		} else {
			$text = __('Recovery item deleted.', 'woocommerce-cart-recovery');
		}

		\VF_Admin_Kit::note(esc_html($text), 'success');
	}

	/**
	 * The statistics, one kit figure each.
	 *
	 * @param array<string, float|int> $stats Statistics payload.
	 */
	private function render_stats_grid(array $stats): void
	{
		$rate = (float) $stats['recovery_rate'];

		\VF_Admin_Kit::stats_start();
		\VF_Admin_Kit::stat(number_format_i18n((int) $stats['abandoned']), __('Abandoned carts', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::stat(number_format_i18n((int) $stats['clicked']), __('Recovery clicks', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::stat(number_format_i18n((int) $stats['recovered']), __('Recovered carts', 'woocommerce-cart-recovery'));
		// Site number format and a space before the sign: «9,09 %».
		\VF_Admin_Kit::stat(number_format_i18n($rate, floor($rate) === $rate ? 0 : 2) . ' %', __('Recovery rate', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::stat($this->format_money((float) $stats['revenue']), __('Recovered revenue', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::stat(number_format_i18n((int) $stats['emails_sent']), __('Emails sent', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::stats_end();
	}

	/**
	 * "Run now" and "Import unpaid orders": each its own normal form (works without JavaScript),
	 * handled by WCCR_Settings_Page::maybe_run_now() and maybe_import_unpaid_orders().
	 */
	private function render_dashboard_actions(): void
	{
		$url = $this->get_dashboard_url();

		\VF_Admin_Kit::cols_start(2);
		\VF_Admin_Kit::card_start(__('Scheduled tasks', 'woocommerce-cart-recovery'), __('Runs abandoned-cart detection, unpaid-order sync and recovery email queue immediately.', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::post_button(
			__('Run now', 'woocommerce-cart-recovery'),
			array(
				'form'   => true,
				'url'    => $url,
				'fields' => array(
					'wccr_run_now_nonce' => wp_create_nonce('wccr_run_now'),
					'wccr_run_now'       => '1',
				),
			)
		);
		\VF_Admin_Kit::card_end();
		\VF_Admin_Kit::card_start(__('Unpaid orders', 'woocommerce-cart-recovery'), __('Imports existing pending and failed WooCommerce orders that match the recovery rules.', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::post_button(
			__('Import unpaid orders', 'woocommerce-cart-recovery'),
			array(
				'form'   => true,
				'url'    => $url,
				'fields' => array(
					'wccr_import_unpaid_nonce' => wp_create_nonce('wccr_import_unpaid_orders'),
					'wccr_import_unpaid'       => '1',
				),
			)
		);
		\VF_Admin_Kit::card_end();
		\VF_Admin_Kit::cols_end();
	}

	/**
	 * Sort and view: a GET form that reloads the page. It applies itself when one of them changes
	 * (kit autosubmit); without JavaScript the "Apply" button shows and works.
	 */
	private function render_toolbar(string $sort, string $view): void
	{
		\VF_Admin_Kit::toolbar_start(array('hidden' => array('page' => 'wccr-cart-recovery'), 'autosubmit' => true));
		\VF_Admin_Kit::toolbar_field_start('wccr-sort', __('Sort by', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::select(array('id' => 'wccr-sort', 'name' => 'sort', 'value' => $sort, 'options' => $this->get_sort_options()));
		\VF_Admin_Kit::toolbar_field_end();
		\VF_Admin_Kit::toolbar_field_start('wccr-view', __('View', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::select(array('id' => 'wccr-view', 'name' => 'view', 'value' => $view, 'options' => $this->get_view_options()));
		\VF_Admin_Kit::toolbar_field_end();
		\VF_Admin_Kit::button(__('Apply', 'woocommerce-cart-recovery'), array('type' => 'submit'));
		\VF_Admin_Kit::toolbar_end();
	}

	/**
	 * Cards view: one kit card per cart, with its box for the bulk action.
	 *
	 * @param array<int, array<string, mixed>> $carts Recovery rows.
	 */
	private function render_cards_grid(array $carts): void
	{
		\VF_Admin_Kit::cards_start(array('select' => 'wccr_cart_ids', 'select_label' => __('Select item', 'woocommerce-cart-recovery')));
		foreach ($carts as $cart) {
			$cart_id = absint($cart['id']);
			\VF_Admin_Kit::cards_item(
				array(
					'id'           => 'wccr-cart-' . $cart_id,
					'select'       => (string) $cart_id,
					'badges'       => $this->get_badges($cart),
					'title'        => $this->get_card_title($cart),
					'subtitle'     => $this->get_card_subtitle($cart),
					'amount'       => $this->format_cart_total_label($cart),
					'facts'        => $this->get_card_facts($cart),
					'detail_label' => __('View email details', 'woocommerce-cart-recovery'),
					'detail'       => function () use ($cart): void {
						$this->render_email_steps($cart, false);
					},
					'actions'      => function () use ($cart): void {
						$this->render_delete_button($cart);
					},
				)
			);
		}
		\VF_Admin_Kit::cards_end();
	}

	/**
	 * List view: a kit table with a box per row; the details (data and emails) open under the row.
	 *
	 * @param array<int, array<string, mixed>> $carts Recovery rows.
	 */
	private function render_list(array $carts): void
	{
		$columns = array(
			'status'   => __('Status', 'woocommerce-cart-recovery'),
			'customer' => __('Customer', 'woocommerce-cart-recovery'),
			'total'    => array('label' => __('Total', 'woocommerce-cart-recovery'), 'num' => true),
			'updated'  => __('Last update', 'woocommerce-cart-recovery'),
			'actions'  => __('Actions', 'woocommerce-cart-recovery'),
		);

		\VF_Admin_Kit::table_start($columns, array('select' => 'wccr_cart_ids', 'select_label' => __('Select item', 'woocommerce-cart-recovery'), 'select_all_label' => __('Select all', 'woocommerce-cart-recovery')));
		foreach ($carts as $cart) {
			$badges = $this->get_badges($cart);
			$email  = $this->get_card_subtitle($cart);
			\VF_Admin_Kit::table_row(
				$columns,
				array(
					'status'   => \VF_Admin_Kit::capture(
						static function () use ($badges): void {
							foreach ($badges as $badge) {
								\VF_Admin_Kit::badge($badge['label'], $badge['variant']);
								echo ' ';
							}
						}
					),
					'customer' => '<strong>' . esc_html($this->get_card_title($cart)) . '</strong>' . ('' !== $email ? '<br>' . esc_html($email) : ''),
					'total'    => esc_html($this->format_cart_total_label($cart)),
					'updated'  => esc_html($this->email_eligibility_service->format_gmt_for_display((string) ($cart['updated_at_gmt'] ?? ''))),
					'actions'  => function () use ($cart): void {
						\VF_Admin_Kit::badge(__('View email details', 'woocommerce-cart-recovery'), 'soft', array('toggle' => true));
						echo ' ';
						$this->render_delete_button($cart);
					},
				),
				array(
					'select' => (string) absint($cart['id']),
					'detail' => function () use ($cart): void {
						\VF_Admin_Kit::facts($this->get_card_facts($cart));
						$this->render_email_steps($cart, true);
					},
				)
			);
		}
		\VF_Admin_Kit::table_end();
	}

	/**
	 * Status and origin badges of a cart.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 * @return array<int, array{label:string, variant:string}>
	 */
	private function get_badges(array $cart): array
	{
		$status = (string) $cart['status'];

		return array(
			array('label' => $this->get_status_label($status), 'variant' => $this->get_status_variant($status)),
			array('label' => $this->get_source_badge_label($cart), 'variant' => 'soft'),
		);
	}

	/**
	 * Kit badge tone of a status (same meaning as the colours of the old screen).
	 */
	private function get_status_variant(string $status): string
	{
		$variants = array(
			'abandoned' => 'warning', // Red only for an error.
			'clicked'   => 'primary',
			'recovered' => 'success',
		);

		return $variants[$status] ?? 'soft';
	}

	/**
	 * The data of a cart, "name: value" (the empty ones are not shown).
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 * @return array<int, array<string, string>>
	 */
	private function get_card_facts(array $cart): array
	{
		$date = fn(string $key): string => $this->display_value($this->email_eligibility_service->format_gmt_for_display((string) ($cart[$key] ?? '')));

		return array(
			array('label' => __('Source', 'woocommerce-cart-recovery'), 'value' => $this->get_source_label($cart)),
			$this->get_order_fact(__('Linked order', 'woocommerce-cart-recovery'), absint($cart['linked_order_id'] ?? 0)),
			$this->get_order_fact(__('Order', 'woocommerce-cart-recovery'), absint($cart['recovered_order_id'] ?? 0)),
			array('label' => __('Last error', 'woocommerce-cart-recovery'), 'value' => $this->display_value($this->get_last_error_label($cart))),
			array('label' => __('Created', 'woocommerce-cart-recovery'), 'value' => $date('abandoned_at_gmt')),
			array('label' => __('Order date', 'woocommerce-cart-recovery'), 'value' => 'order' === ($cart['primary_source'] ?? '') ? $date('created_at_gmt') : ''),
			array('label' => __('Last update', 'woocommerce-cart-recovery'), 'value' => $date('updated_at_gmt')),
			array('label' => __('Next email', 'woocommerce-cart-recovery'), 'value' => $date('next_email_at_gmt')),
			array('label' => __('Closed because', 'woocommerce-cart-recovery'), 'value' => '' !== (string) ($cart['closed_reason'] ?? '') ? $this->get_closed_reason_label((string) $cart['closed_reason']) : ''),
		);
	}

	/**
	 * An order as a fact: "#123" linked to its edit screen, or nothing without an order.
	 *
	 * @return array<string, string>
	 */
	private function get_order_fact(string $label, int $order_id): array
	{
		if (! $order_id) {
			return array('label' => $label, 'value' => '');
		}

		return array(
			'label' => $label,
			'value' => '#' . $order_id,
			'url'   => (string) get_edit_post_link($order_id, 'raw'),
		);
	}

	/**
	 * "-" means no value: the facts leave it out.
	 */
	private function display_value(string $value): string
	{
		return '-' === trim($value) ? '' : $value;
	}

	/**
	 * "Delete" of one cart: a normal POST built by the kit after its confirmation (it sits inside the
	 * bulk form, so it cannot be a form of its own).
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function render_delete_button(array $cart): void
	{
		$cart_id = absint($cart['id']);

		\VF_Admin_Kit::post_button(
			__('Delete', 'woocommerce-cart-recovery'),
			array(
				'url'            => $this->get_dashboard_url(),
				'fields'         => array(
					'wccr_delete_cart_id' => (string) $cart_id,
					'wccr_delete_nonce'   => wp_create_nonce('wccr_delete_cart_' . $cart_id),
				),
				'small'          => true,
				'variant'        => 'danger',
				'confirm'        => __('Delete this recovery item?', 'woocommerce-cart-recovery'),
				'confirm_title'  => __('Delete', 'woocommerce-cart-recovery'),
				'confirm_ok'     => __('Delete', 'woocommerce-cart-recovery'),
				'confirm_danger' => true,
			)
		);
	}

	/**
	 * The three emails of a cart, one box each: its data and the button that copies its recovery URL.
	 *
	 * @param array<string, mixed> $cart    Recovery row.
	 * @param bool                 $columns Three boxes in one line (list view) or one under another (cards).
	 */
	private function render_email_steps(array $cart, bool $columns): void
	{
		$sent_logs = $this->email_log_repository->get_sent_logs_for_cart(absint($cart['id']));

		if ($columns) {
			\VF_Admin_Kit::cols_start(3);
		}
		foreach (array(1, 2, 3) as $step) {
			$log = $sent_logs[$step] ?? array();
			\VF_Admin_Kit::subcard_start();
			/* translators: %d: email step number */
			\VF_Admin_Kit::text('<strong>' . esc_html(sprintf(__('Email %d', 'woocommerce-cart-recovery'), $step)) . '</strong>');
			\VF_Admin_Kit::facts($this->get_email_step_items($cart, $step, $log));
			\VF_Admin_Kit::button(
				__('Copy URL', 'woocommerce-cart-recovery'),
				array(
					'small' => true,
					'attrs' => array('data-vf-copy' => $this->recovery_service->build_recovery_url(absint($cart['id']), (string) ($log['coupon_code'] ?? '') ?: null, $step)),
				)
			);
			\VF_Admin_Kit::subcard_end();
		}
		if ($columns) {
			\VF_Admin_Kit::cols_end();
		}
	}

	/**
	 * The pages under the list (nothing with a single page).
	 */
	private function render_pagination(int $paged, int $pages, int $total): void
	{
		if ($pages < 2) {
			return;
		}

		\VF_Admin_Kit::pager(
			array(
				'current' => $paged,
				'total'   => $pages,
				// The kit puts the number where %d is; a placeholder first, so no URL encoding turns it into %25d.
				'url'     => str_replace('wccr_page_number', '%d', $this->get_dashboard_url(array('paged' => 'wccr_page_number'))),
				/* translators: 1: current page, 2: total pages, 3: total items */
				'summary' => sprintf(__('Page %1$d of %2$d (%3$d items)', 'woocommerce-cart-recovery'), $paged, $pages, $total),
			)
		);
	}

	/**
	 * Get the current page number from the request (1 or more).
	 */
	private function get_current_page(): int
	{
		return isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
	}

	/**
	 * Get the current sort key from the request.
	 */
	private function get_current_sort(): string
	{
		$sort = isset($_GET['sort']) ? sanitize_key(wp_unslash($_GET['sort'])) : 'recent';
		return array_key_exists($sort, $this->get_sort_options()) ? $sort : 'recent';
	}

	/**
	 * Return supported sort options.
	 *
	 * @return array<string, string>
	 */
	private function get_sort_options(): array
	{
		return array(
			'recent'    => __('Most recent', 'woocommerce-cart-recovery'),
			'oldest'    => __('Oldest first', 'woocommerce-cart-recovery'),
			'abandoned' => __('Abandoned date', 'woocommerce-cart-recovery'),
			'email'     => __('Email A-Z', 'woocommerce-cart-recovery'),
			'status'    => __('Status', 'woocommerce-cart-recovery'),
			'purchased' => __('Purchased first', 'woocommerce-cart-recovery'),
		);
	}

	/**
	 * Return supported view options.
	 *
	 * @return array<string, string>
	 */
	private function get_view_options(): array
	{
		return array(
			'grid' => __('Cards', 'woocommerce-cart-recovery'),
			'list' => __('List', 'woocommerce-cart-recovery'),
		);
	}

	/**
	 * Build the dashboard URL preserving current sort.
	 *
	 * @param array<string, scalar> $args Extra query args.
	 */
	private function get_dashboard_url(array $args = array()): string
	{
		return add_query_arg(
			array_merge(
				array(
					'page' => 'wccr-cart-recovery',
					'sort' => $this->get_current_sort(),
					'view' => $this->get_current_view(),
				),
				$args
			),
			admin_url('admin.php')
		);
	}

	/**
	 * Return the current card layout mode.
	 */
	private function get_current_view(): string
	{
		$user_id = get_current_user_id();
		$view    = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : '';

		if (array_key_exists($view, $this->get_view_options())) {
			if ($user_id > 0) {
				update_user_meta($user_id, 'wccr_admin_view', $view);
			}

			return $view;
		}

		$stored_view = $user_id > 0 ? get_user_meta($user_id, 'wccr_admin_view', true) : '';
		return is_string($stored_view) && array_key_exists($stored_view, $this->get_view_options()) ? $stored_view : 'grid';
	}

	/**
	 * Get a human-friendly purchase label.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function get_card_title(array $cart): string
	{
		$name = trim((string) ($cart['customer_name'] ?? ''));
		if ('' !== $name) {
			return $name;
		}

		return ! empty($cart['email']) ? (string) $cart['email'] : __('No email', 'woocommerce-cart-recovery');
	}

	/**
	 * The email under the title, unless the title already is the email (a cart without a name).
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function get_card_subtitle(array $cart): string
	{
		$email = ! empty($cart['email']) ? (string) $cart['email'] : __('No email', 'woocommerce-cart-recovery');

		return $email === $this->get_card_title($cart) ? '' : $email;
	}

	/**
	 * Return a translated reason for closed cases.
	 */
	private function get_closed_reason_label(string $reason): string
	{
		$labels = array(
			'purchased'        => __('Bought before abandoning', 'woocommerce-cart-recovery'),
			'partial_purchase' => __('Bought part of the cart', 'woocommerce-cart-recovery'),
			'unsubscribed'     => __('Customer unsubscribed', 'woocommerce-cart-recovery'),
			'send_failed'      => __('Email could not be sent (3 attempts)', 'woocommerce-cart-recovery'),
			'not_recoverable'  => __('Cart cannot be recovered', 'woocommerce-cart-recovery'),
		);

		return $labels[$reason] ?? $reason;
	}

	/**
	 * Return a translated status label.
	 */
	private function get_status_label(string $status): string
	{
		$labels = array(
			'active'    => __('Waiting', 'woocommerce-cart-recovery'),
			'abandoned' => __('Abandoned', 'woocommerce-cart-recovery'),
			'clicked'   => __('Clicked', 'woocommerce-cart-recovery'),
			'recovered' => __('Recovered', 'woocommerce-cart-recovery'),
			'closed'    => __('Closed', 'woocommerce-cart-recovery'),
		);

		return $labels[$status] ?? $status;
	}

	/**
	 * Get a translated source label for the current recovery row.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function get_source_label(array $cart): string
	{
		$source = (string) ($cart['primary_source'] ?? 'cart');
		$labels = array(
			'cart'  => __('Cart', 'woocommerce-cart-recovery'),
			'order' => __('Order', 'woocommerce-cart-recovery'),
		);

		return $labels[$source] ?? $source;
	}

	/**
	 * Return a short origin label for the card header badge.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function get_source_badge_label(array $cart): string
	{
		$source = (string) ($cart['primary_source'] ?? 'cart');

		if ('order' === $source) {
			return __('Imported', 'woocommerce-cart-recovery');
		}

		return __('Captured', 'woocommerce-cart-recovery');
	}

	/**
	 * Return the latest email error for one cart when available.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function get_last_error_label(array $cart): string
	{
		$error = trim($this->email_log_repository->get_last_error_for_cart(absint($cart['id'])));
		return '' !== $error ? $error : '-';
	}

	/**
	 * Return whether the selected email step is the one that received the click.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function get_step_clicked_label(array $cart, int $step, array $log): string
	{
		if (! empty($log['clicked_at_gmt'])) {
			return __('Yes', 'woocommerce-cart-recovery');
		}

		$clicked_step = absint($cart['clicked_step'] ?? 0);
		if ($clicked_step < 1) {
			return __('No', 'woocommerce-cart-recovery');
		}

		return $clicked_step === $step
			? __('Yes', 'woocommerce-cart-recovery')
			: __('No', 'woocommerce-cart-recovery');
	}

	/**
	 * Build the compact list of visible values for one email step.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 * @param array<string, mixed> $log  Step log row.
	 * @return array<int, array<string, string>>
	 */
	private function get_email_step_items(array $cart, int $step, array $log): array
	{
		$items   = array();
		$is_sent = ! empty($log);

		$items[] = array(
			'label' => __('Sent', 'woocommerce-cart-recovery'),
			'value' => $is_sent ? __('Yes', 'woocommerce-cart-recovery') : __('No', 'woocommerce-cart-recovery'),
		);

		$sent_at = $this->email_eligibility_service->format_gmt_for_display((string) ($log['sent_at_gmt'] ?? ''));
		if ('-' !== $sent_at) {
			$items[] = array(
				'label' => __('Sent at', 'woocommerce-cart-recovery'),
				'value' => $sent_at,
			);
		}

		$coupon_code = (string) ($log['coupon_code'] ?? '');
		if ('' !== $coupon_code) {
			$items[] = array(
				'label' => __('Coupon', 'woocommerce-cart-recovery'),
				'value' => $coupon_code,
			);
		}

		$items[] = array(
			'label' => __('Clicked', 'woocommerce-cart-recovery'),
			'value' => $this->get_step_clicked_label($cart, $step, $log),
		);

		$resolved = array(
			'label' => __('Resolved', 'woocommerce-cart-recovery'),
			'value' => $this->get_step_resolved_label($cart, $step),
		);
		if ($this->is_resolved_step($cart, $step)) {
			$resolved['badge'] = 'success';
		}
		$items[] = $resolved;

		return $items;
	}

	/**
	 * Return whether the recovery flow was completed.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function get_step_resolved_label(array $cart, int $step): string
	{
		if (! $this->is_resolved_step($cart, $step)) {
			return __('No', 'woocommerce-cart-recovery');
		}

		$total    = isset($cart['recovered_total']) && '' !== (string) $cart['recovered_total']
			? (float) $cart['recovered_total']
			: (float) ($cart['cart_total'] ?? 0);
		$currency = (string) ($cart['currency'] ?? '');
		$formatted = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(html_entity_decode(wc_price($total, array('currency' => $currency)), ENT_QUOTES, 'UTF-8'))));

		return sprintf(
			/* translators: %s: recovered amount. */
			__('Yes (%s)', 'woocommerce-cart-recovery'),
			$formatted
		);
	}

	/**
	 * Determine whether the provided email step is the one that recovered the order.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function is_resolved_step(array $cart, int $step): bool
	{
		return 'recovered' === (string) ($cart['status'] ?? '') && absint($cart['clicked_step'] ?? 0) === $step;
	}

	/**
	 * Return a consistent plain-text money label for the cart total.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	private function format_cart_total_label(array $cart): string
	{
		$formatted = wc_price(
			(float) ($cart['cart_total'] ?? 0),
			array('currency' => (string) ($cart['currency'] ?? ''))
		);

		return trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(html_entity_decode($formatted, ENT_QUOTES, 'UTF-8'))));
	}

	/**
	 * A plain-text money amount (for the statistics).
	 */
	private function format_money(float $amount): string
	{
		return trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(html_entity_decode(wc_price($amount), ENT_QUOTES, 'UTF-8'))));
	}
}
