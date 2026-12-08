<?php
/**
 * Bootstrap for unit tests: pure-PHP rules, no WordPress loaded.
 */

define('ABSPATH', __DIR__ . '/');

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/stubs/wordpress.php';
require_once __DIR__ . '/stubs/order-util.php';
require_once dirname(__DIR__) . '/includes/class-installer.php';
require_once dirname(__DIR__) . '/includes/class-github-updater.php';
require_once dirname(__DIR__) . '/includes/class-safe-hooks.php';
require_once dirname(__DIR__) . '/includes/class-action-scheduler.php';
require_once dirname(__DIR__) . '/includes/repositories/class-settings-limits.php';
require_once dirname(__DIR__) . '/includes/repositories/class-wc-carts-repository.php';
require_once dirname(__DIR__) . '/includes/email/class-unsubscribe.php';
require_once dirname(__DIR__) . '/includes/snapshot/class-line-snapshot.php';
require_once dirname(__DIR__) . '/includes/purchase/class-partial-purchase-rule.php';
require_once dirname(__DIR__) . '/includes/purchase/class-purchase-checker.php';
require_once dirname(__DIR__) . '/includes/domain/class-pending-order-detector.php';
require_once dirname(__DIR__) . '/includes/domain/class-cleanup-service.php';
require_once dirname(__DIR__) . '/includes/domain/class-wc-cart-cleanup-service.php';
require_once dirname(__DIR__) . '/includes/domain/class-coupon-service.php';
require_once dirname(__DIR__) . '/includes/domain/class-email-eligibility-service.php';
require_once dirname(__DIR__) . '/includes/privacy/class-privacy.php';
require_once dirname(__DIR__) . '/includes/admin/class-order-cleanup-notice.php';
require_once dirname(__DIR__) . '/includes/admin/class-order-cleanup-settings.php';
require_once dirname(__DIR__) . '/includes/admin/class-documentation.php';
require_once dirname(__DIR__) . '/includes/admin/class-admin-menu.php';
require_once dirname(__DIR__) . '/includes/checkout/class-classic-checkout-capture-adapter.php';
require_once dirname(__DIR__) . '/includes/checkout/class-blocks-checkout-capture-adapter.php';
