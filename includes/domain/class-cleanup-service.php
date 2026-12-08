<?php
defined('ABSPATH') || exit;

/**
 * Cleanup routines for old and inconsistent plugin data.
 */
final class WCCR_Cleanup_Service
{
	public const BATCH_SIZE = 200;

	/** Seconds spent deleting old rows before leaving the rest for the next run. */
	private const TIME_LIMIT = 20;

	public function __construct(
		private WCCR_Cart_Repository $cart_repository,
		private WCCR_Email_Log_Repository $email_log_repository,
		private WCCR_Stats_Repository $stats_repository,
		private WCCR_Settings_Repository $settings_repository,
		private WCCR_Audit_Logger $audit_logger
	) {}

	/**
	 * Run the scheduled cleanup process.
	 */
	public function run(): void
	{
		$settings = $this->settings_repository->get();
		$days     = (int) apply_filters('wccr_cleanup_days', $settings['cleanup_days'] ?? 90);

		// Less than one day would delete every case and log: do nothing.
		if ($days < 1) {
			return;
		}

		$this->cart_repository->delete_rows_without_email();
		$this->cart_repository->delete_historical_duplicates();
		$this->delete_old_recovery_rows($days);
		$this->email_log_repository->delete_old_failed_rows($days);
		$this->audit_logger->delete_older_than($days);

		do_action('wccr_cleanup_completed', $days);
	}

	/**
	 * Archive and delete expired operational rows, batch by batch within a time limit.
	 *
	 * WooCommerce orders are never deleted: a linked order is only flagged so the
	 * unpaid order sync does not import it again.
	 */
	private function delete_old_recovery_rows(int $days): void
	{
		$deadline = microtime(true) + (float) apply_filters('wccr_cleanup_time_limit', self::TIME_LIMIT);

		do {
			$carts = $this->cart_repository->get_rows_older_than($days, self::BATCH_SIZE);
			if (empty($carts)) {
				return;
			}

			$sent = 0;
			foreach ($carts as $cart) {
				$sent += $this->email_log_repository->count_sent_for_cart(absint($cart['id']));
			}
			$this->stats_repository->archive_batch($carts, $sent);

			foreach ($carts as $cart) {
				WCCR_Pending_Order_Detector::block_reimport(absint($cart['linked_order_id'] ?? 0));
				$this->email_log_repository->delete_for_cart(absint($cart['id']));
				$this->cart_repository->delete_by_id(absint($cart['id']));
			}
		} while (self::BATCH_SIZE === count($carts) && microtime(true) < $deadline);
	}
}
