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
}
