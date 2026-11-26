<?php

use PHPUnit\Framework\TestCase;

/**
 * The installer must only run when the stored DB version is older than the code.
 */
final class InstallerTest extends TestCase
{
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
