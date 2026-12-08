<?php
defined('ABSPATH') || exit;

final class WCCR_Installer
{
	/**
	 * Database schema/data version. Bump it whenever tables or migrations change.
	 */
	public const DB_VERSION = '0.2.2';

	private const UPGRADE_LOCK = 'wccr_db_upgrade';

	/**
	 * Run activation tasks: create tables and schedule recurring actions.
	 */
	public static function activate(): void
	{
		self::install();
	}

	/**
	 * Run deactivation tasks: remove every scheduled plugin action.
	 */
	public static function deactivate(): void
	{
		WCCR_Action_Scheduler::unschedule_all_actions();
	}

	/**
	 * Install or upgrade only when the stored DB version is older than the code.
	 *
	 * Reads one autoloaded option, so it adds no query to normal page loads. Tables and data
	 * are only migrated from wp-admin, cron or WP-CLI (never on a shop request), one request
	 * at a time.
	 */
	public static function maybe_upgrade(): void
	{
		// Not tied to DB_VERSION: stored on the first request after the code is deployed.
		self::order_sync_cutoff();

		if (! self::needs_upgrade((string) get_option('wccr_db_version', '0')) || ! self::is_background_or_admin_request()) {
			return;
		}

		if (! class_exists('WP_Upgrader')) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}

		// WordPress core lock (atomic, unlike add_option); it expires if a migration dies halfway.
		if (! WP_Upgrader::create_lock(self::UPGRADE_LOCK, 10 * MINUTE_IN_SECONDS)) {
			return;
		}

