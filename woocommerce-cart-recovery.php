<?php

/**
 * Plugin Name:       WooCommerce Cart Recovery
 * Plugin URI:        https://github.com/22MW/WooCommerce-Cart-Recovery
 * Update URI:        https://licenser-update.local/woocommerce-cart-recovery
 * Description:       Recover abandoned WooCommerce carts and pending orders with scheduled reminders, native coupons and locale-aware emails.
 * Version:           0.2.8.1
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            22MW
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woocommerce-cart-recovery
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:      11.3
 */

defined('ABSPATH') || exit;

define('WCCR_VERSION', '0.2.8.1');
define('WCCR_PLUGIN_FILE', __FILE__);
define('WCCR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WCCR_PLUGIN_URL', plugin_dir_url(__FILE__));
// Slug of this plugin in the 22MW Licenser. Fixed on purpose: never derived from the folder.
define('WCCR_PRODUCT_SLUG', 'woocommerce-cart-recovery');

require_once WCCR_PLUGIN_DIR . 'includes/class-requirements.php';
require_once WCCR_PLUGIN_DIR . 'includes/class-installer.php';

// 22MW license (shared core 1.1.0, copied in includes/licencia-22mw/). It only decides whether the
// plugin admin is open; the shop, emails and scheduled tasks never depend on it, so it is registered
// even when WooCommerce is not ready.
require_once WCCR_PLUGIN_DIR . 'includes/licencia-22mw/cargar.php';

// 22MW Admin Kit: loaded early, it only records this copy and its version (the class is declared the
// first time it is used, from the highest version any plugin brought). See 22mw-admin-kit/README.md.
if (is_admin()) {
	require_once WCCR_PLUGIN_DIR . '22mw-admin-kit/admin-kit.php';
}

/**
 * The only license instance of the request.
 */
function wccr_licencia(): \WCCR\Licencia22mw\Licencia
{
	static $licencia = null;
	if (null === $licencia) {
		$licencia = new \WCCR\Licencia22mw\Licencia(
			array(
				'prefijo'         => 'wccr',
				'producto_slug'   => WCCR_PRODUCT_SLUG,
				'version'         => WCCR_VERSION,
				'archivo'         => __FILE__,
				'nombre'          => 'Cart Recovery',
				'capacidad'       => 'manage_woocommerce',
				'claves_publicas' => array('k73s0t5b' => 'ZGVBqbgj5WA41rvLDziEwtSvaJ0VpIybkoaYqtcRdQU='),
			)
		);
	}
	return $licencia;
}
wccr_licencia()->registrar();
wccr_licencia()->enlaceFilaPlugins(admin_url('admin.php?page=wccr-cart-recovery&tab=license'));
register_deactivation_hook(__FILE__, array(wccr_licencia(), 'limpiarCron'));

require_once WCCR_PLUGIN_DIR . 'includes/class-safe-hooks.php';
require_once WCCR_PLUGIN_DIR . 'includes/class-action-scheduler.php';
require_once WCCR_PLUGIN_DIR . 'includes/interfaces/interface-locale-resolver.php';
require_once WCCR_PLUGIN_DIR . 'includes/locale/class-default-locale-resolver.php';
require_once WCCR_PLUGIN_DIR . 'includes/locale/class-wpml-locale-resolver.php';
require_once WCCR_PLUGIN_DIR . 'includes/locale/class-polylang-locale-resolver.php';
require_once WCCR_PLUGIN_DIR . 'includes/locale/class-locale-resolver-manager.php';
require_once WCCR_PLUGIN_DIR . 'includes/locale/class-plugin-locale-switcher.php';
require_once WCCR_PLUGIN_DIR . 'includes/repositories/class-settings-limits.php';
require_once WCCR_PLUGIN_DIR . 'includes/repositories/class-settings-repository.php';
require_once WCCR_PLUGIN_DIR . 'includes/repositories/class-cart-repository.php';
require_once WCCR_PLUGIN_DIR . 'includes/repositories/class-email-log-repository.php';
require_once WCCR_PLUGIN_DIR . 'includes/repositories/class-stats-repository.php';
require_once WCCR_PLUGIN_DIR . 'includes/repositories/class-wc-carts-repository.php';
require_once WCCR_PLUGIN_DIR . 'includes/snapshot/class-line-snapshot.php';
require_once WCCR_PLUGIN_DIR . 'includes/snapshot/class-order-snapshot-builder.php';
require_once WCCR_PLUGIN_DIR . 'includes/purchase/class-partial-purchase-rule.php';
require_once WCCR_PLUGIN_DIR . 'includes/purchase/class-purchase-checker.php';
require_once WCCR_PLUGIN_DIR . 'includes/email/class-unsubscribe.php';
require_once WCCR_PLUGIN_DIR . 'includes/privacy/class-privacy.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-cart-capture-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-abandoned-cart-detector.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-pending-order-detector.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-exclusion-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-exclusion-translation-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-coupon-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-email-eligibility-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-email-renderer.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-email-scheduler.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-recovery-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-audit-logger.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-cleanup-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-wc-cart-cleanup-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/domain/class-stats-service.php';
require_once WCCR_PLUGIN_DIR . 'includes/scheduling/class-recovery-scheduler.php';
require_once WCCR_PLUGIN_DIR . 'includes/checkout/class-classic-checkout-capture-adapter.php';
require_once WCCR_PLUGIN_DIR . 'includes/checkout/class-blocks-checkout-capture-adapter.php';
require_once WCCR_PLUGIN_DIR . 'includes/checkout/class-checkout-capture-coordinator.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-admin-menu.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-settings-page.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-order-cleanup-notice.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-order-cleanup-settings.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-documentation.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-abandoned-carts-page.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-stats-page.php';
require_once WCCR_PLUGIN_DIR . 'includes/admin/class-license-page.php';
require_once WCCR_PLUGIN_DIR . 'includes/class-plugin.php';

register_activation_hook(__FILE__, array('WCCR_Installer', 'activate'));
register_deactivation_hook(__FILE__, array('WCCR_Installer', 'deactivate'));

add_action(
	'before_woocommerce_init',
	static function (): void {
		if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
		}
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		if (! WCCR_Requirements::is_ready()) {
			add_action('admin_notices', array('WCCR_Requirements', 'render_notice'));
			return;
		}

		add_action(
			'init',
			static function (): void {
				load_plugin_textdomain('woocommerce-cart-recovery', false, dirname(plugin_basename(__FILE__)) . '/languages');
				WCCR_Plugin::instance()->init();
			}
		);
	}
);
