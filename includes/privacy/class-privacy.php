<?php
defined('ABSPATH') || exit;

/**
 * WordPress privacy tools integration (Tools > Export / Erase Personal Data).
 */
final class WCCR_Privacy
{
	public function __construct(
		private WCCR_Cart_Repository $cart_repository,
		private WCCR_Email_Log_Repository $email_log_repository
	) {}

	/**
	 * Register exporter, eraser and privacy policy text.
	 */
	public function register_hooks(): void
	{
		add_filter('wp_privacy_personal_data_exporters', array($this, 'register_exporter'));
		add_filter('wp_privacy_personal_data_erasers', array($this, 'register_eraser'));
		add_action('admin_init', array($this, 'add_policy_text'));
	}

	/**
	 * @param array<string, mixed> $exporters Registered exporters.
	 * @return array<string, mixed>
	 */
	public function register_exporter(array $exporters): array
	{
		$exporters['wccr-cart-recovery'] = array(
			'exporter_friendly_name' => __('Cart Recovery', 'vfwoo_woocommerce-cart-recovery'),
			'callback'               => array($this, 'export'),
		);

		return $exporters;
	}

	/**
	 * @param array<string, mixed> $erasers Registered erasers.
	 * @return array<string, mixed>
	 */
	public function register_eraser(array $erasers): array
	{
		$erasers['wccr-cart-recovery'] = array(
			'eraser_friendly_name' => __('Cart Recovery', 'vfwoo_woocommerce-cart-recovery'),
			'callback'             => array($this, 'erase'),
		);

		return $erasers;
	}

	/**
	 * Export recovery cases and their email log for one email address.
	 *
	 * @return array{data:array<int, array<string, mixed>>, done:bool}
	 */
	public function export(string $email, int $page = 1): array
	{
		$data = array();

		foreach ($this->cart_repository->find_all_by_email($email) as $row) {
			$data[] = array(
				'group_id'    => 'wccr-cart-recovery',
				'group_label' => __('Abandoned cart recovery', 'vfwoo_woocommerce-cart-recovery'),
				'item_id'     => 'wccr-cart-' . absint($row['id']),
				'data'        => $this->export_fields($row),
			);
		}

		return array('data' => $data, 'done' => true);
	}

	/**
	 * Erase recovery cases and email logs for one email address.
	 *
	 * @return array{items_removed:bool, items_retained:bool, messages:string[], done:bool}
	 */
	public function erase(string $email, int $page = 1): array
	{
		$rows = $this->cart_repository->find_all_by_email($email);

		foreach ($rows as $row) {
			$cart_id = absint($row['id']);
			WCCR_Action_Scheduler::cancel_send($cart_id);
			// The WooCommerce order is never deleted; it is only flagged so the sync does not import it again.
			WCCR_Pending_Order_Detector::block_reimport(absint($row['linked_order_id'] ?? 0));
			$this->email_log_repository->delete_for_cart($cart_id);
			$this->cart_repository->delete_by_id($cart_id);
		}

		return array(
			'items_removed'  => ! empty($rows),
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested privacy policy text.
	 */
	public function add_policy_text(): void
	{
		if (! function_exists('wp_add_privacy_policy_content')) {
			return;
		}

		wp_add_privacy_policy_content(
			__('Cart Recovery', 'vfwoo_woocommerce-cart-recovery'),
			wp_kses_post(
				'<p>' . __('When you enter your email at checkout and do not complete the purchase, we store your email, name, language and cart contents to send you up to three reminders. Every reminder includes a link to stop them. This data is deleted automatically after the retention period configured by the store.', 'vfwoo_woocommerce-cart-recovery') . '</p>'
			)
		);
	}

	/**
	 * Build exported name/value pairs for one case.
	 *
	 * @param array<string, mixed> $row Decrypted case row.
	 * @return array<int, array{name:string, value:string}>
	 */
	private function export_fields(array $row): array
	{
		$fields = array(
			array('name' => __('Email', 'vfwoo_woocommerce-cart-recovery'), 'value' => (string) ($row['email'] ?? '')),
			array('name' => __('Name', 'vfwoo_woocommerce-cart-recovery'), 'value' => (string) ($row['customer_name'] ?? '')),
			array('name' => __('Status', 'vfwoo_woocommerce-cart-recovery'), 'value' => (string) ($row['status'] ?? '')),
			array('name' => __('Created', 'vfwoo_woocommerce-cart-recovery'), 'value' => (string) ($row['created_at_gmt'] ?? '')),
			array('name' => __('Products', 'vfwoo_woocommerce-cart-recovery'), 'value' => $this->products_text((string) ($row['cart_payload'] ?? ''))),
			array('name' => __('Emails sent', 'vfwoo_woocommerce-cart-recovery'), 'value' => (string) count($this->email_log_repository->get_logs_for_cart(absint($row['id'])))),
		);

		return $fields;
	}

	/**
	 * Human-readable product list from a stored payload.
	 */
	private function products_text(string $payload): string
	{
		$names = array();
		foreach (WCCR_Line_Snapshot::normalize_all(json_decode($payload, true)) as $line) {
			$product = wc_get_product($line['variation_id'] ?: $line['product_id']);
			$names[] = ($product ? $product->get_name() : '#' . $line['product_id']) . ' x' . $line['quantity'];
		}

		return implode(', ', $names);
	}
}
