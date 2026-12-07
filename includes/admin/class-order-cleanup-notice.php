<?php
defined('ABSPATH') || exit;

/**
 * Notice on the settings tab that fills the empty retention periods of the native WooCommerce
 * cleanup (Settings > Accounts & Privacy). The plugin only writes those settings: WooCommerce
 * is the one that moves orders to the trash, and only after an explicit click and confirmation.
 */
final class WCCR_Order_Cleanup_Notice
{
	private const DAYS = 30;

	private const OPTIONS = array(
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

		// Set to 1 by admin.js only when the user accepts the confirmation dialog.
		if ('1' !== sanitize_text_field(wp_unslash($_POST['wccr_order_cleanup_confirmed'] ?? ''))) {
			add_settings_error('wccr_settings', 'wccr_cleanup_unconfirmed', __('Nothing was changed: the confirmation was not received. Reload the page and try again.', 'vfwoo_woocommerce-cart-recovery'), 'error');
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
		add_settings_error('wccr_settings', 'wccr_cleanup_activated', sprintf(__('30 days set in WooCommerce for: %s.', 'vfwoo_woocommerce-cart-recovery'), self::get_status_list($empty)), 'updated');
	}

	/**
	 * Print the notice while any of the three periods is empty. It has its own form, so it must
	 * be printed outside the settings form.
	 */
	public static function render(): void
	{
		$empty = self::get_empty_statuses();
		if (empty($empty) || ! current_user_can('manage_woocommerce')) {
			return;
		}

		$trash_days   = self::get_trash_days();
		$settings_url = admin_url('admin.php?page=wc-settings&tab=account');
?>
		<div class="notice notice-warning inline">
			<p><strong><?php esc_html_e('Old unpaid orders are not cleaned up automatically', 'vfwoo_woocommerce-cart-recovery'); ?></strong></p>
			<p>
				<?php
				/* translators: %s: list of order status names */
				echo esc_html(sprintf(__('WooCommerce has no retention period for these order statuses: %s.', 'vfwoo_woocommerce-cart-recovery'), self::get_status_list($empty)));
				?>
			</p>
			<?php if ($trash_days <= 0) : ?>
				<p><?php esc_html_e('The trash is disabled on this site (EMPTY_TRASH_DAYS is 0), so the cleanup could delete orders permanently. For that reason it cannot be activated from here.', 'vfwoo_woocommerce-cart-recovery'); ?></p>
				<p><a href="<?php echo esc_url($settings_url); ?>"><?php esc_html_e('Open the WooCommerce privacy settings', 'vfwoo_woocommerce-cart-recovery'); ?></a></p>
			<?php else : ?>
				<p><?php esc_html_e('If you activate it, WooCommerce will move to the trash the orders in those statuses created more than 30 days ago, including old ones and ones this plugin never handled.', 'vfwoo_woocommerce-cart-recovery'); ?></p>
				<?php if (in_array('cancelled', $empty, true)) : ?>
					<p><?php esc_html_e('Cancelled orders include those cancelled by hand, even if they had been paid before.', 'vfwoo_woocommerce-cart-recovery'); ?></p>
				<?php endif; ?>
				<p><?php esc_html_e('WooCommerce does this once a day, not this plugin. Orders that are processing, on hold, completed or refunded are not affected, and periods already set are not changed.', 'vfwoo_woocommerce-cart-recovery'); ?></p>
				<p>
					<?php
					/* translators: %d: number of days orders stay in the trash */
					echo esc_html(sprintf(_n('The trash is emptied automatically: after %d day those orders are deleted permanently.', 'The trash is emptied automatically: after %d days those orders are deleted permanently.', $trash_days, 'vfwoo_woocommerce-cart-recovery'), $trash_days));
					?>
				</p>
				<form method="post" class="wccr-order-cleanup-form">
					<?php wp_nonce_field('wccr_activate_order_cleanup', 'wccr_order_cleanup_nonce'); ?>
					<input type="hidden" name="wccr_order_cleanup_confirmed" value="0">
					<p>
						<button type="submit" class="button button-primary"><?php esc_html_e('Activate 30 days', 'vfwoo_woocommerce-cart-recovery'); ?></button>
						<a href="<?php echo esc_url($settings_url); ?>"><?php esc_html_e('Change the periods in WooCommerce', 'vfwoo_woocommerce-cart-recovery'); ?></a>
					</p>
				</form>
			<?php endif; ?>
		</div>
<?php
	}

	/**
	 * Print one line with the current periods. Unlike the notice, it stays once they are set.
	 */
	public static function render_summary(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		$labels = array(
			/* translators: %s: retention period of pending orders, e.g. "30 days" */
			'pending'   => __('Pending %s', 'vfwoo_woocommerce-cart-recovery'),
			/* translators: %s: retention period of failed orders, e.g. "30 days" */
			'failed'    => __('failed %s', 'vfwoo_woocommerce-cart-recovery'),
			/* translators: %s: retention period of cancelled orders, e.g. "30 days" */
			'cancelled' => __('cancelled %s', 'vfwoo_woocommerce-cart-recovery'),
		);
		$parts = array();

		foreach (self::OPTIONS as $status => $option) {
			$parts[] = sprintf($labels[$status], self::get_period_label(wc_parse_relative_date_option(get_option($option))));
		}
?>
		<p class="wccr-toolbar wccr-cleanup-summary">
			<span>
				<strong><?php esc_html_e('WooCommerce order cleanup:', 'vfwoo_woocommerce-cart-recovery'); ?></strong>
				<?php echo esc_html(implode(' · ', $parts)); ?> ·
				<a href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=account')); ?>"><?php esc_html_e('Change', 'vfwoo_woocommerce-cart-recovery'); ?></a>
			</span>
		</p>
<?php
	}

	/**
	 * @param array{number:int|string,unit:string} $period Parsed WooCommerce relative date option.
	 */
	private static function get_period_label(array $period): string
	{
		$number = (int) $period['number'];
		if ($number <= 0) {
			return __('no period', 'vfwoo_woocommerce-cart-recovery');
		}

		$format = match ($period['unit']) {
			/* translators: %d: number of weeks */
			'weeks'  => _n('%d week', '%d weeks', $number, 'vfwoo_woocommerce-cart-recovery'),
			/* translators: %d: number of months */
			'months' => _n('%d month', '%d months', $number, 'vfwoo_woocommerce-cart-recovery'),
			/* translators: %d: number of years */
			'years'  => _n('%d year', '%d years', $number, 'vfwoo_woocommerce-cart-recovery'),
			/* translators: %d: number of days */
			default  => _n('%d day', '%d days', $number, 'vfwoo_woocommerce-cart-recovery'),
		};

		return sprintf($format, $number);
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
	private static function get_trash_days(): int
	{
		return defined('EMPTY_TRASH_DAYS') ? (int) EMPTY_TRASH_DAYS : 30;
	}
}
