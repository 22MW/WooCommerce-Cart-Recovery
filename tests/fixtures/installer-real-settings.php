<?php
/**
 * Child process of InstallerTest: runs WCCR_Installer::store_initial_settings() with the REAL
 * WCCR_Settings_Repository (the unit stub is only defined if the real class is not loaded first).
 *
 * Usage: php installer-real-settings.php <scenario>   Prints the resulting `wccr_settings` as JSON.
 * Scenarios: new | update | reactivate
 */
define('ABSPATH', __DIR__ . '/');

$root = dirname(__DIR__, 2);
require_once $root . '/includes/repositories/class-settings-limits.php';
require_once $root . '/includes/repositories/class-settings-repository.php';
require_once __DIR__ . '/../stubs/wordpress.php';
require_once $root . '/includes/class-installer.php';

function wp_parse_args($args, $defaults = array()): array
{
	return array_merge($defaults, (array) $args);
}

// What the real repository calls and the shared stubs do not provide.
if (! function_exists('get_locale')) {
	function get_locale(): string
	{
		return 'en_US';
	}
}

if ('WCCR_Settings_Repository' !== (new ReflectionClass('WCCR_Settings_Repository'))->getName() || str_contains((string) (new ReflectionClass('WCCR_Settings_Repository'))->getFileName(), 'stubs')) {
	fwrite(STDERR, "The stub was loaded instead of the real class.\n");
	exit(2);
}

wccr_test_reset();
unset($GLOBALS['wccr_test']['options']['wccr_settings']);

switch ($argv[1] ?? '') {
	case 'update':
		// Settings saved by 0.2.7 or earlier: no key for the new cleanup.
		$GLOBALS['wccr_test']['options']['wccr_settings'] = array('cleanup_days' => 120, 'abandon_after_minutes' => 30);
		break;
	case 'reactivate':
		$GLOBALS['wccr_test']['options']['wccr_settings'] = array('wc_cart_cleanup_enabled' => 0, 'wc_cart_cleanup_days' => 45);
		break;
}

WCCR_Installer::store_initial_settings();

$settings = $GLOBALS['wccr_test']['options']['wccr_settings'];
$read     = (new WCCR_Settings_Repository())->get();

echo json_encode(array(
	'stored'  => array_intersect_key($settings, array_flip(array('wc_cart_cleanup_enabled', 'wc_cart_cleanup_days', 'cleanup_days', 'abandon_after_minutes'))),
	'has_key' => array_key_exists('wc_cart_cleanup_enabled', $settings),
	'read'    => array('enabled' => $read['wc_cart_cleanup_enabled'], 'days' => $read['wc_cart_cleanup_days']),
));
