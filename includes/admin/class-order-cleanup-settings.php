<?php
defined('ABSPATH') || exit;

/**
 * Fields of the settings tab for the retention periods of the native WooCommerce cleanup of
 * pending, failed and cancelled orders (WooCommerce > Settings > Accounts & Privacy).
 *
 * It reads and writes the same three WooCommerce options, in the same shape
 * (`array('number' => int|'', 'unit' => ...)`), so there is no copy: a change here is a change
 * in WooCommerce and the other way round. The plugin never trashes or deletes an order: WooCommerce
 * does it once a day, using these periods.
 *
 * They never travel with the general settings: they have their own normal form and button, printed
 * after the general settings form (the one saved without reloading).
 */
final class WCCR_Order_Cleanup_Settings
{
	public const NONCE_ACTION = 'wccr_save_order_periods';
	public const NONCE_FIELD  = 'wccr_order_periods_nonce';
	public const FORM_ID      = 'wccr-order-periods-form';

	/**
	 * Save the periods after a POST of the card's own button (nonce and capability checked).
	 */
	public static function maybe_save_periods(): void
	{
		if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || ! isset($_POST[self::NONCE_FIELD])) {
			return;
		}

		if (! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD])), self::NONCE_ACTION)) {
			return;
		}

		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		self::save_from_post($_POST);
		add_settings_error('wccr_settings', 'wccr_periods_saved', __('Order cleanup periods saved.', 'woocommerce-cart-recovery'), 'updated');
	}

	/**
	 * Current period of each status, parsed the same way WooCommerce parses it.
	 *
	 * @return array<string, array{number:int|string,unit:string}>
	 */
	public static function get(): array
	{
		$periods = array();

		foreach (WCCR_Order_Cleanup_Notice::OPTIONS as $status => $option) {
			$periods[$status] = wc_parse_relative_date_option(get_option($option));
		}

		return $periods;
	}

	/**
	 * Save the periods sent by the settings form. Only the statuses present in the request are
	 * written, so a request without these fields never changes them. A request without
	 * permission writes nothing.
	 *
	 * @param array<string, mixed> $post Raw request data (already unslashed or not: it is cleaned here).
	 */
	public static function save_from_post(array $post): void
	{
		if (! current_user_can('manage_woocommerce') || ! isset($post['wccr_trash']) || ! is_array($post['wccr_trash'])) {
			return;
		}

		$sent = wp_unslash($post['wccr_trash']);

		foreach (WCCR_Order_Cleanup_Notice::OPTIONS as $status => $option) {
			if (! isset($sent[$status]) || ! is_array($sent[$status])) {
				continue;
			}

			$raw = array(
				'number' => isset($sent[$status]['number']) && is_scalar($sent[$status]['number']) ? sanitize_text_field((string) $sent[$status]['number']) : '',
				'unit'   => isset($sent[$status]['unit']) && is_scalar($sent[$status]['unit']) ? sanitize_text_field((string) $sent[$status]['unit']) : 'days',
			);

			// Empty or 0 turns that cleanup off; an unknown unit becomes days. Same as WooCommerce.
			$period = wc_parse_relative_date_option($raw);
			if (empty($period['number'])) {
				$period['number'] = ''; // Not 0: the format is int|''.
			}

			update_option($option, $period, false);
		}
	}

	/**
	 * Print the three periods in their own normal form (kit pieces): number and unit on one line
	 * for each status, the explanation and the "Save periods" button. It goes outside the general
	 * settings form (a form inside another is dropped by the browser) and is never saved with it.
	 */
	public static function render_fields(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		$periods = self::get();
		$labels  = array(
			'pending'   => __('Pending orders', 'woocommerce-cart-recovery'),
			'failed'    => __('Failed orders', 'woocommerce-cart-recovery'),
			'cancelled' => __('Cancelled orders', 'woocommerce-cart-recovery'),
		);
		$units   = array(
			'days'   => __('Day(s)', 'woocommerce-cart-recovery'),
			'weeks'  => __('Week(s)', 'woocommerce-cart-recovery'),
			'months' => __('Month(s)', 'woocommerce-cart-recovery'),
			'years'  => __('Year(s)', 'woocommerce-cart-recovery'),
		);
		$trash   = WCCR_Order_Cleanup_Notice::get_trash_days();

		\VF_Admin_Kit::form_start(array('id' => self::FORM_ID, 'savebar' => false));
		wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD);
		\VF_Admin_Kit::text(esc_html__('WooCommerce, not this plugin, moves to the trash the orders in each status created more than that long ago, once a day. It includes old orders and orders this plugin never handled. Leave a period empty to turn that cleanup off.', 'woocommerce-cart-recovery'));

		foreach ($labels as $status => $label) {
			$id = 'wccr_trash_' . $status . '_number';
			\VF_Admin_Kit::row_start($id, $label);
			\VF_Admin_Kit::actions_start();
			\VF_Admin_Kit::input(
				array(
					'id'    => $id,
					'name'  => 'wccr_trash[' . $status . '][number]',
					'type'  => 'number',
					'value' => (string) $periods[$status]['number'],
					'attrs' => array('min' => '1', 'step' => '1'),
				)
			);
			\VF_Admin_Kit::select(
				array(
					'name'    => 'wccr_trash[' . $status . '][unit]',
					'value'   => (string) $periods[$status]['unit'],
					'options' => $units,
					/* translators: %s: order status, e.g. "Pending orders" */
					'attrs'   => array('aria-label' => sprintf(__('Unit of the period for: %s', 'woocommerce-cart-recovery'), $label)),
				)
			);
			\VF_Admin_Kit::actions_end();
			\VF_Admin_Kit::row_end();
		}

		\VF_Admin_Kit::text(esc_html__('Cancelled orders include those cancelled by hand, even if they had been paid before.', 'woocommerce-cart-recovery') . ' ' . esc_html__('These are the same periods as in WooCommerce > Settings > Accounts & Privacy: changing them here changes them there. Lowering a period can send many existing orders to the trash on the next pass.', 'woocommerce-cart-recovery'));
		if ($trash <= 0) {
			\VF_Admin_Kit::note('<strong>' . esc_html__('The trash is disabled on this site (EMPTY_TRASH_DAYS is 0): WooCommerce would delete these orders permanently.', 'woocommerce-cart-recovery') . '</strong>', 'warning');
		} else {
			/* translators: %d: number of days orders stay in the trash */
			\VF_Admin_Kit::text(esc_html(sprintf(_n('The trash is emptied automatically: after %d day those orders are deleted permanently.', 'The trash is emptied automatically: after %d days those orders are deleted permanently.', $trash, 'woocommerce-cart-recovery'), $trash)));
		}

		\VF_Admin_Kit::actions_start();
		\VF_Admin_Kit::button(__('Save periods', 'woocommerce-cart-recovery'), array('type' => 'submit', 'variant' => 'primary'));
		\VF_Admin_Kit::actions_end();
		\VF_Admin_Kit::ajax_form_end();
	}
}
