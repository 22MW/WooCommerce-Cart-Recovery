<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The installer must only run when the stored DB version is older than the code, from wp-admin,
 * cron or WP-CLI, and one request at a time.
 */
final class InstallerTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
		$GLOBALS['wccr_test']['options']['wccr_db_version'] = '0.2.1';
		// A held lock stops before the installer, which needs a real database.
		$GLOBALS['wccr_test']['lock_free'] = false;
	}

	public static function contexts(): array
	{
		return array(
			'shop visit' => array('front', array()),
			'AJAX'       => array('ajax', array()),
			'wp-admin'   => array('admin', array('create')),
			'cron'       => array('cron', array('create')),
		);
	}

	#[DataProvider('contexts')]
	public function test_migrations_never_start_on_a_shop_request(string $context, array $locks): void
	{
		$GLOBALS['wccr_test']['context'] = $context;

		WCCR_Installer::maybe_upgrade();

		$this->assertSame($locks, $GLOBALS['wccr_test']['locks']);
		$this->assertSame('0.2.1', $GLOBALS['wccr_test']['options']['wccr_db_version']);
	}

	public function test_a_migration_finished_by_another_request_is_not_repeated(): void
	{
		$GLOBALS['wccr_test']['context']   = 'admin';
		$GLOBALS['wccr_test']['lock_free'] = true;
		$GLOBALS['wccr_test']['on_lock']   = static function (): void {
			$GLOBALS['wccr_test']['options']['wccr_db_version'] = WCCR_Installer::DB_VERSION;
		};

		WCCR_Installer::maybe_upgrade();

		$this->assertSame(array('create', 'release'), $GLOBALS['wccr_test']['locks']);
	}

	public function test_fresh_install_needs_upgrade(): void
	{
		$this->assertTrue(WCCR_Installer::needs_upgrade('0'));
	}

	public function test_previous_version_needs_upgrade(): void
	{
		$this->assertTrue(WCCR_Installer::needs_upgrade('0.1.47'));
	}

	public function test_current_version_does_not_need_upgrade(): void
	{
		$this->assertFalse(WCCR_Installer::needs_upgrade(WCCR_Installer::DB_VERSION));
	}

	public function test_newer_version_does_not_need_upgrade(): void
	{
		$this->assertFalse(WCCR_Installer::needs_upgrade('9.9.9'));
	}

	// P30: the WooCommerce carts cleanup starts on in a new installation and stays off in an update.
	// These tests run the REAL WCCR_Settings_Repository and WCCR_Installer in a child process
	// (tests/fixtures/installer-real-settings.php): the unit suite loads a stub of the repository.

	/** @return array{stored:array<string,mixed>,has_key:bool,read:array{enabled:int,days:int}} */
	private function run_real(string $scenario): array
	{
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/fixtures/installer-real-settings.php') . ' ' . escapeshellarg($scenario) . ' 2>&1';
		$output  = (string) shell_exec($command);
		$data    = json_decode($output, true);

		$this->assertIsArray($data, 'The child process must print JSON, got: ' . $output);

		return $data;
	}

	public function test_a_new_installation_starts_with_the_wc_carts_cleanup_on(): void
	{
		$result = $this->run_real('new');

		$this->assertSame(1, $result['stored']['wc_cart_cleanup_enabled']);
		$this->assertSame(30, $result['stored']['wc_cart_cleanup_days']);
		$this->assertSame(array('enabled' => 1, 'days' => 30), $result['read']);
	}

	public function test_an_update_keeps_the_saved_settings_and_reads_the_cleanup_as_off(): void
	{
		$result = $this->run_real('update');

		// Settings saved by 0.2.7 or earlier have no key for the new cleanup: nothing is added.
		$this->assertSame(array('cleanup_days' => 120, 'abandon_after_minutes' => 30), $result['stored']);
		$this->assertFalse($result['has_key']);
		$this->assertSame(array('enabled' => 0, 'days' => 30), $result['read']);
	}

	public function test_activating_again_keeps_what_the_user_chose(): void
	{
		$result = $this->run_real('reactivate');

		$this->assertSame(array('wc_cart_cleanup_enabled' => 0, 'wc_cart_cleanup_days' => 45), $result['stored']);
		$this->assertSame(array('enabled' => 0, 'days' => 45), $result['read']);
	}

	public function test_install_stores_the_initial_settings(): void
	{
		$installer = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/class-installer.php');

		$this->assertStringContainsString("add_option('wccr_settings', WCCR_Settings_Repository::new_install_settings())", $installer);
		$this->assertStringContainsString('self::store_initial_settings();', $installer);
	}
}
