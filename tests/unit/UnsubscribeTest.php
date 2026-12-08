<?php

use PHPUnit\Framework\TestCase;

/**
 * Unsubscribe link: a click (GET) only asks for confirmation; the button (POST) or the
 * standard one-click POST unsubscribes. The page uses the case language.
 */
final class UnsubscribeTest extends TestCase
{
	private const CART = array('id' => 9, 'email_hash' => 'abc123', 'locale' => 'ca');

	protected function setUp(): void
	{
		wccr_test_reset();
		$_GET    = array();
		$_POST   = array();
		$_SERVER['REQUEST_METHOD'] = 'GET';
	}

	protected function tearDown(): void
	{
		$_GET  = array();
		$_POST = array();
		unset($_SERVER['REQUEST_METHOD']);
	}

	private function open_link(string $method, array $post = array(), ?string $token = null): WCCR_Test_Wp_Die
	{
		parse_str((string) parse_url(WCCR_Unsubscribe::build_url(self::CART), PHP_URL_QUERY), $query);
		if (null !== $token) {
			$query['wccr_u'] = $token;
		}

		$_GET                      = $query;
		$_POST                     = $post;
		$_SERVER['REQUEST_METHOD'] = $method;

		$handler = new WCCR_Unsubscribe(new WCCR_Cart_Repository(array(9 => self::CART)));
		try {
			$handler->maybe_handle_request();
		} catch (WCCR_Test_Wp_Die $page) {
			return $page;
		}

		$this->fail('The unsubscribe handler should always end with a page.');
	}

	private function is_unsubscribed(): bool
	{
		return in_array('abc123', (array) get_option('wccr_unsubscribed_hashes', array()), true);
	}

	public function test_click_only_asks_for_confirmation(): void
	{
		$page = $this->open_link('GET');

		$this->assertStringContainsString('<form method="post"', $page->html);
		$this->assertStringContainsString('name="wccr_confirm"', $page->html);
		$this->assertSame(200, $page->args['response']);
		$this->assertTrue($GLOBALS['wccr_test']['nocache']);
		$this->assertFalse($this->is_unsubscribed());
		$this->assertSame(array(), $GLOBALS['wccr_test']['closed']);
	}

	public function test_confirmation_button_unsubscribes(): void
	{
		$page = $this->open_link('POST', array('wccr_confirm' => '1'));

		$this->assertStringStartsWith('Done.', $page->html);
		$this->assertTrue($this->is_unsubscribed());
		$this->assertSame(array(array('abc123', 'unsubscribed')), $GLOBALS['wccr_test']['closed']);
	}

	public function test_standard_one_click_post_unsubscribes(): void
	{
		$this->open_link('POST', array('List-Unsubscribe' => 'One-Click'));

		$this->assertTrue($this->is_unsubscribed());
	}

	public function test_post_without_confirmation_only_asks(): void
	{
		$page = $this->open_link('POST', array('something' => 'else'));

		$this->assertStringContainsString('name="wccr_confirm"', $page->html);
		$this->assertFalse($this->is_unsubscribed());
	}

	public function test_invalid_token_is_rejected_even_when_confirmed(): void
	{
		$page = $this->open_link('POST', array('wccr_confirm' => '1'), 'not-the-token');

		$this->assertSame(400, $page->args['response']);
		$this->assertFalse($this->is_unsubscribed());
	}

	public function test_failure_while_closing_cases_shows_an_error_status(): void
	{
		$GLOBALS['wccr_test']['close_fails'] = true;

		$page = $this->open_link('POST', array('List-Unsubscribe' => 'One-Click'));

		$this->assertSame(500, $page->args['response']);
		$this->assertStringStartsWith('We could not complete', $page->html);
		$this->assertStringContainsString('cannot close', $GLOBALS['wccr_test']['log'][0][0]);
	}

	public function test_failure_while_storing_the_request_shows_an_error_status(): void
	{
		$GLOBALS['wccr_test']['failing_options'] = array('wccr_unsubscribed_hashes');

		$page = $this->open_link('POST', array('wccr_confirm' => '1'));

		$this->assertSame(500, $page->args['response']);
		$this->assertFalse($this->is_unsubscribed());
		$this->assertSame(array(), $GLOBALS['wccr_test']['closed']);
		$this->assertCount(1, $GLOBALS['wccr_test']['log']);
	}

	public function test_page_uses_the_case_language(): void
	{
		$this->open_link('GET');

		$this->assertSame('ca', $GLOBALS['wccr_test']['locale']);
	}
}
