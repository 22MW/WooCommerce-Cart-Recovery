<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/includes/admin/class-settings-page.php';

/**
 * The excluded products search returns only the products whose name matches what was typed.
 */
final class ExcludedProductsSearchTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
		$GLOBALS['wccr_test']['products'] = array(
			new WC_Product(3, 'Red shirt'),
			new WC_Product(1, 'Blue mug', 'Goes well with any shirt'),
			new WC_Product(2, 'Green shirt'),
		);
	}

	protected function tearDown(): void
	{
		$_REQUEST = array();
	}

	private static function search(string $term, string $nonce = 'nonce-wccr_exclusion_search'): WCCR_Test_Json_Exit
	{
		$_REQUEST = array('term' => $term, '_ajax_nonce' => $nonce);
		$page     = (new ReflectionClass(WCCR_Settings_Page::class))->newInstanceWithoutConstructor();

		try {
			$page->ajax_search_excluded_products();
		} catch (WCCR_Test_Json_Exit $exit) {
			return $exit;
		}
		self::fail('The handler always answers with JSON.');
	}

	public function test_only_products_with_a_matching_name_come_back(): void
	{
		$this->assertSame(
			array(
				array('id' => 2, 'label' => 'Green shirt (#2)'),
				array('id' => 3, 'label' => 'Red shirt (#3)'),
			),
			self::search('shirt')->payload['data']
		);
		$this->assertSame(array(), self::search('nothing like this')->payload['data']);
	}

	public function test_an_empty_term_lists_the_products(): void
	{
		$this->assertCount(3, self::search('')->payload['data']);
	}

	public function test_limit_statuses_and_order_are_kept(): void
	{
		self::search('shirt');
		$query = $GLOBALS['wccr_test']['product_queries'][0];

		$this->assertSame(20, $query['limit']);
		$this->assertSame(array('publish', 'private'), $query['status']);
		$this->assertSame(array('title', 'ASC'), array($query['orderby'], $query['order']));
	}

	public function test_a_wrong_nonce_or_no_permission_gets_nothing(): void
	{
		$this->assertSame(403, self::search('shirt', 'bad')->status);

		$GLOBALS['wccr_test']['can'] = false;
		$this->assertSame(403, self::search('shirt')->status);
		$this->assertSame(array(), $GLOBALS['wccr_test']['product_queries']);
	}
}
