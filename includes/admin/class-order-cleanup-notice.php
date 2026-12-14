<?php
defined('ABSPATH') || exit;

/**
 * Notice on the settings tab that fills the empty retention periods of the native WooCommerce
 * cleanup (Settings > Accounts & Privacy). The plugin only writes those settings: WooCommerce
 * is the one that moves orders to the trash, and only after an explicit click and confirmation.
 * The periods themselves are edited in WCCR_Order_Cleanup_Settings.
 */
final class WCCR_Order_Cleanup_Notice
{
	private const DAYS = 30;

	/** Status => WooCommerce option, shared with the settings fields (same options, no copy). */
	public const OPTIONS = array(
		'pending'   => 'woocommerce_trash_pending_orders',
		'failed'    => 'woocommerce_trash_failed_orders',
		'cancelled' => 'woocommerce_trash_cancelled_orders',
	);

	/**
	 * Fill the empty periods with 30 days after a confirmed POST from the notice button.
	 */
	public static function maybe_activate(): void
	{
		if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || ! isset($_POST['wccr_order_cleanup_nonce'])) {
			return;
		}

		if (! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wccr_order_cleanup_nonce'])), 'wccr_activate_order_cleanup')) {
			return;
		}

		if (! current_user_can('manage_woocommerce') || self::get_trash_days() <= 0) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		// Sent as 1 by the button only after the kit confirmation is accepted (it needs JavaScript).
		if ('1' !== sanitize_text_field(wp_unslash($_POST['wccr_order_cleanup_confirmed'] ?? ''))) {
			add_settings_error('wccr_settings', 'wccr_cleanup_unconfirmed', __('Nothing was changed: the confirmation was not received. Reload the page and try again.', 'woocommerce-cart-recovery'), 'error');
			return;
		}

		$empty = self::get_empty_statuses();
		if (empty($empty)) {
			return;
		}

		foreach ($empty as $status) {
			// Same shape WooCommerce saves for its relative_date_selector fields.
			update_option(self::OPTIONS[$status], array('number' => self::DAYS, 'unit' => 'days'), false);
		}

		/* translators: %s: list of order status names */
		add_settings_error('wccr_settings', 'wccr_cleanup_activated', sprintf(__('30 days set in WooCommerce for: %s.', 'woocommerce-cart-recovery'), self::get_status_list($empty)), 'updated');
	}

	/**
	 * Print the notice while any of the three periods is empty: a kit warning and the "Activate 30
	 * days" button, a normal POST sent only after the kit confirmation (it carries the confirmation
	 * field, so it needs JavaScript). It must be printed outside the general settings form.
	 */
	public static function render(): void
	{
		$empty = self::get_empty_statuses();
		if (empty($empty) || ! current_user_can('manage_woocommerce')) {
			return;
		}

		$trash_days   = self::get_trash_days();
		$settings_url = admin_url('admin.php?page=wc-settings&tab=account');

		/* translators: %s: list of order status names */
		$html = '<p><strong>' . esc_html__('Old unpaid orders are not cleaned up automatically', 'woocommerce-cart-recovery') . '</strong></p><p>' . esc_html(sprintf(__('WooCommerce has no retention period for these order statuses: %s.', 'woocommerce-cart-recovery'), self::get_status_list($empty))) . '</p>';

		if ($trash_days <= 0) {
			$html .= '<p>' . esc_html__('The trash is disabled on this site (EMPTY_TRASH_DAYS is 0), so the cleanup could delete orders permanently. For that reason it cannot be activated from here.', 'woocommerce-cart-recovery') . '</p>';
			\VF_Admin_Kit::note($html, 'warning');
			\VF_Admin_Kit::actions_start();
			\VF_Admin_Kit::button(__('Open the WooCommerce privacy settings', 'woocommerce-cart-recovery'), array('url' => $settings_url));
			\VF_Admin_Kit::actions_end();
			return;
		}

		$html .= '<p>' . esc_html__('If you activate it, WooCommerce will move to the trash the orders in those statuses created more than 30 days ago, including old ones and ones this plugin never handled.', 'woocommerce-cart-recovery') . '</p>';
		if (in_array('cancelled', $empty, true)) {
			$html .= '<p>' . esc_html__('Cancelled orders include those cancelled by hand, even if they had been paid before.', 'woocommerce-cart-recovery') . '</p>';
		}
		$html .= '<p>' . esc_html__('WooCommerce does this once a day, not this plugin. Orders that are processing, on hold, completed or refunded are not affected, and periods already set are not changed.', 'woocommerce-cart-recovery') . '</p>';
		/* translators: %d: number of days orders stay in the trash */
		$html .= '<p>' . esc_html(sprintf(_n('The trash is emptied automatically: after %d day those orders are deleted permanently.', 'The trash is emptied automatically: after %d days those orders are deleted permanently.', $trash_days, 'woocommerce-cart-recovery'), $trash_days)) . '</p>';

		\VF_Admin_Kit::note($html, 'warning');
		\VF_Admin_Kit::actions_start();
		\VF_Admin_Kit::post_button(
			__('Activate 30 days', 'woocommerce-cart-recovery'),
			array(
				'url'           => add_query_arg(array('page' => 'wccr-cart-recovery', 'tab' => 'settings'), admin_url('admin.php')),
				'fields'        => array(
					'wccr_order_cleanup_nonce'     => wp_create_nonce('wccr_activate_order_cleanup'),
					'wccr_order_cleanup_confirmed' => '1',
				),
				'confirm'       => __('Activate 30 days? WooCommerce will move old unpaid orders to the trash, including those that already exist.', 'woocommerce-cart-recovery'),
				'confirm_title' => __('Activate 30 days', 'woocommerce-cart-recovery'),
				'confirm_ok'    => __('Activate 30 days', 'woocommerce-cart-recovery'),
			)
		);
		\VF_Admin_Kit::button(__('Change the periods in WooCommerce', 'woocommerce-cart-recovery'), array('url' => $settings_url));
		\VF_Admin_Kit::actions_end();
	}

	/**
	 * Statuses whose period is empty, read the same way WooCommerce reads it before cleaning.
	 *
	 * @return array<int, string>
	 */
	private static function get_empty_statuses(): array
	{
		$empty = array();

		foreach (self::OPTIONS as $status => $option) {
			$period = wc_parse_relative_date_option(get_option($option));
			if (empty($period['number'])) {
				$empty[] = $status;
			}
		}

		return $empty;
	}

	/**
	 * @param array<int, string> $statuses Order status slugs.
	 */
	private static function get_status_list(array $statuses): string
	{
		return implode(', ', array_map('wc_get_order_status_name', $statuses));
	}

	/**
	 * Days a trashed order is kept before WordPress deletes it. 0 means there is no trash.
	 */
	public static function get_trash_days(): int
	{
		return defined('EMPTY_TRASH_DAYS') ? (int) EMPTY_TRASH_DAYS : 30;
	}
}
