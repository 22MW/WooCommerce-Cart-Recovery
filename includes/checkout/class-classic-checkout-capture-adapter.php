<?php
defined('ABSPATH') || exit;

/**
 * Capture checkout details from the classic WooCommerce checkout flow.
 */
final class WCCR_Classic_Checkout_Capture_Adapter
{
	public function __construct(
		private WCCR_Cart_Capture_Service $cart_capture_service
	) {}

	/**
	 * Register classic checkout capture hooks.
	 */
	public function register_hooks(): void
	{
		// Only the classic form prints this hook (shortcode, Elementor widget...), whatever page holds it.
		add_action('woocommerce_after_checkout_form', WCCR_Safe_Hooks::wrap(array($this, 'enqueue_capture_script')));
		add_action('woocommerce_checkout_update_order_review', WCCR_Safe_Hooks::wrap(array($this, 'capture_checkout_email')));
		// Server-side capture of cart changes once the email is known (logged-in users or after the first capture).
		add_action('woocommerce_cart_updated', WCCR_Safe_Hooks::wrap(array($this, 'capture_cart')));
		add_action('woocommerce_store_api_checkout_update_order_from_request', WCCR_Safe_Hooks::wrap(array($this, 'capture_blocks_order_request')), 10, 2);
	}

	/**
	 * Enqueue the email-only script while the classic checkout form is being printed (it goes in the footer).
	 */
	public function enqueue_capture_script(): void
	{
		self::enqueue_script('classic-email-capture.js');
	}

	/**
	 * Enqueue a capture script with the data it needs. Both scripts share the handle, so a page never gets two.
	 */
	public static function enqueue_script(string $file): void
	{
		wp_enqueue_script('wccr-checkout-capture', WCCR_PLUGIN_URL . 'assets/js/' . $file, array(), WCCR_VERSION, true);
		wp_localize_script(
			'wccr-checkout-capture',
			'WCCRCheckoutCapture',
			array(
				'ajaxUrl' => admin_url('admin-ajax.php'),
				'nonce'   => wp_create_nonce('wccr_capture_checkout_contact'),
			)
		);
	}

	/**
	 * Capture cart updates from the classic cart page.
	 */
	public function capture_cart(): void
	{
		$this->cart_capture_service->capture_current_cart(null, null, 'classic');
	}

	/**
	 * Capture checkout contact details from serialized posted data.
	 */
	public function capture_checkout_email(string $posted_data): void
	{
		parse_str($posted_data, $data);
		$name = trim(trim((string) ($data['billing_first_name'] ?? '')) . ' ' . trim((string) ($data['billing_last_name'] ?? '')));
		$this->cart_capture_service->capture_current_cart(
			isset($data['billing_email']) ? sanitize_email((string) $data['billing_email']) : null,
			'' !== $name ? $name : null,
			'classic'
		);
	}

	/**
	 * Capture checkout contact details from Checkout Blocks order updates.
	 *
	 * @param mixed $order   Order object.
	 * @param mixed $request REST request.
	 */
	public function capture_blocks_order_request($order, $request): void
	{
		$email = null;
		$name  = null;

		if (method_exists($request, 'get_param')) {
			$billing_address = $request->get_param('billing_address');
			if (is_array($billing_address) && ! empty($billing_address['email'])) {
				$email = sanitize_email((string) $billing_address['email']);
			}
			if (is_array($billing_address)) {
				$full_name = trim(trim((string) ($billing_address['first_name'] ?? '')) . ' ' . trim((string) ($billing_address['last_name'] ?? '')));
				$name      = '' !== $full_name ? $full_name : null;
			}
		}

		$this->cart_capture_service->capture_current_cart($email ?: null, $name, 'blocks');
	}
}
