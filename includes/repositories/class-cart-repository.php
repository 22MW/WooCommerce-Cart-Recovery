<?php
defined('ABSPATH') || exit;

/**
 * Repository for abandoned cart persistence and recovery queries.
 */
final class WCCR_Cart_Repository
{
	private string $table;

	public function __construct()
	{
		global $wpdb;
		$this->table = $wpdb->prefix . 'wccr_abandoned_carts';
	}

	/**
	 * Create or update the currently open cart for the session/customer.
	 *
	 * @param string      $session_key    WooCommerce session key.
	 * @param int|null    $user_id        Current user ID.
	 * @param string|null $email          Captured email.
	 * @param string|null $customer_name  Captured customer name.
	 * @param string      $locale         Resolved locale.
	 * @param array       $cart_payload   Serialized cart items.
	 * @param float       $cart_total     Cart total.
	 * @param string      $currency       Cart currency.
	 * @param string      $source         Capture source.
	 */
	public function upsert_active_cart(string $session_key, ?int $user_id, ?string $email, ?string $customer_name, string $locale, array $cart_payload, float $cart_total, string $currency, string $source = 'classic'): void
	{
		$cart_hash   = $this->build_cart_hash($cart_payload, $cart_total);
		$existing_id = $this->find_open_cart_id($session_key, $email, $cart_hash, $cart_total);
		$existing    = $existing_id ? $this->find_by_id($existing_id) : null;
		$now_gmt     = gmdate('Y-m-d H:i:s');
		$data        = $this->build_cart_row_data($session_key, $user_id, $email, $customer_name, $locale, $cart_payload, $cart_total, $currency, $source, 'cart', null, false, $cart_hash, $now_gmt);

		if ($existing) {
			$this->update_existing_open_cart(absint($existing_id), $existing, $data, $cart_hash, $now_gmt, false);
			return;
		}

		$this->insert_new_active_cart($data, $now_gmt);
	}

	/**
	 * Create or update a recovery row backed by a pending or failed order.
	 *
	 * @param int         $order_id       WooCommerce order ID.
	 * @param int|null    $user_id        Customer user ID.
	 * @param string|null $email          Billing email.
	 * @param string|null $customer_name  Billing name.
	 * @param string      $locale         Resolved locale.
	 * @param array       $cart_payload   Order line snapshot.
	 * @param float       $cart_total     Order total.
	 * @param string      $currency       Order currency.
	 */
	public function upsert_unpaid_order(int $order_id, ?int $user_id, ?string $email, ?string $customer_name, string $locale, array $cart_payload, float $cart_total, string $currency, string $order_date_gmt = ''): string
	{
		$cart_hash   = $this->build_cart_hash($cart_payload, $cart_total);
		$existing_id = $this->find_merge_candidate_for_order($order_id, $email, $cart_hash, $cart_total);
		$existing    = $existing_id ? $this->find_by_id($existing_id) : null;
		$now_gmt     = gmdate('Y-m-d H:i:s');
		$data        = $this->build_cart_row_data('order_' . $order_id, $user_id, $email, $customer_name, $locale, $cart_payload, $cart_total, $currency, 'order_pending', 'order', $order_id, (bool) $existing, $cart_hash, $now_gmt);

		if ($existing) {
			$this->update_existing_open_cart($existing_id, $existing, $data, $cart_hash, $now_gmt, true);
			return ! empty($existing['linked_order_id']) ? 'updated' : 'merged';
		}

		$this->insert_new_abandoned_order_cart($data, $now_gmt, $order_date_gmt);
		return 'imported';
	}

