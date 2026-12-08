<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/includes/admin/class-abandoned-carts-page.php';

/**
 * Admin list: waiting ("active") carts are listed, last when sorted by status, never counted in
 * the statistics, the list is paged and the page navigation renders only when needed.
 */
final class RecoveryListTest extends TestCase
{
	private static string $repository = '';

	public static function setUpBeforeClass(): void
	{
		// The tests use a stub repository, so the real SQL is checked from its source.
		self::$repository = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/repositories/class-cart-repository.php');
	}

	protected function setUp(): void
	{
		wccr_test_reset();
		$_GET = array();
	}

	private function page(): WCCR_Abandoned_Carts_Page
	{
		return (new ReflectionClass(WCCR_Abandoned_Carts_Page::class))->newInstanceWithoutConstructor();
	}

	private function call(string $method, array $args = array())
	{
		$ref = new ReflectionMethod(WCCR_Abandoned_Carts_Page::class, $method);
		$ref->setAccessible(true);
		return $ref->invokeArgs($this->page(), $args);
	}

	public function test_the_list_includes_waiting_carts(): void
	{
		$this->assertMatchesRegularExpression("/LIST_STATUSES\s*=\s*array\('abandoned', 'clicked', 'recovered', 'closed', 'active'\)/", self::$repository);
		$this->assertStringNotContainsString("status IN ('abandoned','clicked','recovered','closed')", self::$repository);
	}

	public function test_sort_by_status_puts_waiting_last(): void
	{
		$this->assertStringContainsString("FIELD(status, 'abandoned', 'clicked', 'recovered', 'closed', 'active') ASC", self::$repository);
	}

	public function test_the_list_is_paged_with_limit_and_offset(): void
	{
		$this->assertStringContainsString('LIMIT %d OFFSET %d', self::$repository);
		$this->assertStringContainsString('function count_recovery_items', self::$repository);
		$this->assertStringNotContainsString('$limit = 100', self::$repository);
	}

	public function test_waiting_carts_do_not_add_to_the_statistics(): void
	{
		$stats = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/domain/class-stats-service.php');
		$this->assertStringNotContainsString("'active'", $stats);
		$this->assertStringNotContainsString('count_recovery_items', $stats);
	}

	public function test_active_status_is_labelled_waiting(): void
	{
		$this->assertSame('Waiting', $this->call('get_status_label', array('active')));
		$this->assertSame('Abandoned', $this->call('get_status_label', array('abandoned')));
	}

	public function test_page_number_is_at_least_one(): void
	{
		$this->assertSame(1, $this->call('get_current_page'));
		$_GET['paged'] = '0';
		$this->assertSame(1, $this->call('get_current_page'));
		$_GET['paged'] = '-3';
		$this->assertSame(3, $this->call('get_current_page'));
		$_GET['paged'] = '4';
		$this->assertSame(4, $this->call('get_current_page'));
	}

	private function pagination(int $paged, int $pages, int $total): string
	{
		ob_start();
		$this->call('render_pagination', array($paged, $pages, $total));
		return (string) ob_get_clean();
	}

	public function test_pagination_is_hidden_with_one_page(): void
	{
		$this->assertSame('', $this->pagination(1, 1, 12));
	}

	public function test_pagination_links_follow_the_current_page(): void
	{
		$middle = $this->pagination(2, 3, 50);
		$this->assertStringContainsString('wccr-pagination', $middle);
		$this->assertStringContainsString('paged=1', $middle);
		$this->assertStringContainsString('paged=3', $middle);

		$first = $this->pagination(1, 3, 50);
		$this->assertStringNotContainsString('Previous', $first);
		$this->assertStringContainsString('Next', $first);

		$last = $this->pagination(3, 3, 50);
		$this->assertStringContainsString('Previous', $last);
		$this->assertStringNotContainsString('Next', $last);
	}

	public function test_the_page_info_is_a_paragraph_so_it_gets_the_framework_text_size(): void
	{
		// The framework sets the normal text size (18px) on `.wccr-admin p`, not on a bare span.
		$info = $this->pagination(1, 2, 23);
		$this->assertStringContainsString('<p class="wccr-pagination__info">', $info);
		$this->assertStringContainsString('Page 1 of 2 (23 items)', $info);
		$this->assertStringNotContainsString('<span class="wccr-pagination__info"', $info);

		$css = (string) file_get_contents(dirname(__DIR__, 2) . '/assets/css/admin.css');
		$this->assertMatchesRegularExpression('/\.wccr-admin p,[^{]*\{[^}]*font-size:\s*18px/s', $css);
		preg_match('/\.wccr-pagination__info \{([^}]*)\}/', $css, $rule);
		$this->assertStringNotContainsString('font-size', $rule[1], 'No size of its own: it inherits the framework one.');
		$this->assertStringContainsString('margin: 0 auto 0 0', $rule[1]);
	}

	public function test_framework_has_the_new_components(): void
	{
		$css = (string) file_get_contents(dirname(__DIR__, 2) . '/assets/css/admin.css');
		$this->assertStringContainsString('.wccr-status-badge--active', $css);
		$this->assertStringContainsString('.wccr-pagination {', $css);
	}
}
