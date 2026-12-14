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
 * They are never autosaved and never travel with the general settings: the card has its own button
 * and its own form (the fields point to it with the `form` attribute, so they stay out of the
 * general form that admin.js sends on every change).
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
	 * Print the card with the three fields. It sits in the settings page, but its fields belong to its own form.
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
	?>
		<div class="wccr-card wccr-order-cleanup-fields">
			<div class="wccr-section-title"><?php esc_html_e('WooCommerce order cleanup periods', 'woocommerce-cart-recovery'); ?></div>
			<p class="description"><?php esc_html_e('WooCommerce, not this plugin, moves to the trash the orders in each status created more than that long ago, once a day. It includes old orders and orders this plugin never handled. Leave a period empty to turn that cleanup off.', 'woocommerce-cart-recovery'); ?></p>
			<div class="wccr-settings-top-grid">
				<?php foreach ($labels as $status => $label) : ?>
					<div class="wccr-field-pair">
						<label class="wccr-field-pair__label" for="wccr_trash_<?php echo esc_attr($status); ?>_number"><?php echo esc_html($label); ?></label>
						<input class="wccr-field-pair__input" type="number" step="1" min="1" form="<?php echo esc_attr(self::FORM_ID); ?>" id="wccr_trash_<?php echo esc_attr($status); ?>_number" name="wccr_trash[<?php echo esc_attr($status); ?>][number]" value="<?php echo esc_attr((string) $periods[$status]['number']); ?>">
						<select class="wccr-field-pair__select" form="<?php echo esc_attr(self::FORM_ID); ?>" name="wccr_trash[<?php echo esc_attr($status); ?>][unit]" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: order status, e.g. "Pending orders" */ __('Unit of the period for: %s', 'woocommerce-cart-recovery'), $label)); ?>">
							<?php foreach ($units as $unit => $unit_label) : ?>
								<option value="<?php echo esc_attr($unit); ?>" <?php selected($periods[$status]['unit'], $unit); ?>><?php echo esc_html($unit_label); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="description"><?php esc_html_e('Cancelled orders include those cancelled by hand, even if they had been paid before.', 'woocommerce-cart-recovery'); ?> <?php esc_html_e('These are the same periods as in WooCommerce > Settings > Accounts & Privacy: changing them here changes them there. Lowering a period can send many existing orders to the trash on the next pass.', 'woocommerce-cart-recovery'); ?></p>
			<?php if ($trash <= 0) : ?>
				<p class="description"><strong><?php esc_html_e('The trash is disabled on this site (EMPTY_TRASH_DAYS is 0): WooCommerce would delete these orders permanently.', 'woocommerce-cart-recovery'); ?></strong></p>
			<?php else : ?>
				<p class="description">
					<?php
					/* translators: %d: number of days orders stay in the trash */
					echo esc_html(sprintf(_n('The trash is emptied automatically: after %d day those orders are deleted permanently.', 'The trash is emptied automatically: after %d days those orders are deleted permanently.', $trash, 'woocommerce-cart-recovery'), $trash));
					?>
				</p>
			<?php endif; ?>
			<p><button type="submit" form="<?php echo esc_attr(self::FORM_ID); ?>" class="button button-primary"><?php esc_html_e('Save periods', 'woocommerce-cart-recovery'); ?></button></p>
		</div>
	<?php
	}

	/**
	 * Print the card's own (empty) form that its fields and button point to. It must be printed
	 * OUTSIDE the general settings form: browsers drop a form nested inside another.
	 */
	public static function render_form(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			return;
		}
	?>
		<form method="post" id="<?php echo esc_attr(self::FORM_ID); ?>">
			<?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD); ?>
		</form>
	<?php
	}
}
