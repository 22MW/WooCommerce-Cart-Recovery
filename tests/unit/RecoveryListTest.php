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

	public function test_pagination_is_the_kit_pager_with_links_to_every_page(): void
	{
		$middle = $this->pagination(2, 3, 50);
		$this->assertStringContainsString('<div class="vf-pager"><span>Page 2 of 3 (50 items)</span>', $middle);
		$this->assertStringContainsString('<span class="vf-pager__page is-current" aria-current="page">2</span>', $middle);
		$this->assertMatchesRegularExpression('/<a class="vf-pager__page" href="[^"]*paged=1[^"]*">1<\/a>/', $middle);
		$this->assertMatchesRegularExpression('/<a class="vf-pager__page" href="[^"]*paged=3[^"]*">3<\/a>/', $middle);
		$this->assertStringNotContainsString('%d', $middle);
	}

	public function test_status_badges_keep_their_meaning_with_kit_tones(): void
	{
		$this->assertSame('soft', $this->call('get_status_variant', array('active')));
		$this->assertSame('warning', $this->call('get_status_variant', array('abandoned')));
		$this->assertSame('primary', $this->call('get_status_variant', array('clicked')));
		$this->assertSame('success', $this->call('get_status_variant', array('recovered')));
		$this->assertSame('soft', $this->call('get_status_variant', array('closed')));
	}

	public function test_the_email_is_not_repeated_under_a_title_that_already_is_the_email(): void
	{
		$this->assertSame('', $this->call('get_card_subtitle', array(array('customer_name' => '', 'email' => 'a@b.test'))));
		$this->assertSame('a@b.test', $this->call('get_card_subtitle', array(array('customer_name' => 'Ana', 'email' => 'a@b.test'))));
	}

	public function test_the_bulk_form_only_deletes_with_the_delete_action(): void
	{
		// No repositories: reaching them would fail, so a pass means nothing was touched.
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST = array('wccr_bulk_nonce' => 'nonce-wccr_bulk_delete', 'wccr_cart_ids' => array('7'));
		$this->call('maybe_handle_bulk_delete');
		$_POST['wccr_bulk_action'] = '';
		$this->call('maybe_handle_bulk_delete');
		$_POST['wccr_bulk_action'] = 'other';
		$this->call('maybe_handle_bulk_delete');
		$this->assertSame(array(), $GLOBALS['wccr_test']['settings_errors']);
		$_POST = array();
	}

	public function test_the_screen_uses_kit_pieces_only(): void
	{
		$source = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/admin/class-abandoned-carts-page.php');
		foreach (array('class="wccr-', 'class="button', 'wccr-switch', 'form="wccr-bulk-form"', 'style=') as $old) {
			$this->assertStringNotContainsString($old, $source, $old);
		}
		foreach (array('stats_start', 'cards_item', 'table_start', 'bulk_actions', 'toolbar_start', 'post_button', 'data-vf-copy', 'pager') as $piece) {
			$this->assertStringContainsString($piece, $source, $piece);
		}
	}
}
