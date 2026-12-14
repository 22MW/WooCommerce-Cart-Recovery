<?php

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Activation of the native WooCommerce cleanup from the settings tab: only empty periods are
 * filled, only after a confirmed POST with permission and nonce.
 */
final class OrderCleanupNoticeTest extends TestCase
{
	private const PENDING   = 'woocommerce_trash_pending_orders';
	private const FAILED    = 'woocommerce_trash_failed_orders';
	private const CANCELLED = 'woocommerce_trash_cancelled_orders';

	protected function setUp(): void
	{
		wccr_test_reset();
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST                     = array(
			'wccr_order_cleanup_nonce'     => 'nonce-wccr_activate_order_cleanup',
			'wccr_order_cleanup_confirmed' => '1',
		);
	}

	protected function tearDown(): void
	{
		$_POST = array();
		unset($_SERVER['REQUEST_METHOD']);
	}

	/** @return array<string, mixed> Stored cleanup options only. */
	private function periods(): array
	{
		return array_intersect_key($GLOBALS['wccr_test']['options'], array_flip(array(self::PENDING, self::FAILED, self::CANCELLED)));
	}

	private function html(): string
	{
		ob_start();
		WCCR_Order_Cleanup_Notice::render();
		return (string) ob_get_clean();
	}

	public function test_fills_the_three_empty_periods_in_woocommerce_format(): void
	{
		$GLOBALS['wccr_test']['options'][self::FAILED] = array('number' => '', 'unit' => 'months');

		WCCR_Order_Cleanup_Notice::maybe_activate();

		$expected = array('number' => 30, 'unit' => 'days');
		foreach (array(self::PENDING, self::FAILED, self::CANCELLED) as $option) {
			$this->assertSame($expected, $this->periods()[$option]);
		}
	}

	public function test_periods_already_set_are_not_changed(): void
	{
		$GLOBALS['wccr_test']['options'][self::PENDING]   = array('number' => 7, 'unit' => 'days');
		$GLOBALS['wccr_test']['options'][self::CANCELLED] = array('number' => 2, 'unit' => 'years');

		WCCR_Order_Cleanup_Notice::maybe_activate();

		$this->assertSame(array('number' => 7, 'unit' => 'days'), $this->periods()[self::PENDING]);
		$this->assertSame(array('number' => 2, 'unit' => 'years'), $this->periods()[self::CANCELLED]);
		$this->assertSame(array('number' => 30, 'unit' => 'days'), $this->periods()[self::FAILED]);
	}

	public function test_does_nothing_without_permission(): void
	{
		$GLOBALS['wccr_test']['can'] = false;

		WCCR_Order_Cleanup_Notice::maybe_activate();

		$this->assertSame(array(), $this->periods());
		$this->assertSame('', $this->html());
	}

	public function test_does_nothing_without_a_valid_nonce(): void
	{
		$_POST['wccr_order_cleanup_nonce'] = 'wrong';
		WCCR_Order_Cleanup_Notice::maybe_activate();

		unset($_POST['wccr_order_cleanup_nonce']);
		WCCR_Order_Cleanup_Notice::maybe_activate();

		$this->assertSame(array(), $this->periods());
	}

	public function test_does_nothing_on_get_or_without_confirmation(): void
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		WCCR_Order_Cleanup_Notice::maybe_activate();

		$_SERVER['REQUEST_METHOD']              = 'POST';
		$_POST['wccr_order_cleanup_confirmed'] = '0';
		WCCR_Order_Cleanup_Notice::maybe_activate();

		$this->assertSame(array(), $this->periods());
	}

	public function test_notice_shows_while_any_period_is_empty(): void
	{
		$GLOBALS['wccr_test']['options'][self::PENDING] = array('number' => 30, 'unit' => 'days');
		$GLOBALS['wccr_test']['options'][self::FAILED]  = array('number' => 30, 'unit' => 'days');

		$html = $this->html();

		$this->assertStringContainsString('<div class="vf-note vf-note--warning">', $html);
		$this->assertStringContainsString('page=wc-settings&amp;tab=account', $html);
		// "Activate 30 days": a normal POST built by the kit only after its confirmation, with the confirmation field.
		$this->assertMatchesRegularExpression('/<button type="button" class="vf-button" data-vf-confirm="Activate 30 days\?[^"]*" data-vf-confirm-title="Activate 30 days" data-vf-confirm-ok="Activate 30 days" data-vf-post="[^"]*page=wccr-cart-recovery&amp;tab=settings"/', $html);
		$this->assertStringContainsString('&quot;wccr_order_cleanup_nonce&quot;:&quot;nonce-wccr_activate_order_cleanup&quot;', $html);
		$this->assertStringContainsString('&quot;wccr_order_cleanup_confirmed&quot;:&quot;1&quot;', $html);
		$this->assertSame(array(self::PENDING, self::FAILED), array_keys($this->periods()), 'Rendering must not write.');
	}

	public function test_notice_is_hidden_when_the_three_periods_are_set(): void
	{
		foreach (array(self::PENDING, self::FAILED, self::CANCELLED) as $option) {
			$GLOBALS['wccr_test']['options'][$option] = array('number' => 1, 'unit' => 'months');
		}

		$this->assertSame('', $this->html());
	}

	public function test_the_summary_line_is_gone(): void
	{
		// The editable fields (WCCR_Order_Cleanup_Settings) replace it.
		$this->assertFalse(method_exists(WCCR_Order_Cleanup_Notice::class, 'render_summary'));
	}

	#[RunInSeparateProcess]
	public function test_with_the_trash_disabled_there_is_no_button_and_nothing_is_written(): void
	{
		define('EMPTY_TRASH_DAYS', 0);

		WCCR_Order_Cleanup_Notice::maybe_activate();
		$html = $this->html();

		$this->assertSame(array(), $this->periods());
		$this->assertStringContainsString('EMPTY_TRASH_DAYS', $html);
		$this->assertStringNotContainsString('<button', $html);
	}
}
