<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

global $wpdb;

delete_option('wccr_settings');
delete_option('wccr_db_version');
delete_option('wccr_first_activated_at');
delete_option('wccr_sync_orders_since');
delete_option('wccr_archived_stats');
delete_option('wccr_db_upgrade.lock');
delete_transient('wccr_github_release_latest');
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
