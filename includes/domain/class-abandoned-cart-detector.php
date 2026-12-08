<?php
defined('ABSPATH') || exit;

/**
 * Detect carts that should transition from active to abandoned.
 */
final class WCCR_Abandoned_Cart_Detector
{
	public function __construct(
		private WCCR_Cart_Repository $cart_repository,
		private WCCR_Settings_Repository $settings_repository
	) {}

	/**
	 * Run the abandoned cart detection pass.
	 */
	public function run(): void
	{
		$settings = $this->settings_repository->get();
		$minutes  = max(WCCR_Settings_Limits::MIN_ABANDON_MINUTES, (int) apply_filters('wccr_abandon_after_minutes', $settings['abandon_after_minutes'] ?? 60));
		$ids      = $this->cart_repository->get_ids_to_abandon($minutes);
		$updated  = $this->cart_repository->mark_ids_abandoned($ids);

		if ($updated > 0) {
			do_action('wccr_cart_marked_abandoned', $updated);
			do_action('wccr_carts_abandoned', $ids);
		}
	}
}
