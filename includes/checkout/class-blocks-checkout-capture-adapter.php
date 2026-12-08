<?php
defined('ABSPATH') || exit;

/**
 * Light checkout capture (v0.2.x).
 *
 * - Checkout Blocks: no plugin JS at all. WooCommerce already sends the customer email to the
 *   Store API (cart/update-customer), so we hook there server-side.
 * - Classic checkout: one tiny script that sends the email once when the field changes.
 * - The public AJAX endpoint is nonce-protected and rate limited.
 *
 * The old "watch every input" script can be re-enabled for Blocks with the
 * `wccr_blocks_js_fallback` filter if a theme breaks the Store API flow.
 */
final class WCCR_Blocks_Checkout_Capture_Adapter
{
	private const RATE_LIMIT_PER_MINUTE = 10;

	public function __construct(
		private WCCR_Cart_Capture_Service $cart_capture_service
	) {}

	/**
	 * Register Store API and AJAX capture hooks.
	 */
	public function register_hooks(): void
	{
		add_action('woocommerce_store_api_cart_update_customer_from_request', WCCR_Safe_Hooks::wrap(array($this, 'capture_from_store_api')), 10, 2);
		add_action('wp_enqueue_scripts', WCCR_Safe_Hooks::wrap(array($this, 'enqueue_capture_script')));
		add_action('wp_ajax_wccr_capture_checkout_contact', WCCR_Safe_Hooks::wrap(array($this, 'ajax_capture_checkout_contact')));
		add_action('wp_ajax_nopriv_wccr_capture_checkout_contact', WCCR_Safe_Hooks::wrap(array($this, 'ajax_capture_checkout_contact')));
	}

	/**
	 * Capture contact details from Store API customer updates (Checkout Blocks).
	 *
	 * @param mixed $customer Store API customer object.
	 * @param mixed $request  Store API request.
	 */
	public function capture_from_store_api($customer, $request): void
	{
		$email = '';
		$name  = null;
		if (is_object($request) && method_exists($request, 'get_param')) {
			$billing = $request->get_param('billing_address');
			if (is_array($billing) && ! empty($billing['email'])) {
				$email = sanitize_email((string) $billing['email']);
			}
			if (is_array($billing)) {
				$full_name = trim(trim((string) ($billing['first_name'] ?? '')) . ' ' . trim((string) ($billing['last_name'] ?? '')));
				$name      = '' !== $full_name ? $full_name : null;
			}
		}

		$this->cart_capture_service->capture_current_cart($email ?: null, $name, 'blocks');
	}

	/**
	 * Enqueue the email-only script on the classic checkout (and on Blocks only if the fallback filter asks for it).
	 */
	public function enqueue_capture_script(): void
	{
		if (! function_exists('is_checkout') || ! is_checkout() || is_wc_endpoint_url('order-received')) {
			return;
		}

		$is_blocks = $this->is_blocks_checkout();
		if ($is_blocks && ! apply_filters('wccr_blocks_js_fallback', false)) {
			return;
		}

		$file = $is_blocks ? 'blocks-checkout-capture.js' : 'classic-email-capture.js';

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
	 * Persist contact details from AJAX capture.
	 */
	public function ajax_capture_checkout_contact(): void
	{
		check_ajax_referer('wccr_capture_checkout_contact', 'nonce');

		if ($this->is_rate_limited()) {
			wp_send_json_error(array('message' => 'rate_limited'), 429);
		}

		$email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
		$name  = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';

		$this->cart_capture_service->capture_current_cart(
			'' !== $email ? $email : null,
			'' !== $name ? $name : null,
			'classic'
		);

		wp_send_json_success();
	}

	/**
	 * Allow at most N capture requests per minute per WooCommerce session (or IP as fallback).
	 */
	private function is_rate_limited(): bool
	{
		$identity = function_exists('WC') && WC()->session ? (string) WC()->session->get_customer_id() : '';
		if ('' === $identity) {
			$identity = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
		}

		$key   = 'wccr_rl_' . md5($identity . '|' . gmdate('YmdHi'));
		$count = (int) get_transient($key);
		$limit = (int) apply_filters('wccr_capture_rate_limit', self::RATE_LIMIT_PER_MINUTE);

		if ($count >= $limit) {
			return true;
		}

		set_transient($key, $count + 1, 2 * MINUTE_IN_SECONDS);
		return false;
	}

	/**
	 * Whether the checkout page uses the Checkout block.
	 */
	private function is_blocks_checkout(): bool
	{
		$page_id = function_exists('wc_get_page_id') ? wc_get_page_id('checkout') : 0;
		return $page_id > 0 && function_exists('has_block') && has_block('woocommerce/checkout', $page_id);
	}
}
