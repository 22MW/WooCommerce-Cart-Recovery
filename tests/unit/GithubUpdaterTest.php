<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The updater asks GitHub only for its own installed plugin, remembers failures and only offers
 * the built ZIP of a release.
 */
final class GithubUpdaterTest extends TestCase
{
	private const PLUGIN = 'woocommerce-cart-recovery/woocommerce-cart-recovery.php';

	protected function setUp(): void
	{
		wccr_test_reset();
	}

	private function transient(array $checked): object
	{
		return (object) array('checked' => $checked, 'response' => array());
	}

	private function release(array $assets): array
	{
		return array(200, json_encode(array('tag_name' => 'v9.0.0', 'assets' => $assets)));
	}

	public function test_github_is_not_asked_when_the_plugin_is_not_installed_under_its_folder(): void
	{
		(new WCCR_Github_Updater())->filter_plugin_updates($this->transient(array('other/other.php' => '1.0')));

		$this->assertSame(array(), $GLOBALS['wccr_test']['http_calls']);
	}

	public static function failures(): array
	{
		return array(
			'network error' => array(null),
			'rate limit'    => array(array(403, '{"message":"limit"}')),
			'broken body'   => array(array(200, 'not json')),
		);
	}

	#[DataProvider('failures')]
	public function test_a_failure_is_remembered_and_not_retried(?array $response): void
	{
		$GLOBALS['wccr_test']['http'] = $response;
		$updater = new WCCR_Github_Updater();

		$first  = $updater->filter_plugin_updates($this->transient(array(self::PLUGIN => '0.2.6')));
		$second = $updater->filter_plugin_updates($this->transient(array(self::PLUGIN => '0.2.6')));

		$this->assertSame(array(), $first->response);
		$this->assertSame(array(), $second->response);
		$this->assertCount(1, $GLOBALS['wccr_test']['http_calls']);
		$this->assertSame(5, $GLOBALS['wccr_test']['http_calls'][0][1]['timeout']);
	}

	public function test_a_newer_release_with_the_built_zip_is_offered(): void
	{
		$GLOBALS['wccr_test']['http'] = $this->release(array(array('name' => 'woocommerce-cart-recovery.zip', 'browser_download_url' => 'https://example.test/plugin.zip')));

		$result = (new WCCR_Github_Updater())->filter_plugin_updates($this->transient(array(self::PLUGIN => '0.2.6')));

		$this->assertSame('https://example.test/plugin.zip', $result->response[self::PLUGIN]->package);
		$this->assertSame('9.0.0', $result->response[self::PLUGIN]->new_version);
	}

	public function test_a_release_without_the_built_zip_offers_nothing(): void
	{
		$GLOBALS['wccr_test']['http'] = $this->release(array());

		$result = (new WCCR_Github_Updater())->filter_plugin_updates($this->transient(array(self::PLUGIN => '0.2.6')));

		$this->assertSame(array(), $result->response);
	}
}