	/**
	 * Return true if an open order-backed recovery row already exists for this email.
	 */
	public function has_open_recovery_row_for_email(string $email): bool
	{
		global $wpdb;

		if ('' === $email) {
			return false;
		}

		$email_hash = self::compute_email_hash($email);

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$this->table} WHERE email_hash = %s AND status IN ('abandoned','clicked') AND primary_source = 'order' LIMIT 1",
				$email_hash
			)
		);
	}

	/**
	 * Find a cart row by ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public function find_by_id(int $id): ?array
	{
		global $wpdb;

		$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table} WHERE id = %d", $id), ARRAY_A);
		return $row ? $this->hydrate_row_from_linked_order($this->decrypt_row($row)) : null;
	}

	/**
	 * Find a recovery row by linked WooCommerce order ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public function find_by_linked_order_id(int $order_id): ?array
	{
		$cart_id = $this->find_any_linked_order_cart_id($order_id);
		return $cart_id ? $this->find_by_id($cart_id) : null;
	}

	/**
	 * Check whether a recovery row already exists for a linked WooCommerce order.
	 */
	public function has_linked_order_row(int $order_id): bool
	{
		return $this->find_any_linked_order_cart_id($order_id) > 0;
	}

	/**
	 * Mark a cart as recovered without order linkage.
	 */
	public function mark_recovered(int $id): void
	{
		$this->update_status(
			array(
				'status'           => 'recovered',
				'recovered_at_gmt' => gmdate('Y-m-d H:i:s'),
				'next_email_at_gmt' => null, // [TF 2026-11-27] caso recuperado: sin próxima hora
				'sequence_done'     => 1,
				'updated_at_gmt'   => gmdate('Y-m-d H:i:s'),
			),
			array('id' => $id)
		);
	}

	/**
	 * Mark a cart as recovered and attach the resulting order.
	 */
	public function mark_recovered_order(int $id, int $order_id, ?float $recovered_total = null): void
	{
		$data = array(
			'status'             => 'recovered',
			'recovered_at_gmt'   => gmdate('Y-m-d H:i:s'),
			'next_email_at_gmt'  => null, // [TF 2026-11-27] caso recuperado: sin próxima hora
			'sequence_done'      => 1,
			'recovered_order_id' => $order_id,
			'updated_at_gmt'     => gmdate('Y-m-d H:i:s'),
		);

		if (null !== $recovered_total) {
			$data['recovered_total'] = $recovered_total;
		}

		$this->update_status(
			$data,
			array('id' => $id)
		);
	}

	/**
	 * Mark a cart as clicked after recovery URL usage.
	 */
	public function mark_clicked(int $id, int $step = 0): void
	{
		$data = array(
			'status'         => 'clicked',
			'clicked_at_gmt' => gmdate('Y-m-d H:i:s'),
			'updated_at_gmt' => gmdate('Y-m-d H:i:s'),
		);

		if ($step > 0) {
			$data['clicked_step'] = $step;
		}

		$this->update_status($data, array('id' => $id));
	}

	/**
	 * Mark all carts in a session as abandoned.
	 */
	public function mark_session_abandoned(string $session_key): void
	{
		$this->update_status(
			array(
				'status'           => 'abandoned',
				'abandoned_at_gmt' => gmdate('Y-m-d H:i:s'),
				'updated_at_gmt'   => gmdate('Y-m-d H:i:s'),
			),
			array('session_key' => $session_key)
		);
	}

	/**
	 * Mark carts in a session as recovered.
	 */
	public function mark_session_recovered(string $session_key, int $order_id): void
	{
		$this->update_status(
			array(
				'status'             => 'recovered',
				'recovered_at_gmt'   => gmdate('Y-m-d H:i:s'),
				'next_email_at_gmt'  => null, // [TF 2026-11-27] caso recuperado: sin próxima hora
				'sequence_done'      => 1,
				'recovered_order_id' => $order_id,
				'updated_at_gmt'     => gmdate('Y-m-d H:i:s'),
			),
			array('session_key' => $session_key)
		);
	}

	/**
	 * Delete open cart rows for one WooCommerce session.
	 */
	public function delete_open_carts_by_session_key(string $session_key): void
	{
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$this->table} WHERE session_key = %s AND status IN ('active','abandoned','clicked')",
				$session_key
			)
		);
	}

	/**
	 * Count clicked carts, including recovered carts that were clicked first.
	 */
	public function count_clicked(): int
	{
		global $wpdb;

		return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table} WHERE status IN ('clicked','recovered') AND clicked_at_gmt IS NOT NULL");
	}

	/**
	 * Return one batch of recovery rows older than the retention threshold.
	 *
	 * Only the columns the cleanup needs, without decrypting or loading the linked order.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_rows_older_than(int $days, int $limit): array
	{
		global $wpdb;

		$threshold = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
		$rows      = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, status, clicked_at_gmt, cart_total, recovered_total, linked_order_id FROM {$this->table} WHERE updated_at_gmt < %s ORDER BY updated_at_gmt ASC, id ASC LIMIT %d",
				$threshold,
				$limit
			),
			ARRAY_A
		);

		return is_array($rows) ? $rows : array();
	}

	/**
	 * Delete rows with missing email.
	 *
	 * Linked WooCommerce orders are never deleted: they are only flagged so the unpaid order sync does not import them again.
	 */
	public function delete_rows_without_email(): int
	{
		global $wpdb;

		$order_ids = $wpdb->get_col("SELECT linked_order_id FROM {$this->table} WHERE (email IS NULL OR email = '') AND linked_order_id > 0");
		foreach ((array) $order_ids as $order_id) {
			WCCR_Pending_Order_Detector::block_reimport(absint($order_id));
		}

		return (int) $wpdb->query("DELETE FROM {$this->table} WHERE email IS NULL OR email = ''");
	}

	/**
	 * Statuses shown in the admin list. "active" are captured carts not yet abandoned ("Waiting").
	 */
	public const LIST_STATUSES = array('abandoned', 'clicked', 'recovered', 'closed', 'active');

	/**
	 * Return one page of recovery items for the admin listing.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list_recovery_items(string $sort = 'recent', int $limit = 20, int $offset = 0): array
	{
		global $wpdb;

		$limit    = max(1, $limit);
		$offset   = max(0, $offset);
		$order_by = $this->get_list_order_by($sort);
		$where    = $this->get_list_where();

		// The stored email is encrypted, so SQL cannot order by it: read every listed case, sort once readable and slice.
		if ('email' === $sort) {
			$rows = $wpdb->get_results("SELECT * FROM {$this->table} WHERE {$where} ORDER BY {$order_by}", ARRAY_A);
			$rows = $this->hydrate_rows_from_linked_orders((array) $rows);
			usort($rows, static fn(array $a, array $b): int => strcasecmp((string) ($a['email'] ?? ''), (string) ($b['email'] ?? '')));

			return array_slice($rows, $offset, $limit);
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table} WHERE {$where} ORDER BY {$order_by} LIMIT %d OFFSET %d",
				$limit,
				$offset
			),
			ARRAY_A
		);

		return $this->hydrate_rows_from_linked_orders((array) $rows);
	}

	/**
	 * Count every item the admin listing can show (all pages).
	 */
	public function count_recovery_items(): int
	{
		global $wpdb;

		return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table} WHERE " . $this->get_list_where());
	}

	/**
	 * SQL condition for the admin listing (fixed list, no user input).
	 */
	private function get_list_where(): string
	{
		return 'status IN (' . implode(',', array_map(static fn(string $status): string => "'" . $status . "'", self::LIST_STATUSES)) . ')';
	}

	/**
	 * Count carts by status.
	 */
	public function count_by_status(string $status): int
	{
		global $wpdb;

		return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table} WHERE status = %s", $status));
	}

	/**
	 * Sum recovered revenue using the real paid amount, falling back to cart_total for legacy rows.
	 */
	public function sum_recovered_revenue(): float
	{
		global $wpdb;

		return (float) $wpdb->get_var("SELECT COALESCE(SUM(COALESCE(recovered_total, cart_total)),0) FROM {$this->table} WHERE status = 'recovered'");
	}

	/**
	 * Delete a single cart row by ID.
	 */
	public function delete_by_id(int $id): void
	{
		global $wpdb;

		$wpdb->delete($this->table, array('id' => $id), array('%d'));
	}

	/**
	 * Remove historical duplicates while preserving the best row per cart/email.
	 */
	public function delete_historical_duplicates(): int
	{
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT id, email_hash, cart_hash, status, recovered_order_id, linked_order_id, updated_at_gmt
			FROM {$this->table}
			WHERE status IN ('abandoned','clicked','recovered')
			AND email_hash != ''
			AND cart_hash IS NOT NULL AND cart_hash != ''
			ORDER BY email_hash ASC, cart_hash ASC, id DESC",
			ARRAY_A
		);

		if (empty($rows)) {
			return 0;
		}

		$deleted = 0;
		foreach ($this->group_rows_for_deduplication($rows) as $items) {
			$deleted += $this->delete_group_duplicates($items);
		}

		return $deleted;
	}

	/**
	 * Return IDs of active carts idle for longer than the threshold.
	 *
	 * @return int[]
	 */
	public function get_ids_to_abandon(int $minutes, int $limit = 500): array
	{
		global $wpdb;

		$threshold = gmdate('Y-m-d H:i:s', time() - ($minutes * MINUTE_IN_SECONDS));
		$ids       = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$this->table} WHERE status = 'active' AND email IS NOT NULL AND email != '' AND last_activity_gmt < %s ORDER BY id ASC LIMIT %d",
				$threshold,
				$limit
			)
		);

		return array_map('absint', is_array($ids) ? $ids : array());
	}

	/**
	 * Mark the given active carts as abandoned now.
	 *
	 * @param int[] $ids Cart IDs.
	 */
	public function mark_ids_abandoned(array $ids): int
	{
		global $wpdb;

		$ids = array_values(array_filter(array_map('absint', $ids)));
		if (empty($ids)) {
			return 0;
		}

		$now          = gmdate('Y-m-d H:i:s');
		$placeholders = implode(',', array_fill(0, count($ids), '%d'));

		return (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$this->table} SET status = 'abandoned', abandoned_at_gmt = %s, updated_at_gmt = %s, sequence_done = 0, next_email_at_gmt = NULL WHERE status = 'active' AND id IN ({$placeholders})",
				array_merge(array($now, $now), $ids)
			)
		);
	}

	/**
	 * Return open cases that have no email scheduled yet (or whose action looks lost).
	 *
	 * @return int[]
	 */
	public function get_ids_needing_schedule(int $limit = 200): array
	{
		global $wpdb;

		$stale = gmdate('Y-m-d H:i:s', time() - HOUR_IN_SECONDS);
		$ids   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$this->table} WHERE status IN ('abandoned','clicked') AND sequence_done = 0 AND (next_email_at_gmt IS NULL OR next_email_at_gmt < %s) ORDER BY id ASC LIMIT %d",
				$stale,
				$limit
			)
		);

		return array_map('absint', is_array($ids) ? $ids : array());
	}

	/**
	 * Return open cases whose next email is already due.
	 *
	 * @return int[]
	 */
	public function get_due_ids(int $limit = 50): array
	{
		global $wpdb;

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$this->table} WHERE status IN ('abandoned','clicked') AND sequence_done = 0 AND next_email_at_gmt IS NOT NULL AND next_email_at_gmt <= %s ORDER BY next_email_at_gmt ASC LIMIT %d",
				gmdate('Y-m-d H:i:s'),
				$limit
			)
		);

		return array_map('absint', is_array($ids) ? $ids : array());
	}

	/**
	 * Store when the next email of a case is due (null = nothing scheduled).
	 */
	public function set_next_email_at(int $id, ?int $timestamp): void
	{
		$this->update_status(
			array('next_email_at_gmt' => $timestamp ? gmdate('Y-m-d H:i:s', $timestamp) : null),
			array('id' => $id)
		);
	}

	/**
	 * Mark that a case has no more emails to send.
	 */
	public function mark_sequence_done(int $id): void
	{
		$this->update_status(
			array(
				'sequence_done'     => 1,
				'next_email_at_gmt' => null,
				'updated_at_gmt'    => gmdate('Y-m-d H:i:s'),
			),
			array('id' => $id)
		);
	}

	/**
	 * Close a case for good with a reason (partial_purchase, unsubscribed, send_failed, not_recoverable).
	 */
	public function close_case(int $id, string $reason): void
	{
		$this->update_status(
			array(
				'status'            => 'closed',
				'closed_reason'     => sanitize_key($reason),
				'sequence_done'     => 1,
				'final_reminder'    => 0,
				'next_email_at_gmt' => null,
				'updated_at_gmt'    => gmdate('Y-m-d H:i:s'),
			),
			array('id' => $id)
		);

		do_action('wccr_case_closed', $id, $reason);
	}

	/**
	 * Keep only the lines still pending after a partial purchase and flag one final reminder.
	 *
	 * @param array<int, array<string, mixed>> $lines Remaining lines.
	 */
	public function set_pending_lines_for_final_reminder(int $id, array $lines, float $remaining_total): void
	{
		$this->update_status(
			array(
				'pending_lines'  => (string) wp_json_encode(array_values($lines)),
				'cart_total'     => $remaining_total,
				'final_reminder' => 1,
				'sequence_done'  => 0,
				'updated_at_gmt' => gmdate('Y-m-d H:i:s'),
			),
			array('id' => $id)
		);
	}

	/**
	 * Return open cases (active, abandoned or clicked) of one customer.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function find_open_cases_for_customer(string $email, int $user_id): array
	{
		global $wpdb;

		$email_hash = self::compute_email_hash($email);
		if ('' === $email_hash && ! $user_id) {
			return array();
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table} WHERE status IN ('active','abandoned','clicked') AND ((email_hash != '' AND email_hash = %s) OR (%d > 0 AND user_id = %d)) ORDER BY id ASC LIMIT 20",
				$email_hash,
				$user_id,
				$user_id
			),
			ARRAY_A
		);

		return $this->hydrate_rows_from_linked_orders(is_array($rows) ? $rows : array());
	}

	/**
	 * Close every open case of one email hash (unsubscribe).
	 */
	public function close_open_cases_by_email_hash(string $email_hash, string $reason): int
	{
		global $wpdb;

		if ('' === $email_hash) {
			return 0;
		}

		$ids = $wpdb->get_col(
			$wpdb->prepare("SELECT id FROM {$this->table} WHERE email_hash = %s AND status IN ('active','abandoned','clicked')", $email_hash)
		);

		foreach ((array) $ids as $id) {
			$this->close_case(absint($id), $reason);
		}

		return count((array) $ids);
	}

	/**
	 * Return all rows (any status) for one email hash, for privacy export/erase.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function find_all_by_email(string $email): array
	{
		global $wpdb;

		$email_hash = self::compute_email_hash($email);
		if ('' === $email_hash) {
			return array();
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$this->table} WHERE email_hash = %s ORDER BY id ASC LIMIT 500", $email_hash),
			ARRAY_A
		);

		$rows = is_array($rows) ? $rows : array();
		foreach ($rows as $index => $row) {
			$rows[$index] = $this->decrypt_row($row);
		}

		return $rows;
	}

	/**
	 * Build normalized row data for cart persistence.
	 *
	 * @return array<string, mixed>
	 */
	private function build_cart_row_data(string $session_key, ?int $user_id, ?string $email, ?string $customer_name, string $locale, array $cart_payload, float $cart_total, string $currency, string $source, string $primary_source, ?int $linked_order_id, bool $is_merged, string $cart_hash, string $now_gmt): array
	{
		return array(
			'session_key'    => $session_key,
			'user_id'        => $user_id,
			'email'          => $email ? self::encrypt_field($email) : $email,
			'email_hash'     => self::compute_email_hash($email),
			'customer_name'  => $customer_name,
			'locale'         => $locale,
			'cart_hash'      => $cart_hash,
			'cart_payload'   => self::encrypt_field((string) wp_json_encode($cart_payload)),
			'cart_total'     => $cart_total,
			'currency'       => $currency,
			'source'         => $source,
			'primary_source' => $primary_source,
			'linked_order_id' => $linked_order_id,
			'is_merged'      => $is_merged ? 1 : 0,
			'updated_at_gmt' => $now_gmt,
		);
	}

	/**
	 * Update an existing open cart.
	 *
	 * @param array<string, mixed> $existing Existing database row.
	 * @param array<string, mixed> $data     Replacement values.
	 */
	private function update_existing_open_cart(int $existing_id, array $existing, array $data, string $cart_hash, string $now_gmt, bool $from_order): void
	{
		global $wpdb;

		$current_status = (string) ($existing['status'] ?? '');
		$current_hash   = (string) ($existing['cart_hash'] ?? '');
		$data           = $this->merge_existing_identity($existing, $data, $from_order);

		if (in_array($current_status, array('abandoned', 'clicked'), true) && $current_hash === $cart_hash) {
			$wpdb->update($this->table, $data, array('id' => $existing_id));
			return;
		}

		if ($from_order) {
			$this->prepare_order_backed_update($data, $existing, $now_gmt);
		} else {
			$this->prepare_cart_backed_update($data, $existing, $now_gmt);
		}

		$wpdb->update($this->table, $data, array('id' => $existing_id));
	}

	/**
	 * Insert a brand-new active cart row.
	 *
	 * @param array<string, mixed> $data Row values.
	 */
	private function insert_new_active_cart(array $data, string $now_gmt): void
	{
		global $wpdb;

		$data['status']            = 'active';
		$data['last_activity_gmt'] = $now_gmt;
		$data['created_at_gmt']    = $now_gmt;

		$wpdb->insert($this->table, $data);
	}

	/**
	 * Insert a brand-new row already backed by an abandoned unpaid order.
	 *
	 * @param array<string, mixed> $data Row values.
	 */
	private function insert_new_abandoned_order_cart(array $data, string $now_gmt, string $order_date_gmt = ''): void
	{
		global $wpdb;

		$data['status']            = 'abandoned';
		$data['last_activity_gmt'] = $now_gmt;
		$data['abandoned_at_gmt']  = $now_gmt;
		$data['created_at_gmt']    = ('' !== $order_date_gmt) ? $order_date_gmt : $now_gmt;

		$wpdb->insert($this->table, $data);
	}

	/**
	 * Centralize status updates.
	 *
	 * @param array<string, mixed> $data  Update data.
	 * @param array<string, mixed> $where Update condition.
	 */
	private function update_status(array $data, array $where): void
	{
		global $wpdb;

		$wpdb->update($this->table, $data, $where);
	}

	/**
	 * Return the SQL ORDER BY clause for the admin listing.
	 */
	private function get_list_order_by(string $sort): string
	{
		$allowed = array(
			'recent'    => 'id DESC',
			'oldest'    => 'id ASC',
			'abandoned' => 'abandoned_at_gmt DESC, id DESC',
			'email'     => 'id DESC', // Sorted in PHP, see list_recovery_items().
			'status'    => "FIELD(status, 'abandoned', 'clicked', 'recovered', 'closed', 'active') ASC, id DESC", // Waiting last.
			'purchased' => 'recovered_order_id DESC, id DESC',
		);

		return $allowed[$sort] ?? $allowed['recent'];
	}

	/**
	 * Group duplicate candidate rows by email and cart hash.
	 *
	 * @param array<int, array<string, mixed>> $rows Candidate rows.
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	private function group_rows_for_deduplication(array $rows): array
	{
		$grouped = array();

		foreach ($rows as $row) {
			$key = (string) ($row['email_hash'] ?? '') . '|' . (string) $row['cart_hash'];
			if (! isset($grouped[$key])) {
				$grouped[$key] = array();
			}

			$grouped[$key][] = $row;
		}

		return $grouped;
	}

	/**
	 * Delete duplicate rows within a grouped set.
	 *
	 * @param array<int, array<string, mixed>> $items Grouped rows.
	 */
	private function delete_group_duplicates(array $items): int
	{
		if (count($items) < 2) {
			return 0;
		}

		usort(
			$items,
			function (array $left, array $right): int {
				$priority_left  = $this->get_status_priority((string) $left['status'], absint($left['recovered_order_id'] ?? 0));
				$priority_right = $this->get_status_priority((string) $right['status'], absint($right['recovered_order_id'] ?? 0));

				if ($priority_left !== $priority_right) {
					return $priority_right <=> $priority_left;
				}

				return strcmp((string) $right['updated_at_gmt'], (string) $left['updated_at_gmt']);
			}
		);

		array_shift($items);

		$deleted = 0;
		foreach ($items as $item) {
			WCCR_Pending_Order_Detector::block_reimport(absint($item['linked_order_id'] ?? 0));
			$this->delete_by_id(absint($item['id']));
			++$deleted;
		}

		return $deleted;
	}

	/**
	 * Find an open cart only by the live WooCommerce session.
	 */
	private function find_open_cart_id(string $session_key, ?string $email, string $cart_hash, float $cart_total): int
	{
		global $wpdb;

		$cart_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$this->table} WHERE session_key = %s AND status IN ('active','abandoned','clicked') ORDER BY id DESC LIMIT 1",
				$session_key
			)
		);

		if (! $cart_id) {
			return 0;
		}

		$row = $this->find_by_id($cart_id);
		if (! $row || ! $this->can_reuse_live_session_row($row)) {
			return $this->find_matching_order_backed_cart_id($email, $cart_hash, $cart_total);
		}

		$current_user_id = get_current_user_id();
		$row_user_id     = absint($row['user_id'] ?? 0);
		if ($row_user_id > 0 && $current_user_id > 0 && $row_user_id !== $current_user_id) {
			return 0;
		}

		return $cart_id;
	}

	/**
	 * Find a matching open row for a pending or failed order.
	 */
	private function find_merge_candidate_for_order(int $order_id, ?string $email, string $cart_hash, float $cart_total): int
	{
		$linked_id = $this->find_linked_order_cart_id($order_id);
		if ($linked_id) {
			return $linked_id;
		}

		return $this->find_email_order_candidate_id($email, $cart_hash, $cart_total);
	}

	/**
	 * Return a row already linked to the provided order ID.
	 */
	private function find_linked_order_cart_id(int $order_id): int
	{
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$this->table} WHERE linked_order_id = %d AND status IN ('active','abandoned','clicked') ORDER BY id DESC LIMIT 1",
				$order_id
			)
		);
	}

	/**
	 * Return any row already linked to the provided order ID, including recovered cases.
	 */
	private function find_any_linked_order_cart_id(int $order_id): int
	{
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$this->table} WHERE linked_order_id = %d ORDER BY id DESC LIMIT 1",
				$order_id
			)
		);
	}

	/**
	 * Find the best open cart candidate for an unpaid order using email and cart similarity.
	 */
	private function find_email_order_candidate_id(?string $email, string $cart_hash, float $cart_total): int
	{
		$candidates = $this->get_recent_email_candidates($email);
		foreach ($candidates as $candidate) {
			if ($this->is_clean_order_merge_candidate($candidate, $cart_hash, $cart_total)) {
				return absint($candidate['id']);
			}
		}

		return 0;
	}

	/**
	 * Find an open order-backed row that matches the same customer and cart snapshot.
	 */
	private function find_matching_order_backed_cart_id(?string $email, string $cart_hash, float $cart_total): int
	{
		$candidates = $this->get_recent_email_candidates($email);
		foreach ($candidates as $candidate) {
			if ($this->is_matching_order_backed_cart($candidate, $cart_hash, $cart_total)) {
				return absint($candidate['id']);
			}
		}

		return 0;
	}

	/**
	 * Load recent open rows for an email.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_recent_email_candidates(?string $email): array
	{
		global $wpdb;

		if (empty($email)) {
			return array();
		}

		$email_hash = self::compute_email_hash($email);

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, cart_hash, cart_total, updated_at_gmt, status, linked_order_id FROM {$this->table}
				WHERE email_hash = %s AND status IN ('active','abandoned','clicked') AND updated_at_gmt >= %s
				ORDER BY id DESC LIMIT 5",
				$email_hash,
				gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS)
			),
			ARRAY_A
		);
	}

	/**
	 * Decide whether an unpaid order can safely merge into an open cart row.
	 *
	 * @param array<string, mixed> $candidate Candidate row.
	 */
	private function is_clean_order_merge_candidate(array $candidate, string $cart_hash, float $cart_total): bool
	{
		if (! $this->is_candidate_open_for_merge($candidate)) {
			return false;
		}

		return $this->is_same_cart_snapshot($candidate, $cart_hash, $cart_total);
	}

	/**
	 * Ensure a candidate is still clean enough to merge with a later order.
	 *
	 * @param array<string, mixed> $candidate Candidate row.
	 */
	private function is_candidate_open_for_merge(array $candidate): bool
	{
		return 'active' === (string) ($candidate['status'] ?? '') && empty($candidate['linked_order_id']);
	}

	/**
	 * Compare cart snapshots with a strict hash-first rule and total fallback.
	 *
	 * @param array<string, mixed> $candidate Candidate row.
	 */
	private function is_same_cart_snapshot(array $candidate, string $cart_hash, float $cart_total): bool
	{
		if ((string) ($candidate['cart_hash'] ?? '') === $cart_hash) {
			return true;
		}

		return abs((float) ($candidate['cart_total'] ?? 0) - $cart_total) < 0.01;
	}

	/**
	 * Match a new cart capture against an existing order-backed recovery case.
	 *
	 * @param array<string, mixed> $candidate Candidate row.
	 */
	private function is_matching_order_backed_cart(array $candidate, string $cart_hash, float $cart_total): bool
	{
		if (empty($candidate['linked_order_id'])) {
			return false;
		}

		if ('recovered' === (string) ($candidate['status'] ?? '')) {
			return false;
		}

		return $this->is_same_cart_snapshot($candidate, $cart_hash, $cart_total);
	}

	/**
	 * Calculate a stable cart hash from payload and total.
	 */
	private function build_cart_hash(array $cart_payload, float $cart_total): string
	{
		$normalized_items = array();

		foreach ($cart_payload as $item) {
			$normalized_items[] = array(
				'product_id'   => absint($item['product_id'] ?? 0),
				'variation_id' => absint($item['variation_id'] ?? 0),
				'quantity'     => absint($item['quantity'] ?? 0),
			);
		}

		return hash('sha256', wp_json_encode($normalized_items) . '|' . wc_format_decimal($cart_total, 4));
	}

	/**
	 * Preserve order linkage and merge metadata across updates.
	 *
	 * @param array<string, mixed> $existing Existing row.
	 * @param array<string, mixed> $data     New row data.
	 * @return array<string, mixed>
	 */
	private function merge_existing_identity(array $existing, array $data, bool $from_order): array
	{
		$existing_order_id = absint($existing['linked_order_id'] ?? 0);

		if ($existing_order_id && empty($data['linked_order_id'])) {
			$data['linked_order_id'] = $existing_order_id;
		}

		if ($existing_order_id && ! $from_order) {
			$data['primary_source'] = 'order';
		}

		if (! empty($existing['is_merged']) || ($from_order && ! empty($existing['id']))) {
			$data['is_merged'] = 1;
		}

		return $data;
	}

	/**
	 * Prepare an updated row that is now primarily backed by an unpaid order.
	 *
	 * @param array<string, mixed> $data     Update data.
	 * @param array<string, mixed> $existing Existing row.
	 */
	private function prepare_order_backed_update(array &$data, array $existing, string $now_gmt): void
	{
		$data['status']           = 'clicked' === ($existing['status'] ?? '') ? 'clicked' : 'abandoned';
		$data['last_activity_gmt'] = $now_gmt;
		$data['abandoned_at_gmt'] = $existing['abandoned_at_gmt'] ?: $now_gmt;
		$data['clicked_at_gmt']   = $existing['clicked_at_gmt'] ?? null;
		$data['recovered_at_gmt'] = $existing['recovered_at_gmt'] ?? null;
		$data['recovered_order_id'] = $existing['recovered_order_id'] ?? null;
	}

	/**
	 * Prepare an updated row that remains primarily backed by the live cart session.
	 *
	 * @param array<string, mixed> $data     Update data.
	 * @param array<string, mixed> $existing Existing row.
	 */
	private function prepare_cart_backed_update(array &$data, array $existing, string $now_gmt): void
	{
		if ($this->should_preserve_clicked_state($existing)) {
			$this->preserve_clicked_cart_update($data, $existing, $now_gmt);
			return;
		}

		$data['status']            = 'active';
		$data['last_activity_gmt'] = $now_gmt;
		$data['abandoned_at_gmt']  = null;
		$data['clicked_at_gmt']    = null;
		$data['recovered_at_gmt']  = null;
		$data['recovered_order_id'] = null;

		if (! empty($existing['linked_order_id'])) {
			$data['primary_source'] = 'order';
			$data['linked_order_id'] = absint($existing['linked_order_id']);
		}
	}

	/**
	 * Decide whether an updated cart must remain clicked.
	 *
	 * @param array<string, mixed> $existing Existing row.
	 */
	private function should_preserve_clicked_state(array $existing): bool
	{
		return 'clicked' === (string) ($existing['status'] ?? '') && ! empty($existing['clicked_at_gmt']);
	}

	/**
	 * Reuse a session row only while it is still an active and clean cart attempt.
	 *
	 * @param array<string, mixed> $row Existing row.
	 */
	private function can_reuse_live_session_row(array $row): bool
	{
		if ('active' !== (string) ($row['status'] ?? '')) {
			return false;
		}

		if (! empty($row['abandoned_at_gmt']) || ! empty($row['clicked_at_gmt'])) {
			return false;
		}

		if (! empty($row['recovered_order_id']) || ! empty($row['linked_order_id'])) {
			return false;
		}

		return true;
	}

	/**
	 * Keep a clicked recovery row visible while refreshing cart payload data.
	 *
	 * @param array<string, mixed> $data     Update data.
	 * @param array<string, mixed> $existing Existing row.
	 */
	private function preserve_clicked_cart_update(array &$data, array $existing, string $now_gmt): void
	{
		$data['status']             = 'clicked';
		$data['last_activity_gmt']  = $now_gmt;
		$data['abandoned_at_gmt']   = $existing['abandoned_at_gmt'] ?? null;
		$data['clicked_at_gmt']     = $existing['clicked_at_gmt'] ?? $now_gmt;
		$data['clicked_step']       = $existing['clicked_step'] ?? null;
		$data['recovered_at_gmt']   = $existing['recovered_at_gmt'] ?? null;
		$data['recovered_order_id'] = $existing['recovered_order_id'] ?? null;

		if (! empty($existing['linked_order_id'])) {
			$data['primary_source']  = 'order';
			$data['linked_order_id'] = absint($existing['linked_order_id']);
		}
	}

	/**
	 * Return status priority for duplicate resolution.
	 */
	private function get_status_priority(string $status, int $order_id): int
	{
		if ('recovered' === $status && $order_id > 0) {
			return 3;
		}

		if ('clicked' === $status) {
			return 2;
		}

		if ('abandoned' === $status) {
			return 1;
		}

		return 0;
	}

	/**
	 * Refresh row data from linked WooCommerce orders when available.
	 *
	 * @param array<int, array<string, mixed>> $rows Recovery rows.
	 * @return array<int, array<string, mixed>>
	 */
	private function hydrate_rows_from_linked_orders(array $rows): array
	{
		foreach ($rows as $index => $row) {
			$rows[$index] = $this->hydrate_row_from_linked_order($this->decrypt_row($row));
		}

		return $rows;
	}

	/**
	 * Prefer linked order data once a recovery row is backed by an order.
	 *
	 * @param array<string, mixed> $row Recovery row.
	 * @return array<string, mixed>
	 */
	private function hydrate_row_from_linked_order(array $row): array
	{
		return $this->apply_pending_lines($this->hydrate_row_from_order_only($row));
	}

	/**
	 * After a partial purchase only the still-pending lines are used for emails and restore.
	 *
	 * @param array<string, mixed> $row Recovery row.
	 * @return array<string, mixed>
	 */
	private function apply_pending_lines(array $row): array
	{
		$pending = isset($row['pending_lines']) ? json_decode((string) $row['pending_lines'], true) : null;
		if (! is_array($pending) || empty($pending)) {
			return $row;
		}

		$row['cart_payload'] = (string) wp_json_encode($pending);
		$row['cart_total']   = WCCR_Line_Snapshot::total($pending);
		return $row;
	}

	/**
	 * Replace row data with linked order data when available.
	 *
	 * @param array<string, mixed> $row Recovery row.
	 * @return array<string, mixed>
	 */
	private function hydrate_row_from_order_only(array $row): array
	{
		$order_id = absint($row['linked_order_id'] ?? 0);
		if (! $order_id) {
			return $row;
		}

		$order = wc_get_order($order_id);
		if (! $order) {
			return $row;
		}

		$row['primary_source'] = 'order';
		$row['email']          = $order->get_billing_email() ?: ($row['email'] ?? '');
		$row['customer_name']  = $this->get_order_customer_name($order, (string) ($row['customer_name'] ?? ''));
		$row['cart_total']     = (float) $order->get_total('edit');
		$row['currency']       = $order->get_currency() ?: ($row['currency'] ?? '');
		$row['cart_payload']   = wp_json_encode($this->get_order_payload($order));
		$row['cart_hash']      = $this->build_cart_hash($this->get_order_payload($order), (float) $row['cart_total']);

		return $row;
	}

	/**
	 * Build a normalized customer name from a linked order.
	 */
	private function get_order_customer_name(WC_Order $order, string $fallback): string
	{
		$name = trim(trim((string) $order->get_billing_first_name()) . ' ' . trim((string) $order->get_billing_last_name()));
		return '' !== $name ? $name : $fallback;
	}

	/**
	 * Build a normalized payload from a linked order.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_order_payload(WC_Order $order): array
	{
		return WCCR_Order_Snapshot_Builder::from_order($order);
	}

	/**
	 * Decrypt PII fields in a row read from the database.
	 *
	 * Handles unencrypted legacy rows transparently.
	 *
	 * @param array<string, mixed> $row Database row.
	 * @return array<string, mixed>
	 */
	private function decrypt_row(array $row): array
	{
		if (isset($row['email']) && is_string($row['email'])) {
			$row['email'] = self::decrypt_field($row['email']);
		}

		if (isset($row['cart_payload']) && is_string($row['cart_payload'])) {
			$row['cart_payload'] = self::decrypt_field($row['cart_payload']);
		}

		return $row;
	}

	/**
	 * Compute a deterministic SHA-256 hash for email lookups.
	 */
	public static function compute_email_hash(?string $email): string
	{
		if (empty($email)) {
			return '';
		}

		return hash('sha256', strtolower(trim($email)));
	}

	/**
	 * Encrypt a string value using AES-256-CBC.
	 *
	 * Returns the original value if OpenSSL is unavailable.
	 */
	public static function encrypt_field(string $value): string
	{
		if ('' === $value || ! function_exists('openssl_encrypt')) {
			return $value;
		}

		$key = hash('sha256', wp_salt('auth'), true);
		$iv  = openssl_random_pseudo_bytes(16);

		if (false === $iv) {
			return $value;
		}

		$encrypted = openssl_encrypt($value, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
		if (false === $encrypted) {
			return $value;
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return 'enc:' . base64_encode($iv . $encrypted);
	}

	/**
	 * Decrypt a value previously encrypted with encrypt_field().
	 *
	 * Returns the value as-is when it is not encrypted (legacy rows).
	 */
	public static function decrypt_field(string $value): string
	{
		if (! str_starts_with($value, 'enc:') || ! function_exists('openssl_decrypt')) {
			return $value;
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$raw = base64_decode(substr($value, 4), true);
		if (false === $raw || strlen($raw) < 17) {
			return $value;
		}

		$key       = hash('sha256', wp_salt('auth'), true);
		$iv        = substr($raw, 0, 16);
		$encrypted = substr($raw, 16);
		$decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

		return false !== $decrypted ? $decrypted : $value;
	}

	/**
	 * Encrypt PII in existing plaintext rows.
	 *
	 * Called by the versioned installer to migrate legacy data.
	 *
	 * @return int Number of rows encrypted in this batch (0 when nothing is left).
	 */
	public static function migrate_encrypt_pii(): int
	{
		global $wpdb;

		$table = $wpdb->prefix . 'wccr_abandoned_carts';
		$rows  = $wpdb->get_results(
			"SELECT id, email, cart_payload FROM {$table} WHERE email_hash = '' AND email IS NOT NULL AND email != '' LIMIT 500",
			ARRAY_A
		);

		if (empty($rows)) {
			return 0;
		}

		$updated = 0;
		foreach ($rows as $row) {
			$plain_email = (string) $row['email'];
			if (str_starts_with($plain_email, 'enc:')) {
				continue;
			}

			$update = array(
				'email'      => self::encrypt_field($plain_email),
				'email_hash' => self::compute_email_hash($plain_email),
			);

			$payload = (string) ($row['cart_payload'] ?? '');
			if ('' !== $payload && ! str_starts_with($payload, 'enc:')) {
				$update['cart_payload'] = self::encrypt_field($payload);
			}

			$wpdb->update($table, $update, array('id' => absint($row['id'])));
			$updated++;
		}

		return $updated;
	}
}
