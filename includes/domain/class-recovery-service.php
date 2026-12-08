<?php
defined('ABSPATH') || exit;

/**
 * Restore saved carts from secure recovery URLs.
 */
final class WCCR_Recovery_Service
{
	public function __construct(
		private WCCR_Cart_Repository $cart_repository,
		private WCCR_Email_Log_Repository $email_log_repository,
		private WCCR_Audit_Logger $audit_logger
	) {}

	/**
	 * Register public recovery hooks.
	 */
	public function init(): void
	{
		add_action('template_redirect', WCCR_Safe_Hooks::wrap(array($this, 'maybe_restore_cart')));
		add_filter('woocommerce_checkout_get_value', WCCR_Safe_Hooks::wrap(array($this, 'prefill_checkout_email')), 10, 2);
	}

	/**
	 * Build the public recovery URL for a cart and optional coupon.
	 */
	public function build_recovery_url(int $cart_id, ?string $coupon_code = null, int $step = 0, int $expiry_days = 30): string
	{
		$expires = time() + ($expiry_days * DAY_IN_SECONDS);
		$token   = wp_hash($cart_id . '|' . $expires . '|' . wp_salt('auth'));
		$args    = array(
			'wccr_recover' => $cart_id,
			'wccr_token'   => $token,
			'wccr_expires' => $expires,
		);

		if ($coupon_code) {
			$args['wccr_coupon'] = $coupon_code;
		}

		if ($step > 0) {
			$args['wccr_step'] = $step;
		}

		return apply_filters(
			'wccr_recovery_url',
			add_query_arg(
				$args,
				wc_get_cart_url()
			),
			$cart_id,
			$coupon_code,
			$step
		);
	}

	/**
	 * Restore the cart when a valid recovery link is visited.
	 */
	public function maybe_restore_cart(): void
	{
		$cart_id = isset($_GET['wccr_recover']) ? absint(wp_unslash($_GET['wccr_recover'])) : 0;
		$token   = isset($_GET['wccr_token']) ? sanitize_text_field(wp_unslash($_GET['wccr_token'])) : '';
		$expires = isset($_GET['wccr_expires']) ? absint(wp_unslash($_GET['wccr_expires'])) : 0;
		$coupon  = isset($_GET['wccr_coupon']) ? sanitize_text_field(wp_unslash($_GET['wccr_coupon'])) : '';
		$step    = isset($_GET['wccr_step']) ? absint(wp_unslash($_GET['wccr_step'])) : 0;

		if (! $cart_id || ! $token || ! $expires) {
			return;
		}

		if (time() > $expires) {
			return;
		}

		if (! hash_equals(wp_hash($cart_id . '|' . $expires . '|' . wp_salt('auth')), $token)) {
			return;
		}

		$cart = $this->cart_repository->find_by_id($cart_id);
		if (! $cart || empty($cart['cart_payload']) || ! function_exists('WC') || ! WC()->cart) {
			return;
		}

		if (isset($cart['status']) && 'recovered' === $cart['status']) {
			return;
		}

		if (! defined('WCCR_IS_RESTORING_CART')) {
			define('WCCR_IS_RESTORING_CART', true);
		}

		if (WC()->session) {
			WC()->session->set('wccr_recovered_cart_id', $cart_id);
		}

		$lines = WCCR_Line_Snapshot::normalize_all(json_decode((string) $cart['cart_payload'], true));
		if (empty($lines)) {
			return;
		}

		$already_restored = absint(WC()->session ? WC()->session->get('wccr_restored_cart_id', 0) : 0) === $cart_id;
		if (! $already_restored) {
			$this->restore_lines($lines);
			if (WC()->session) {
				WC()->session->set('wccr_restored_cart_id', $cart_id);
			}
		}

		if ($coupon && ! WC()->cart->has_discount($coupon)) {
			WC()->cart->apply_coupon($coupon);
		}

		// Store cart email in session so checkout can pre-fill billing_email.
		if (! empty($cart['email']) && WC()->session) {
			WC()->session->set('wccr_prefill_email', sanitize_email((string) $cart['email']));
		}

		// Persist session to DB before redirect so guest/incognito users retain the cart.
		$this->persist_session();

		// A closed case (e.g. after the final reminder) can still restore the cart, but stays closed.
		if ('closed' !== (string) ($cart['status'] ?? '')) {
			$this->cart_repository->mark_clicked($cart_id, $step);
		}
		if ($step > 0) {
			$this->email_log_repository->mark_step_clicked($cart_id, $step);
		}
		$this->audit_logger->log('recovery_clicked', 'cart', $cart_id, ['step' => $step]);
		do_action('wccr_cart_recovery_clicked', $cart_id);
		wp_safe_redirect(wc_get_checkout_url());
		exit;
	}

