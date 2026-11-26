<?php
defined('ABSPATH') || exit;

/**
 * Unsubscribe link for recovery emails (required for commercial emails: LSSI/GDPR).
 *
 * - Every email carries a signed link and a List-Unsubscribe header.
 * - Clicking it stores the email hash in a suppression list and closes all open cases of that email.
 * - Suppressed emails are never captured, imported or emailed again.
 */
final class WCCR_Unsubscribe
{
	private const OPTION = 'wccr_unsubscribed_hashes';

	public function __construct(
		private WCCR_Cart_Repository $cart_repository
	) {}

	/**
	 * Register the public handler.
	 */
	public function register_hooks(): void
	{
		add_action('template_redirect', array($this, 'maybe_handle_request'), 5);
	}

	/**
	 * Build the signed unsubscribe URL for one case.
	 *
	 * @param array<string, mixed> $cart Case row (needs id and email_hash).
	 */
	public static function build_url(array $cart): string
	{
		$cart_id    = absint($cart['id'] ?? 0);
		$email_hash = (string) ($cart['email_hash'] ?? '');
		if (! $cart_id || '' === $email_hash) {
			return '';
		}

		return add_query_arg(
			array(
				'wccr_unsubscribe' => $cart_id,
				'wccr_u'           => self::token($cart_id, $email_hash),
			),
			home_url('/')
		);
	}

	/**
	 * Whether an email address asked not to receive recovery emails.
	 */
	public static function is_unsubscribed(?string $email): bool
	{
		$hash = WCCR_Cart_Repository::compute_email_hash($email);
		return '' !== $hash && in_array($hash, self::hashes(), true);
	}

	/**
	 * Handle a click on the unsubscribe link.
	 */
	public function maybe_handle_request(): void
	{
		if (! isset($_GET['wccr_unsubscribe'], $_GET['wccr_u'])) {
			return;
		}

		$cart_id = absint(wp_unslash($_GET['wccr_unsubscribe']));
		$token   = sanitize_text_field(wp_unslash($_GET['wccr_u']));
		$cart    = $cart_id ? $this->cart_repository->find_by_id($cart_id) : null;
		$hash    = $cart ? (string) ($cart['email_hash'] ?? '') : '';

		if ('' === $hash || ! hash_equals(self::token($cart_id, $hash), $token)) {
			wp_die(esc_html__('This unsubscribe link is not valid.', 'vfwoo_woocommerce-cart-recovery'), esc_html__('Unsubscribe', 'vfwoo_woocommerce-cart-recovery'), array('response' => 400));
		}

		$this->suppress($hash);
		$this->cart_repository->close_open_cases_by_email_hash($hash, 'unsubscribed');
		do_action('wccr_email_unsubscribed', $hash, $cart_id);

		wp_die(
			esc_html__('Done. You will not receive more reminders about this cart.', 'vfwoo_woocommerce-cart-recovery'),
			esc_html__('Unsubscribed', 'vfwoo_woocommerce-cart-recovery'),
			array('response' => 200, 'link_url' => esc_url(home_url('/')), 'link_text' => esc_html(get_bloginfo('name')))
		);
	}

	/**
	 * Add an email hash to the suppression list.
	 */
	private function suppress(string $hash): void
	{
		$hashes = self::hashes();
		if (! in_array($hash, $hashes, true)) {
			$hashes[] = $hash;
			update_option(self::OPTION, $hashes, false);
		}
	}

	/**
	 * Suppressed email hashes.
	 *
	 * @return string[]
	 */
	private static function hashes(): array
	{
		$hashes = get_option(self::OPTION, array());
		return is_array($hashes) ? array_values(array_filter(array_map('strval', $hashes))) : array();
	}

	/**
	 * Signed token bound to the case and its email.
	 */
	private static function token(int $cart_id, string $email_hash): string
	{
		return substr(hash_hmac('sha256', $cart_id . '|' . $email_hash, wp_salt('auth')), 0, 32);
	}
}
