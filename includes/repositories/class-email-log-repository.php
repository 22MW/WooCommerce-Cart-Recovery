<?php
defined('ABSPATH') || exit;

/**
 * Repository for email send and failure logs.
 */
final class WCCR_Email_Log_Repository
{
	private string $table;

	public function __construct()
	{
		global $wpdb;
		$this->table = $wpdb->prefix . 'wccr_email_log';
	}

	/**
	 * Insert a successful send log row.
	 */
	public function insert_sent(int $cart_id, int $step, string $locale, string $subject, ?string $coupon_code): void
	{
		global $wpdb;

		$wpdb->insert(
			$this->table,
			array(
				'cart_id'          => $cart_id,
				'step'             => $step,
				'locale'           => $locale,
				'subject_snapshot' => $subject,
				'coupon_code'      => $coupon_code,
				'status'           => 'sent',
				'sent_at_gmt'      => gmdate('Y-m-d H:i:s'),
				'created_at_gmt'   => gmdate('Y-m-d H:i:s'),
			)
		);
	}

	/**
	 * Count failed attempts for one cart step (used to cap retries).
	 */
	public function count_failed_for_step(int $cart_id, int $step): int
	{
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$this->table} WHERE cart_id = %d AND step = %d AND status = 'failed'",
				$cart_id,
				$step
			)
		);
	}

	/**
	 * Return all log rows of one cart (privacy export).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_logs_for_cart(int $cart_id): array
	{
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare("SELECT step, status, subject_snapshot, coupon_code, sent_at_gmt, clicked_at_gmt, created_at_gmt FROM {$this->table} WHERE cart_id = %d ORDER BY id ASC", $cart_id),
			ARRAY_A
		);

		return is_array($rows) ? $rows : array();
	}

	/**
	 * Insert a failed send log row.
	 */
	public function insert_failed(int $cart_id, int $step, string $locale, string $subject, string $error_message): void
	{
		global $wpdb;

		$wpdb->insert(
			$this->table,
			array(
				'cart_id'          => $cart_id,
				'step'             => $step,
				'locale'           => $locale,
				'subject_snapshot' => $subject,
				'status'           => 'failed',
				'error_message'    => $error_message,
				'created_at_gmt'   => gmdate('Y-m-d H:i:s'),
			)
		);
	}

	/**
	 * Count all sent emails.
	 */
	public function count_sent(): int
	{
		global $wpdb;
		return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table} WHERE status = 'sent'");
	}

	/**
	 * Count sent emails for a single cart.
	 */
	public function count_sent_for_cart(int $cart_id): int
	{
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$this->table} WHERE cart_id = %d AND status = 'sent'",
				$cart_id
			)
		);
	}

	/**
	 * Get all sent step numbers for a cart.
	 *
	 * @param int $cart_id Cart ID.
	 * @return int[]
	 */
	public function get_sent_steps_for_cart(int $cart_id): array
	{
		global $wpdb;

		$steps = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT step FROM {$this->table} WHERE cart_id = %d AND status = 'sent' ORDER BY step ASC",
				$cart_id
			)
		);

		return array_map('absint', is_array($steps) ? $steps : array());
	}

	/**
	 * Timestamp of the last email sent for a cart, or 0.
	 */
	public function get_last_sent_at_for_cart(int $cart_id): int
	{
		global $wpdb;

		$sent_at = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MAX(sent_at_gmt) FROM {$this->table} WHERE cart_id = %d AND status = 'sent'",
				$cart_id
			)
		);

		return is_string($sent_at) && '' !== $sent_at ? (int) strtotime($sent_at . ' UTC') : 0;
	}

	/**
	 * Return the last error message logged for a cart.
	 */
	public function get_last_error_for_cart(int $cart_id): string
	{
		global $wpdb;
		$error = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT error_message FROM {$this->table} WHERE cart_id = %d AND status = 'failed' ORDER BY id DESC LIMIT 1",
				$cart_id
			)
		);

		return is_string($error) ? $error : '';
	}

	/**
	 * Return all coupon codes logged for a cart (across all steps).
	 *
	 * @return string[]
	 */
	public function get_all_coupon_codes_for_cart(int $cart_id): array
	{
		global $wpdb;

		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT coupon_code FROM {$this->table} WHERE cart_id = %d AND coupon_code IS NOT NULL AND coupon_code != ''",
				$cart_id
			)
		);

		return is_array($rows) ? array_values(array_filter($rows)) : [];
	}

	/**
	 * Return the most recent coupon code logged for a cart.
	 */
	public function get_last_coupon_code_for_cart(int $cart_id): string
	{
		global $wpdb;

		$coupon_code = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT coupon_code FROM {$this->table} WHERE cart_id = %d AND coupon_code IS NOT NULL AND coupon_code != '' ORDER BY id DESC LIMIT 1",
				$cart_id
			)
		);

		return is_string($coupon_code) ? $coupon_code : '';
	}

	/**
	 * Return sent email snapshots indexed by step.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_sent_logs_for_cart(int $cart_id): array
	{
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT step, subject_snapshot, coupon_code, sent_at_gmt, clicked_at_gmt
				FROM {$this->table}
				WHERE cart_id = %d AND status = 'sent'
				ORDER BY step ASC, id DESC",
				$cart_id
			),
			ARRAY_A
		);

		$logs = array();
		foreach ($rows as $row) {
			$step = absint($row['step'] ?? 0);
			if ($step < 1 || isset($logs[$step])) {
				continue;
			}

			$logs[$step] = $row;
		}

		return $logs;
	}

	/**
	 * Mark a sent email step as clicked.
	 */
	public function mark_step_clicked(int $cart_id, int $step): void
	{
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$this->table}
				SET clicked_at_gmt = %s
				WHERE cart_id = %d AND step = %d AND status = 'sent' AND clicked_at_gmt IS NULL",
				gmdate('Y-m-d H:i:s'),
				$cart_id,
				$step
			)
		);
	}

	/**
	 * Delete all log rows for a cart.
	 */
	public function delete_for_cart(int $cart_id): void
	{
		global $wpdb;

		$wpdb->delete($this->table, array('cart_id' => $cart_id), array('%d'));
	}

	/**
	 * Delete failed log rows older than the configured threshold.
	 */
	public function delete_old_failed_rows(int $days): int
	{
		global $wpdb;
		$threshold = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$this->table} WHERE status = 'failed' AND created_at_gmt < %s",
				$threshold
			)
		);
	}
}
