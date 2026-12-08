<?php
defined('ABSPATH') || exit;

/**
 * Minimum and allowed values of the settings, applied when they are saved and when they are read.
 *
 * An empty or invalid number never ends up as 0: 0 days of cleanup would delete every case and log,
 * and 0 minutes would send the emails right away. For the cleanup, empty, invalid or 0 means the
 * default 90 days, so clearing the field never deletes recent data. The same goes for the days
 * without activity of the WooCommerce carts cleanup: empty, invalid or 0 is 30, and the minimum is 7.
 */
final class WCCR_Settings_Limits
{
	public const MIN_ABANDON_MINUTES    = 1;
	public const MIN_CLEANUP_DAYS       = 7;
	public const MIN_COUPON_EXPIRY_DAYS = 1;
	public const MIN_DELAY_MINUTES      = 1;
	public const MIN_WC_CART_DAYS       = 7;
	public const DEFAULT_CLEANUP_DAYS   = 90;
	public const DEFAULT_WC_CART_DAYS   = 30;
	public const DISCOUNT_TYPES         = array('none', 'percent', 'fixed_cart');

	/**
	 * Bring the values present in a settings payload within their limits.
	 *
	 * @param array<string, mixed> $settings Settings payload.
	 * @return array<string, mixed>
	 */
	public static function apply(array $settings): array
	{
		$minimums = array(
			'abandon_after_minutes' => self::MIN_ABANDON_MINUTES,
			'coupon_expiry_days'    => self::MIN_COUPON_EXPIRY_DAYS,
		);

		foreach ($minimums as $key => $minimum) {
			if (array_key_exists($key, $settings)) {
				$settings[$key] = self::at_least($settings[$key], $minimum);
			}
		}

		if (array_key_exists('cleanup_days', $settings)) {
			$days                     = is_numeric($settings['cleanup_days']) ? (int) $settings['cleanup_days'] : 0;
			$settings['cleanup_days'] = $days < 1 ? self::DEFAULT_CLEANUP_DAYS : max(self::MIN_CLEANUP_DAYS, $days);
		}

		if (array_key_exists('wc_cart_cleanup_days', $settings)) {
			$settings['wc_cart_cleanup_days'] = self::wc_cart_days($settings['wc_cart_cleanup_days']);
		}

		if (array_key_exists('wc_cart_cleanup_enabled', $settings)) {
			$settings['wc_cart_cleanup_enabled'] = empty($settings['wc_cart_cleanup_enabled']) ? 0 : 1;
		}

		foreach ((array) ($settings['steps'] ?? array()) as $step => $step_settings) {
			if (is_array($step_settings)) {
				$settings['steps'][$step] = self::apply_to_step($step_settings);
			}
		}

		return $settings;
	}

	/**
	 * Days without activity of the WooCommerce carts cleanup: empty, invalid or 0 is the default,
	 * anything below the minimum goes up to it.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function wc_cart_days($value): int
	{
		$days = is_numeric($value) ? (int) $value : 0;

		return $days < 1 ? self::DEFAULT_WC_CART_DAYS : max(self::MIN_WC_CART_DAYS, $days);
	}

	/**
	 * @param array<string, mixed> $step Step settings.
	 * @return array<string, mixed>
	 */
	private static function apply_to_step(array $step): array
	{
		if (array_key_exists('delay_minutes', $step)) {
			$step['delay_minutes'] = self::at_least($step['delay_minutes'], self::MIN_DELAY_MINUTES);
		}

		if (array_key_exists('discount_type', $step) && ! in_array($step['discount_type'], self::DISCOUNT_TYPES, true)) {
			$step['discount_type'] = 'none';
		}

		if (array_key_exists('discount_amount', $step)) {
			$amount = is_numeric($step['discount_amount']) ? (float) $step['discount_amount'] : 0.0;
			$amount = is_finite($amount) ? max(0.0, $amount) : 0.0;

			if ('percent' === ($step['discount_type'] ?? '')) {
				$amount = min(100.0, $amount);
			}

			$step['discount_amount'] = $amount;
		}

		return $step;
	}

	/**
	 * @param mixed $value Raw value.
	 */
	private static function at_least($value, int $minimum): int
	{
		return max($minimum, is_numeric($value) ? (int) $value : 0);
	}
}