	/**
	 * Add each saved line back with its variation attributes and extra data.
	 *
	 * - Lines already in the cart are not added twice (the customer keeps what they have).
	 * - Lines that cannot be added (deleted, out of stock, booking slot taken) are listed in a notice
	 *   with a link to the product, instead of pretending the cart was fully recovered.
	 *
	 * @param array<int, array<string, mixed>> $lines v2 snapshot lines.
	 */
	private function restore_lines(array $lines): void
	{
		$missing = array();

		foreach ($lines as $line) {
			$product_id   = absint($line['product_id']);
			$variation_id = absint($line['variation_id']);
			$variation    = is_array($line['variation']) ? $line['variation'] : array();
			$extra        = is_array($line['extra']) ? $line['extra'] : array();
			$product      = wc_get_product($variation_id ?: $product_id);

			if (! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock()) {
				$missing[] = $product_id;
				continue;
			}

			$cart_key = WC()->cart->generate_cart_id($product_id, $variation_id, $variation, $extra);
			if (WC()->cart->find_product_in_cart($cart_key)) {
				continue;
			}

			$added = WC()->cart->add_to_cart($product_id, absint($line['quantity']), $variation_id, $variation, $extra);
			if (! $added) {
				$missing[] = $product_id;
			}
		}

		$this->notify_missing_lines($missing);
	}

	/**
	 * Tell the customer which products could not be restored, with links to choose them again.
	 *
	 * @param int[] $product_ids Product IDs.
	 */
	private function notify_missing_lines(array $product_ids): void
	{
		if (empty($product_ids) || ! function_exists('wc_add_notice')) {
			return;
		}

		$links = array();
		foreach (array_unique($product_ids) as $product_id) {
			$product = wc_get_product($product_id);
			if ($product instanceof WC_Product) {
				$links[] = '<a href="' . esc_url($product->get_permalink()) . '">' . esc_html($product->get_name()) . '</a>';
			}
		}

		$message = __('Some products from your saved cart are no longer available as they were. You can choose them again here:', 'woocommerce-cart-recovery');
		wc_add_notice($message . ' ' . ($links ? implode(', ', $links) : ''), 'notice');
	}

	/**
	 * Pre-fill billing_email in checkout with the email stored in session.
	 *
	 * Only fills when the field has no value (guest / incognito checkout).
	 *
	 * @param mixed  $value Field value.
	 * @param string $input Field key.
	 * @return mixed
	 */
	public function prefill_checkout_email(mixed $value, string $input): mixed
	{
		if ('billing_email' !== $input || ! empty($value)) {
			return $value;
		}

		if (! WC()->session) {
			return $value;
		}

		$email = sanitize_email((string) WC()->session->get('wccr_prefill_email', ''));
		return '' !== $email ? $email : $value;
	}

	/**
	 * Force WooCommerce to write the current session to the database
	 * and set the session cookie so it survives the redirect to checkout.
	 */
	private function persist_session(): void
	{
		if (! WC()->session) {
			return;
		}

		WC()->session->set_customer_session_cookie(true);
		WC()->cart->set_session();
		WC()->session->save_data();
	}
}