		try {
			// Another request may have finished the migration while this one was waiting.
			wp_cache_delete('alloptions', 'options');
			if (self::needs_upgrade((string) get_option('wccr_db_version', '0'))) {
				self::install();
			}
		} finally {
			WP_Upgrader::release_lock(self::UPGRADE_LOCK);
		}
	}

	/**
	 * Whether this request may run a migration: wp-admin (not AJAX, which the shop also uses),
	 * cron or WP-CLI.
	 */
	private static function is_background_or_admin_request(): bool
	{
		if (wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
			return true;
		}

		return is_admin() && ! wp_doing_ajax();
	}

	/**
	 * Timestamp from which the periodic unpaid order sync imports orders.
	 *
	 * Stored only once (first activation, or first request after updating) and never moved, so
	 * orders created before it never get recovery emails from the periodic sync.
	 */
	public static function order_sync_cutoff(): int
	{
		$cutoff = (int) get_option('wccr_sync_orders_since', 0);
		if ($cutoff > 0) {
			return $cutoff;
		}

		$cutoff = time();
		add_option('wccr_sync_orders_since', $cutoff, '', true);
		return $cutoff;
	}

	/**
	 * Return whether a stored DB version requires running the installer.
	 */
	public static function needs_upgrade(string $stored_version): bool
	{
		return version_compare($stored_version, self::DB_VERSION, '<');
	}

	/**
	 * Create tables, run migrations, schedule actions and store the DB version.
	 */
	private static function install(): void
	{
		self::create_tables();
		self::run_migrations();
		WCCR_Action_Scheduler::ensure_recurring_actions();
		update_option('wccr_db_version', self::DB_VERSION, true);
	}

	/**
	 * Create or update all plugin database tables.
	 */
	public static function create_tables(): void
	{
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$carts_table     = $wpdb->prefix . 'wccr_abandoned_carts';
		$emails_table    = $wpdb->prefix . 'wccr_email_log';

		// Drop legacy `email` index before dbDelta — TEXT columns cannot be indexed without a key length.
		if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $carts_table)) === $carts_table) {
			$existing_indexes = $wpdb->get_results("SHOW INDEX FROM {$carts_table}", ARRAY_A);
			if (is_array($existing_indexes)) {
				foreach ($existing_indexes as $idx) {
					if ('email' === ($idx['Key_name'] ?? '')) {
						$wpdb->query("ALTER TABLE {$carts_table} DROP INDEX `email`");
						break;
					}
				}
			}
		}

		dbDelta(
			"CREATE TABLE {$carts_table} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				session_key VARCHAR(191) NOT NULL,
				user_id BIGINT UNSIGNED NULL,
				email TEXT NULL,
				email_hash VARCHAR(64) NOT NULL DEFAULT '',
				customer_name VARCHAR(190) NULL,
				locale VARCHAR(20) NOT NULL DEFAULT '',
				cart_hash VARCHAR(64) NOT NULL DEFAULT '',
				cart_payload LONGTEXT NULL,
				cart_total DECIMAL(18,4) NOT NULL DEFAULT 0,
				currency VARCHAR(10) NOT NULL DEFAULT '',
				status VARCHAR(20) NOT NULL DEFAULT 'active',
				source VARCHAR(20) NOT NULL DEFAULT 'classic',
				primary_source VARCHAR(20) NOT NULL DEFAULT 'cart',
				linked_order_id BIGINT UNSIGNED NULL,
				is_merged TINYINT(1) NOT NULL DEFAULT 0,
				last_activity_gmt DATETIME NOT NULL,
				abandoned_at_gmt DATETIME NULL,
				clicked_at_gmt DATETIME NULL,
				clicked_step TINYINT UNSIGNED NULL,
				recovered_at_gmt DATETIME NULL,
				recovered_order_id BIGINT UNSIGNED NULL,
				recovered_total DECIMAL(18,4) NULL,
				next_email_at_gmt DATETIME NULL,
				sequence_done TINYINT(1) NOT NULL DEFAULT 0,
				final_reminder TINYINT(1) NOT NULL DEFAULT 0,
				closed_reason VARCHAR(30) NOT NULL DEFAULT '',
				pending_lines LONGTEXT NULL,
				created_at_gmt DATETIME NOT NULL,
				updated_at_gmt DATETIME NOT NULL,
				PRIMARY KEY (id),
				KEY session_key (session_key),
				KEY status_activity (status, last_activity_gmt),
				KEY queue_state (status, sequence_done, next_email_at_gmt),
				KEY user_id (user_id),
				KEY email_hash (email_hash),
				KEY linked_order_id (linked_order_id),
				KEY updated_at_gmt (updated_at_gmt)
			) {$charset_collate};"
		);

		$audit_table = $wpdb->prefix . 'wccr_audit_log';

		dbDelta(
			"CREATE TABLE {$audit_table} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				action VARCHAR(50) NOT NULL,
				object_type VARCHAR(50) NOT NULL,
				object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				ip_address VARCHAR(45) NOT NULL DEFAULT '',
				extra TEXT NULL,
				created_at_gmt DATETIME NOT NULL,
				PRIMARY KEY (id),
				KEY action_object (action, object_type, object_id),
				KEY created_at_gmt (created_at_gmt)
			) {$charset_collate};"
		);

		dbDelta(
			"CREATE TABLE {$emails_table} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				cart_id BIGINT UNSIGNED NOT NULL,
				step TINYINT UNSIGNED NOT NULL,
				locale VARCHAR(20) NOT NULL DEFAULT '',
				subject_snapshot TEXT NULL,
				coupon_code VARCHAR(100) NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'queued',
				sent_at_gmt DATETIME NULL,
				clicked_at_gmt DATETIME NULL,
				error_message TEXT NULL,
				created_at_gmt DATETIME NOT NULL,
				PRIMARY KEY (id),
				KEY cart_step (cart_id, step),
				KEY status_created (status, created_at_gmt)
			) {$charset_collate};"
		);

		self::store_initial_settings();
		add_option('wccr_first_activated_at', gmdate('Y-m-d H:i:s'));
		self::order_sync_cutoff();
	}

	/**
	 * Save the settings of a first installation. add_option() only writes when the option does not
	 * exist, and only a first installation has no `wccr_settings` (every earlier version created it
	 * on activation). So a new installation starts with the WooCommerce carts cleanup on, while an
	 * update keeps its saved settings, which lack that key and read the default (off).
	 */
	public static function store_initial_settings(): void
	{
		add_option('wccr_settings', WCCR_Settings_Repository::new_install_settings());
	}

	/**
	 * Run versioned data migrations.
	 */
	private static function run_migrations(): void
	{
		$current = (string) get_option('wccr_db_version', '0');

		if (version_compare($current, '0.1.47', '<')) {
			self::migrate_0147_fix_abandoned_at();
			update_option('wccr_db_version', '0.1.47');
		}

		if (version_compare($current, '0.2.0', '<')) {
			self::migrate_0200_one_off_fixes();
		}

		if (version_compare($current, '0.2.1', '<')) {
			// Drop the old every-minute recurring actions; install() re-creates the new schedule.
			WCCR_Action_Scheduler::unschedule_all_actions();
		}
	}

	/**
	 * One-off data fixes that used to run on every request before v0.2.0.
	 */
	private static function migrate_0200_one_off_fixes(): void
	{
		global $wpdb;

		$table = $wpdb->prefix . 'wccr_abandoned_carts';
		$wpdb->query($wpdb->prepare("UPDATE {$table} SET status = %s, recovered_at_gmt = NULL WHERE status = %s AND (recovered_order_id IS NULL OR recovered_order_id = 0)", 'clicked', 'recovered'));

		// Encrypt legacy plaintext PII in batches until nothing is left (bounded loop).
		for ($i = 0; $i < 200; $i++) {
			if (0 === WCCR_Cart_Repository::migrate_encrypt_pii()) {
				break;
			}
		}
	}

	/**
	 * Fix abandoned_at_gmt for order-backed carts inserted with the wrong date in v0.1.46.
	 */
	private static function migrate_0147_fix_abandoned_at(): void
	{
		global $wpdb;

		$table = $wpdb->prefix . 'wccr_abandoned_carts';
		$wpdb->query(
			"UPDATE {$table}
			 SET abandoned_at_gmt = updated_at_gmt
			 WHERE primary_source = 'order'
			   AND abandoned_at_gmt < '2026-01-01 00:00:00'"
		);
	}
}
