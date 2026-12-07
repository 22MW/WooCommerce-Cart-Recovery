<?php
defined('ABSPATH') || exit;

/**
 * Send one recovery email for one case (the "when" lives in WCCR_Recovery_Scheduler).
 *
 * v0.2.x rules:
 * - The coupon is created right before sending and deleted again if the send fails.
 * - Every email carries an unsubscribe link.
 * - A final reminder (after a partial purchase) never carries a coupon.
 */
final class WCCR_Email_Scheduler
{
	public const RESULT_SENT   = 'sent';
	public const RESULT_FAILED = 'failed';

	public function __construct(
		private WCCR_Email_Log_Repository $email_log_repository,
		private WCCR_Settings_Repository $settings_repository,
		private WCCR_Coupon_Service $coupon_service,
		private WCCR_Email_Renderer $email_renderer,
		private WCCR_Recovery_Service $recovery_service,
		private WCCR_Audit_Logger $audit_logger
	) {}

	/**
	 * Send a regular sequence step.
	 *
	 * @param array<string, mixed> $cart Cart row.
	 */
	public function send_step(array $cart, int $step): string
	{
		$settings      = $this->settings_repository->get();
		$step_settings = $this->settings_repository->get_localized_step_settings($settings, $step, (string) ($cart['locale'] ?? ''));

		return $this->send($cart, $step, $step_settings, absint($settings['coupon_expiry_days'] ?? 7));
	}

	/**
	 * Send the single final reminder after a partial purchase (content of the next step, no coupon).
	 *
	 * @param array<string, mixed> $cart Cart row.
	 */
	public function send_final_reminder(array $cart): string
	{
		$settings      = $this->settings_repository->get();
		$sent_steps    = $this->email_log_repository->get_sent_steps_for_cart(absint($cart['id']));
		$step          = min(3, max(1, (int) (empty($sent_steps) ? 1 : max($sent_steps) + 1)));
		$step_settings = $this->settings_repository->get_localized_step_settings($settings, $step, (string) ($cart['locale'] ?? ''));

		$step_settings['discount_type']   = 'none';
		$step_settings['discount_amount'] = 0;

		return $this->send($cart, $step, $step_settings, absint($settings['coupon_expiry_days'] ?? 7));
	}

	/**
	 * Render and send one email, logging the outcome.
	 *
	 * @param array<string, mixed> $cart          Cart row.
	 * @param array<string, mixed> $step_settings Step settings.
	 */
	private function send(array $cart, int $step, array $step_settings, int $coupon_expiry_days): string
	{
		$cart_id     = absint($cart['id']);
		$locale      = (string) ($cart['locale'] ?? '');
		$subject     = sanitize_text_field((string) ($step_settings['subject'] ?? ''));
		$coupon_code = null;
		$switched    = WCCR_Plugin_Locale_Switcher::switch_to_locale($locale);

		try {
			$coupon_code     = $this->coupon_service->maybe_generate_coupon($cart, $step_settings, $coupon_expiry_days);
			$recovery_url    = $this->recovery_service->build_recovery_url($cart_id, $coupon_code, $step, $coupon_expiry_days);
			$unsubscribe_url = WCCR_Unsubscribe::build_url($cart);
			$email           = $this->email_renderer->render($cart, $step_settings, $recovery_url, $coupon_code, $unsubscribe_url);
			$subject         = sanitize_text_field((string) ($email['subject'] ?? ''));
			$message         = (string) ($email['message'] ?? '');

			if ('' === $subject || '' === trim(wp_strip_all_tags($message))) {
				return $this->fail($cart, $step, $subject, __('Localized email content is empty.', 'vfwoo_woocommerce-cart-recovery'), $coupon_code);
			}

			$headers = apply_filters('wccr_email_headers', array('Content-Type: text/html; charset=UTF-8'), $cart, $step);
			$headers = $this->add_unsubscribe_header((array) $headers, $unsubscribe_url);

			do_action('wccr_before_recovery_email_send', $cart, $step, $subject);

			if (! wp_mail(sanitize_email((string) $cart['email']), $subject, $message, $headers)) {
				return $this->fail($cart, $step, $subject, 'wp_mail failed', $coupon_code);
			}

			$this->email_log_repository->insert_sent($cart_id, $step, $locale, $subject, $coupon_code);
			$this->audit_logger->log('email_sent', 'cart', $cart_id, array('step' => $step));
			do_action('wccr_after_recovery_email_send', $cart, $step, $subject);

			return self::RESULT_SENT;
		} catch (Throwable $throwable) {
			return $this->fail($cart, $step, $subject, substr(sanitize_text_field($throwable->getMessage()), 0, 500), $coupon_code);
		} finally {
			if ($switched) {
				WCCR_Plugin_Locale_Switcher::restore_previous_locale();
			}
		}
	}

	/**
	 * Log a failed attempt and delete the coupon created for it, so no orphan coupons remain.
	 *
	 * @param array<string, mixed> $cart Cart row.
	 */
	private function fail(array $cart, int $step, string $subject, string $error, ?string $coupon_code): string
	{
		if ($coupon_code) {
			$this->coupon_service->revoke_coupons(array($coupon_code));
		}

		$this->email_log_repository->insert_failed(absint($cart['id']), $step, (string) ($cart['locale'] ?? ''), $subject, $error);

		return self::RESULT_FAILED;
	}

	/**
	 * Add the standard List-Unsubscribe header (one-click capable mail clients show a button).
	 *
	 * @param string[] $headers Existing headers.
	 * @return string[]
	 */
	private function add_unsubscribe_header(array $headers, string $unsubscribe_url): array
	{
		if ('' !== $unsubscribe_url) {
			$headers[] = 'List-Unsubscribe: <' . esc_url_raw($unsubscribe_url) . '>';
			// RFC 8058: lets Gmail and others show their one-click unsubscribe (POST handled by WCCR_Unsubscribe).
			$headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
		}

		return $headers;
	}
}
