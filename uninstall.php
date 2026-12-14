<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

global $wpdb;

// 22MW license: everything the core keeps on this site (state, lock, update cache, cron). The site
// is not released in the store: the customer does it with "Deactivate" first, or in My licenses.
require_once __DIR__ . '/includes/licencia-22mw/cargar.php';
(new \WCCR\Licencia22mw\Licencia(
	array(
		'prefijo'         => 'wccr',
		'producto_slug'   => 'woocommerce-cart-recovery', // WCCR_PRODUCT_SLUG (the main file is not loaded here).
		'version'         => (string) get_file_data(__DIR__ . '/woocommerce-cart-recovery.php', array('Version' => 'Version'))['Version'],
		'archivo'         => __DIR__ . '/woocommerce-cart-recovery.php',
		'nombre'          => 'Cart Recovery',
		'capacidad'       => 'manage_woocommerce',
		'claves_publicas' => array('k73s0t5b' => 'ZGVBqbgj5WA41rvLDziEwtSvaJ0VpIybkoaYqtcRdQU='),
	)
))->borrarTodo();

delete_option('wccr_settings');
delete_option('wccr_db_version');
delete_option('wccr_first_activated_at');
delete_option('wccr_sync_orders_since');
delete_option('wccr_archived_stats');
delete_option('wccr_db_upgrade.lock');
delete_transient('wccr_github_release_latest'); // Left by the old GitHub updater (until 0.2.8).
delete_transient('wccr_actions_checked');
$wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i", $wpdb->prefix . 'wccr_abandoned_carts'));
$wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i", $wpdb->prefix . 'wccr_email_log'));
$wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i", $wpdb->prefix . 'wccr_audit_log'));

wp_clear_scheduled_hook('wccr_detect_abandoned_carts');
wp_clear_scheduled_hook('wccr_sync_unpaid_orders');
wp_clear_scheduled_hook('wccr_process_recovery_queue');
wp_clear_scheduled_hook('wccr_cleanup_old_data');
wp_clear_scheduled_hook('wccr_cleanup_wc_carts');

if (function_exists('as_unschedule_all_actions')) {
	foreach (array('wccr_detect_abandoned_carts', 'wccr_sync_unpaid_orders', 'wccr_process_recovery_queue', 'wccr_cleanup_old_data', 'wccr_cleanup_wc_carts', 'wccr_send_step') as $wccr_hook) {
		as_unschedule_all_actions($wccr_hook, null, 'wccr');
	}
}

delete_option('wccr_unsubscribed_hashes');
$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('wccr_lock_') . '%'));
