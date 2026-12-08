<?php
defined('ABSPATH') || exit;

/**
 * Decide WHEN each recovery email goes out, using one Action Scheduler action per case.
 *
 * - A case has at most one pending `wccr_send_step` action (its next email), at its exact time.
 * - After an email is sent, the next step is scheduled; when nothing is left the case is marked done.
 * - A 15-minute detector marks idle carts as abandoned and schedules them; it also repairs lost actions.
 * - Before each send the purchase checker runs (no email to customers who already bought).
 * - Failed sends are retried 3 times (15 min, 1 h, 6 h), then the case is closed as `send_failed`.
 */
final class WCCR_Recovery_Scheduler
{
	private const RETRY_DELAYS = array(15 * MINUTE_IN_SECONDS, HOUR_IN_SECONDS, 6 * HOUR_IN_SECONDS);
	private const LOCK_TTL     = 10 * MINUTE_IN_SECONDS;

	public function __construct(
		private WCCR_Cart_Repository $cart_repository,
		private WCCR_Email_Log_Repository $email_log_repository,
		private WCCR_Settings_Repository $settings_repository,
		private WCCR_Email_Eligibility_Service $eligibility,
		private WCCR_Email_Scheduler $sender,
		private WCCR_Purchase_Checker $purchase_checker
	) {}

	/**
	 * Register Action Scheduler and internal hooks.
	 */
	public function register_hooks(): void
	{
		add_action(WCCR_Action_Scheduler::SEND_STEP_HOOK, array($this, 'handle_send_step'), 10, 1);
		add_action('wccr_carts_abandoned', array($this, 'schedule_cases'), 10, 1);
		add_action('wccr_detect_abandoned_carts', array($this, 'reconcile'), 20);
		add_action('wccr_cleanup_old_data', array('WCCR_Action_Scheduler', 'purge_finished_actions'), 20);
		add_action('wccr_case_closed', array($this, 'cancel_case'), 5, 1);
	}

	/**
	 * Schedule the next email of several cases.
	 *
	 * @param int[] $ids Case IDs.
	 */
	public function schedule_cases(array $ids): void
	{
		foreach ($ids as $id) {
			$this->schedule_case(absint($id));
		}
	}

	/**
	 * Schedule (or re-schedule) the next email of one case, or mark the sequence as done.
	 */
	public function schedule_case(int $cart_id): void
	{
		$cart = $this->cart_repository->find_by_id($cart_id);
		if (! $cart || ! $this->is_open($cart)) {
			$this->cancel_case($cart_id);
			return;
		}

		if (! empty($cart['final_reminder'])) {
			$this->schedule_at($cart_id, $this->existing_next_time($cart) ?: time() + DAY_IN_SECONDS);
			return;
		}

		if ($this->is_too_old($cart)) {
			WCCR_Action_Scheduler::cancel_send($cart_id);
			$this->cart_repository->mark_sequence_done($cart_id);
			return;
		}

		$status = $this->eligibility->get_status($cart, $this->settings_repository->get());
		if (! in_array($status['reason'] ?? '', array('eligible_now', 'waiting_delay'), true) || '' === ($status['eligible_at_gmt'] ?? '')) {
			WCCR_Action_Scheduler::cancel_send($cart_id);
			$this->cart_repository->mark_sequence_done($cart_id);
			return;
		}

		$this->schedule_at($cart_id, (int) strtotime($status['eligible_at_gmt'] . ' UTC'));
	}

	/**
	 * Action Scheduler callback: send the email that is due for one case.
	 *
	 * @param mixed $cart_id Case ID (Action Scheduler passes named args positionally).
	 */
	public function handle_send_step($cart_id): void
	{
		$cart_id = absint(is_array($cart_id) ? ($cart_id['cart_id'] ?? 0) : $cart_id);
		if (! $cart_id || ! $this->lock($cart_id)) {
			return;
		}

		try {
			$this->process_case($cart_id);
		} finally {
			$this->unlock($cart_id);
		}
	}

	/**
	 * Detector pass: schedule cases that have no action yet (imports, upgrades, lost actions).
	 */
	public function reconcile(): void
	{
		$this->schedule_cases($this->cart_repository->get_ids_needing_schedule());
	}

	/**
	 * Manual "Run now": process every case whose email is already due.
	 */
	public function process_due_now(): void
	{
		$this->reconcile();

		foreach ($this->cart_repository->get_due_ids() as $cart_id) {
			$this->handle_send_step($cart_id);
		}
	}

