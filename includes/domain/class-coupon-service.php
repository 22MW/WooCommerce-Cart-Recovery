<?php
defined('ABSPATH') || exit;

/**
 * Generate and describe recovery coupons.
 */
final class WCCR_Coupon_Service
{
	/**
	 * Create a one-time coupon for a recovery step when discount settings apply.
	 *
	 * @param array<string, mixed> $cart          Cart row.
	 * @param array<string, mixed> $step_settings Step settings.
	 */
	public function maybe_generate_coupon(array $cart, array $step_settings, int $expiry_days): ?string
	{
		if (empty($step_settings['discount_type']) || 'none' === $step_settings['discount_type']) {
			return null;
		}

		if ((float) $cart['cart_total'] < (float) ($step_settings['min_cart_total'] ?? 0)) {
			return null;
		}

		$code   = $this->build_coupon_code($step_settings);
		$coupon = new WC_Coupon();
		$coupon->set_code($code);
		$coupon->set_discount_type('fixed_cart' === $step_settings['discount_type'] ? 'fixed_cart' : 'percent');
		$coupon->set_amount((float) ($step_settings['discount_amount'] ?? 0));
		$coupon->set_usage_limit(1);
		$coupon->set_date_expires(time() + max(1, $expiry_days) * DAY_IN_SECONDS);

		/**
		 * Filter coupon properties before saving.
		 *
		 * @param WC_Coupon            $coupon        The coupon object.
		 * @param array<string, mixed> $cart          Cart row.
		 * @param array<string, mixed> $step_settings Step settings.
		 */
		apply_filters('wccr_coupon_args', $coupon, $cart, $step_settings);

		$coupon->save();
		do_action('wccr_coupon_generated', $code, $cart, $step_settings);

		return $code;
	}

	/**
	 * Return a human-friendly label for a configured discount and optional code.
	 *
	 * @param array<string, mixed> $step_settings Step settings.
	 */
	public function get_coupon_label(array $step_settings, string $currency, ?string $coupon_code = null): string
	{
		$discount_type   = (string) ($step_settings['discount_type'] ?? 'none');
		$discount_amount = (float) ($step_settings['discount_amount'] ?? 0);

		if ('none' === $discount_type || $discount_amount <= 0) {
			return (string) $coupon_code;
		}

		if ('fixed_cart' === $discount_type) {
			$label = html_entity_decode(
				wp_strip_all_tags(wc_price($discount_amount, array('currency' => $currency))),
				ENT_QUOTES,
				get_bloginfo('charset')
			);
		} else {
			$label = wc_format_decimal($discount_amount, 0) . '%';
		}

		$label = sprintf(
			/* translators: %s: formatted discount label. */
			__('%s off', 'woocommerce-cart-recovery'),
			$label
		);

		if (empty($coupon_code)) {
			return $label;
		}

		return $label . ' - ' . $coupon_code;
	}

	/**
	 * Build the real coupon code stored in WooCommerce.
	 *
	 * @param array<string, mixed> $step_settings Step settings.
	 */
	private function build_coupon_code(array $step_settings): string
	{
		$discount_type   = (string) ($step_settings['discount_type'] ?? 'percent');
		$discount_amount = (float) ($step_settings['discount_amount'] ?? 0);
		$suffix          = strtoupper(bin2hex(random_bytes(6)));

		if ('fixed_cart' === $discount_type) {
			$amount_label = wc_format_decimal($discount_amount, 0) . 'EUR';
		} else {
			$amount_label = wc_format_decimal($discount_amount, 0) . 'P';
		}

		return 'CartRecover-' . $amount_label . '-' . $suffix;
	}

	/**
	 * Move unused recovery coupons to the trash so they can no longer be used.
	 *
	 * A coupon already used in an order is left alone: it belongs to that order's history (and its
	 * single use is already spent). WordPress empties the trash on its own later.
	 *
	 * @param string[] $codes Coupon codes to revoke.
	 */
	public function revoke_coupons(array $codes): void
	{
		foreach ($codes as $code) {
			$coupon_id = wc_get_coupon_id_by_code($code);
			if ($coupon_id <= 0) {
				continue;
			}

			$coupon = new WC_Coupon($coupon_id);
			if ($coupon->get_usage_count() > 0) {
				continue;
			}

			$coupon->delete(false);
			// WooCommerce keeps the code lookup cached after trashing a coupon.
			WC_Cache_Helper::invalidate_cache_group('coupons');
		}
	}
}
