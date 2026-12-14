<?php
defined('ABSPATH') || exit;

/**
 * Main plugin composition root.
 */
final class WCCR_Plugin
{
	private static ?self $instance = null;

	public static function instance(): self
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Bootstrap services, hooks and scheduled events.
	 */
	public function init(): void
	{
		WCCR_Installer::maybe_upgrade();

		$settings_repository  = new WCCR_Settings_Repository();
		$cart_repository      = new WCCR_Cart_Repository();
		$email_log_repository = new WCCR_Email_Log_Repository();
		$stats_repository     = new WCCR_Stats_Repository();
		$locale_resolver      = new WCCR_Locale_Resolver_Manager();
		$exclusion_service    = new WCCR_Exclusion_Service($settings_repository);
		$exclusion_translation_service = new WCCR_Exclusion_Translation_Service();
		$email_eligibility    = new WCCR_Email_Eligibility_Service($email_log_repository);
		$cart_capture_service = new WCCR_Cart_Capture_Service($cart_repository, $locale_resolver, $exclusion_service);
		$audit_logger         = new WCCR_Audit_Logger();
		$recovery_service     = new WCCR_Recovery_Service($cart_repository, $email_log_repository, $audit_logger);
		$pending_detector     = new WCCR_Pending_Order_Detector($cart_repository, $locale_resolver, $settings_repository, $exclusion_service);
		$coupon_service       = new WCCR_Coupon_Service();
		$email_renderer       = new WCCR_Email_Renderer($coupon_service);
		$email_scheduler      = new WCCR_Email_Scheduler($email_log_repository, $settings_repository, $coupon_service, $email_renderer, $recovery_service, $audit_logger);
		$purchase_checker     = new WCCR_Purchase_Checker($cart_repository);
		$recovery_scheduler   = new WCCR_Recovery_Scheduler($cart_repository, $email_log_repository, $settings_repository, $email_eligibility, $email_scheduler, $purchase_checker);
		$detector             = new WCCR_Abandoned_Cart_Detector($cart_repository, $settings_repository);
		$cleanup_service      = new WCCR_Cleanup_Service($cart_repository, $email_log_repository, $stats_repository, $settings_repository, $audit_logger);
		$wc_cart_cleanup      = new WCCR_WC_Cart_Cleanup_Service(new WCCR_WC_Carts_Repository(), $settings_repository, $audit_logger);
		$stats_service        = new WCCR_Stats_Service($cart_repository, $email_log_repository, $stats_repository);

		$checkout = new WCCR_Checkout_Capture_Coordinator(
			new WCCR_Classic_Checkout_Capture_Adapter($cart_capture_service),
			new WCCR_Blocks_Checkout_Capture_Adapter($cart_capture_service)
		);
		$checkout->register_hooks();

		$license      = wccr_licencia();
		$license_page = new WCCR_License_Page($license);
		$license_page->register_hooks();

		$settings_page = new WCCR_Settings_Page($settings_repository, $locale_resolver, $exclusion_translation_service, $detector, $recovery_scheduler, $pending_detector);
		$settings_page->register_hooks();

		$admin = new WCCR_Admin_Menu(
			$settings_page,
			new WCCR_Abandoned_Carts_Page($cart_repository, $email_log_repository, $stats_repository, $settings_repository, $email_eligibility, $stats_service, $audit_logger, $recovery_service),
			new WCCR_Stats_Page($stats_service),
			$license,
			$license_page
		);
		$admin->register_hooks();

		$recovery_service->init();
		$pending_detector->register_hooks();

		$purchase_checker->register_hooks();
		$recovery_scheduler->register_hooks();
		(new WCCR_Unsubscribe($cart_repository))->register_hooks();
		(new WCCR_Privacy($cart_repository, $email_log_repository))->register_hooks();

		add_action('wccr_detect_abandoned_carts', array($detector, 'run'));
		add_action('wccr_sync_unpaid_orders', array($pending_detector, 'sync_stale_pending_orders'));
		add_action('wccr_cleanup_old_data', array($cleanup_service, 'run'));
		add_action('wccr_cleanup_wc_carts', array($wc_cart_cleanup, 'run'));
		WCCR_Action_Scheduler::register_cleanup_hooks(); // [TF 2026-11-27] borrar tareas terminadas en cada pasada del detector

		$revoke_case_coupons = static function ($cart_id) use ($email_log_repository, $coupon_service): void {
			$codes = $email_log_repository->get_all_coupon_codes_for_cart(absint($cart_id));
			if ($codes) {
				$coupon_service->revoke_coupons($codes);
			}
		};
		add_action('wccr_cart_recovered', WCCR_Safe_Hooks::wrap($revoke_case_coupons), 10, 1);
		add_action('wccr_case_closed', WCCR_Safe_Hooks::wrap($revoke_case_coupons), 10, 1);

		// Re-check recurring actions only in wp-admin, never on storefront requests.
		add_action('admin_init', array('WCCR_Action_Scheduler', 'check_recurring_actions'));
	}
}