	/**
	 * Cancel everything pending for a case.
	 *
	 * @param mixed $cart_id Case ID.
	 */
	public function cancel_case($cart_id): void
	{
		$cart_id = absint($cart_id);
		WCCR_Action_Scheduler::cancel_send($cart_id);
		$this->cart_repository->set_next_email_at($cart_id, null);
	}

	/**
	 * Purchase check, send, retry or schedule the next step.
	 */
	private function process_case(int $cart_id): void
	{
		$cart = $this->cart_repository->find_by_id($cart_id);
		if (! $cart || ! $this->is_open($cart)) {
			$this->cancel_case($cart_id);
			return;
		}

		if ($this->purchase_checker->resolve_before_send($cart)) {
			return;
		}

		$cart = $this->cart_repository->find_by_id($cart_id) ?? $cart;

		if (! empty($cart['final_reminder'])) {
			$this->process_final_reminder($cart);
			return;
		}

		$status = $this->eligibility->get_status($cart, $this->settings_repository->get());
		if (empty($status['eligible_now'])) {
			$this->schedule_case($cart_id);
			return;
		}

		$step = absint($status['current_step']);
		if (WCCR_Email_Scheduler::RESULT_SENT !== $this->sender->send_step($cart, $step)) {
			$this->retry_or_close($cart_id, $step);
			return;
		}

		$this->schedule_case($cart_id);
	}

	/**
	 * Send the single reminder that follows a partial purchase, then close the case.
	 *
	 * @param array<string, mixed> $cart Case row.
	 */
	private function process_final_reminder(array $cart): void
	{
		$cart_id = absint($cart['id']);
		if ($this->existing_next_time($cart) > time() + MINUTE_IN_SECONDS) {
			$this->schedule_at($cart_id, $this->existing_next_time($cart));
			return;
		}

		// One attempt only: a failed final reminder is not worth insisting on.
		$sent = WCCR_Email_Scheduler::RESULT_SENT === $this->sender->send_final_reminder($cart);
		$this->cart_repository->close_case($cart_id, $sent ? 'partial_purchase' : 'send_failed');
	}

	/**
	 * Retry a failed send with back-off, or give up after 3 attempts.
	 */
	private function retry_or_close(int $cart_id, int $step): void
	{
		$failures = $this->email_log_repository->count_failed_for_step($cart_id, $step);
		$delay    = self::RETRY_DELAYS[$failures - 1] ?? null;

		if (null === $delay) {
			$this->cart_repository->close_case($cart_id, 'send_failed');
			return;
		}

		$this->schedule_at($cart_id, time() + $delay);
	}

	/**
	 * Schedule the case action and remember the time on the row.
	 */
	private function schedule_at(int $cart_id, int $timestamp): void
	{
		$timestamp = max(time(), $timestamp);
		WCCR_Action_Scheduler::schedule_send($cart_id, $timestamp);
		$this->cart_repository->set_next_email_at($cart_id, $timestamp);
	}

	/**
	 * Return the stored next email time of a case, or 0.
	 *
	 * @param array<string, mixed> $cart Case row.
	 */
	private function existing_next_time(array $cart): int
	{
		$next = (string) ($cart['next_email_at_gmt'] ?? '');
		return '' !== $next ? (int) strtotime($next . ' UTC') : 0;
	}

	/**
	 * Never start emailing very old carts (e.g. backlog found after upgrading from v0.1.x).
	 *
	 * @param array<string, mixed> $cart Case row.
	 */
	private function is_too_old(array $cart): bool
	{
		$abandoned = strtotime((string) ($cart['abandoned_at_gmt'] ?? '') . ' UTC');
		$max_days  = max(1, absint(apply_filters('wccr_max_case_age_days', 30)));

		return $abandoned && $abandoned < time() - ($max_days * DAY_IN_SECONDS);
	}

	/**
	 * Whether a case can still receive emails.
	 *
	 * @param array<string, mixed> $cart Case row.
	 */
	private function is_open(array $cart): bool
	{
		return in_array((string) ($cart['status'] ?? ''), array('abandoned', 'clicked'), true);
	}

	/**
	 * Per-case lock so a manual run and a scheduled action never send the same email twice.
	 */
	private function lock(int $cart_id): bool
	{
		$name = 'wccr_lock_' . $cart_id;
		if (add_option($name, time(), '', false)) {
			return true;
		}

		if ((int) get_option($name, 0) < time() - self::LOCK_TTL) {
			delete_option($name);
			return add_option($name, time(), '', false);
		}

		return false;
	}

	/**
	 * Release the per-case lock.
	 */
	private function unlock(int $cart_id): void
	{
		delete_option('wccr_lock_' . $cart_id);
	}
}
