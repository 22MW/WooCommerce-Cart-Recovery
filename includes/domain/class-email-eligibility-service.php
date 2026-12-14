<?php
defined('ABSPATH') || exit;

/**
 * Determine whether a cart is eligible for the next recovery email step.
 */
final class WCCR_Email_Eligibility_Service
{
	/** How late an email can go out (a working cron) without moving the next one. */
	private const LATE_TOLERANCE = 15 * MINUTE_IN_SECONDS;

	public function __construct(
		private WCCR_Email_Log_Repository $email_log_repository
	) {}

	/**
	 * Build a single source of truth for email eligibility per cart.
	 *
	 * @param array $cart Abandoned cart row.
	 * @param array $settings Plugin settings.
	 * @return array<string, mixed>
	 */
	public function get_status(array $cart, array $settings): array
	{
		$status = array(
			'current_step' => 0,
			'eligible_now' => false,
			'eligible_at_gmt' => '',
			'reason' => 'not_abandoned',
		);

		if (! in_array($cart['status'] ?? '', array('abandoned', 'clicked'), true)) {
			return $status;
		}

		if (empty($cart['abandoned_at_gmt'])) {
			$status['reason'] = 'missing_abandoned_at';
			return $status;
		}

		$sent_steps = $this->email_log_repository->get_sent_steps_for_cart(absint($cart['id']));
		$next_step  = 1;

		while (in_array($next_step, $sent_steps, true)) {
			$next_step++;
		}

		$status['current_step'] = $next_step;

		if ($next_step > 3) {
			$status['reason'] = 'all_steps_sent';
			return $status;
		}

		$step_settings = $settings['steps'][$next_step] ?? array();
		if (empty($step_settings['enabled'])) {
			$status['reason'] = 'step_disabled';
			return $status;
		}

		if ($this->requires_minimum_cart_total($step_settings) && (float) ($cart['cart_total'] ?? 0) < (float) ($step_settings['min_cart_total'] ?? 0)) {
			$status['reason'] = 'below_min_cart_total';
			return $status;
		}

		$delay_minutes = absint($step_settings['delay_minutes'] ?? 0);
		$eligible_at   = strtotime((string) $cart['abandoned_at_gmt'] . ' UTC') + ($delay_minutes * MINUTE_IN_SECONDS);

		if (false === $eligible_at) {
			$status['reason'] = 'invalid_abandoned_at';
			return $status;
		}

		$eligible_at               = $this->keep_distance($eligible_at, absint($cart['id']), $next_step, $settings);
		$status['eligible_at_gmt'] = gmdate('Y-m-d H:i:s', $eligible_at);

		if (time() < $eligible_at) {
			$status['reason'] = 'waiting_delay';
			return $status;
		}

		$status['eligible_now'] = true;
		$status['reason']       = 'eligible_now';

		/**
		 * Filter email eligibility before returning.
		 *
		 * @param array<string, mixed> $status   Eligibility status.
		 * @param array<string, mixed> $cart     Cart row.
		 * @param array<string, mixed> $settings Plugin settings.
		 */
		return apply_filters('wccr_email_eligibility', $status, $cart, $settings);
	}

	/**
	 * Keep the configured distance with the previous email when that one went out late (stopped
	 * cron), so the pending reminders do not arrive one after another.
	 *
	 * The distance is the difference between the two delays. Delays still count from abandonment:
	 * when the previous email was on time, the date does not change.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	private function keep_distance(int $due_at, int $cart_id, int $step, array $settings): int
	{
		if ($step < 2) {
			return $due_at;
		}

		$distance  = (absint($settings['steps'][$step]['delay_minutes'] ?? 0) - absint($settings['steps'][$step - 1]['delay_minutes'] ?? 0)) * MINUTE_IN_SECONDS;
		$last_sent = $distance > 0 ? $this->email_log_repository->get_last_sent_at_for_cart($cart_id) : 0;
		if (! $last_sent) {
			return $due_at;
		}

		$spaced_at = $last_sent + $distance;
		$late      = $spaced_at - $due_at; // Seconds the previous email went out after its date.

		return $late > min(self::LATE_TOLERANCE, intdiv($distance, 2)) ? $spaced_at : $due_at;
	}

	/**
	 * Return a human-readable label for an eligibility reason code.
	 */
	public function get_reason_label(string $reason): string
	{
		$labels = array(
			'not_abandoned'       => __('Not abandoned', 'woocommerce-cart-recovery'),
			'missing_abandoned_at' => __('Missing abandoned date', 'woocommerce-cart-recovery'),
			'all_steps_sent'      => __('All steps sent', 'woocommerce-cart-recovery'),
			'step_disabled'       => __('Step disabled', 'woocommerce-cart-recovery'),
			'below_min_cart_total' => __('Below minimum cart total', 'woocommerce-cart-recovery'),
			'invalid_abandoned_at' => __('Invalid abandoned date', 'woocommerce-cart-recovery'),
			'waiting_delay'       => __('Waiting for the delay', 'woocommerce-cart-recovery'),
			'eligible_now'        => __('Ready to send', 'woocommerce-cart-recovery'),
		);

		return $labels[$reason] ?? $reason;
	}

	/**
	 * Convert a GMT date into the site date and time format (Settings ▸ General), in the site
	 * time zone and language. Used only in the admin.
	 */
	public function format_gmt_for_display(string $datetime_gmt): string
	{
		if ('' === $datetime_gmt || '0000-00-00 00:00:00' === $datetime_gmt) {
			return '-';
		}

		$timestamp = strtotime($datetime_gmt . ' UTC');
		if (false === $timestamp) {
			return '-';
		}

		// wp_date() is date_i18n() with a real timestamp: site time zone and translated month names.
		return wp_date(get_option('date_format') . ' ' . get_option('time_format'), $timestamp);
	}

	/**
	 * Return whether this step uses a discount rule gated by a minimum cart total.
	 *
	 * @param array<string, mixed> $step_settings Email step settings.
	 */
	private function requires_minimum_cart_total(array $step_settings): bool
	{
		$discount_type = (string) ($step_settings['discount_type'] ?? 'none');
		return 'none' !== $discount_type;
	}
}
