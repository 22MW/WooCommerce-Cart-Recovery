<?php

use PHPUnit\Framework\TestCase;

/**
 * A failing shop callback is logged and never breaks the request; a working one behaves as before.
 */
final class SafeHooksTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
	}

	public function test_arguments_and_return_value_pass_through(): void
	{
		$wrapped = WCCR_Safe_Hooks::wrap(static fn($value, $input) => $value . '|' . $input);

		$this->assertSame('a|billing_email', $wrapped('a', 'billing_email'));
		$this->assertSame(array(), $GLOBALS['wccr_test']['log']);
	}

	public function test_a_failing_filter_returns_the_original_value_and_logs(): void
	{
		$GLOBALS['wccr_test']['current_filter'] = 'woocommerce_checkout_get_value';
		$wrapped = WCCR_Safe_Hooks::wrap(static function ($value) {
			throw new RuntimeException('boom');
		});

		$this->assertNull($wrapped(null, 'billing_email'));
		$this->assertSame('typed', $wrapped('typed', 'billing_email'));
		$this->assertStringContainsString('RuntimeException on hook "woocommerce_checkout_get_value": boom', $GLOBALS['wccr_test']['log'][0][0]);
		$this->assertSame(array('source' => 'wccr'), $GLOBALS['wccr_test']['log'][0][1]);
	}

	public function test_php_errors_are_caught_too(): void
	{
		$wrapped = WCCR_Safe_Hooks::wrap(static function (int $order_id): void {});

		$wrapped('not a number');

		$this->assertStringContainsString('TypeError', $GLOBALS['wccr_test']['log'][0][0]);
	}

	public function test_a_broken_logger_does_not_break_the_request(): void
	{
		$GLOBALS['wccr_test']['logger_fails'] = true;
		$target   = tempnam(sys_get_temp_dir(), 'wccr');
		$previous = ini_set('error_log', $target);
		$wrapped  = WCCR_Safe_Hooks::wrap(static function (): void {
			throw new RuntimeException('boom');
		});

		$this->assertNull($wrapped());

		ini_set('error_log', (string) $previous);
		$this->assertStringContainsString('boom', (string) file_get_contents($target));
		unlink($target);
	}

	public function test_same_callback_gets_the_same_closure_so_it_can_be_removed(): void
	{
		$first  = new WCCR_Purchase_Checker(new WCCR_Cart_Repository());
		$second = new WCCR_Purchase_Checker(new WCCR_Cart_Repository());

		$wrapped = WCCR_Safe_Hooks::wrap(array($first, 'on_order_paid'));

		$this->assertSame($wrapped, WCCR_Safe_Hooks::wrap(array($first, 'on_order_paid')));
		$this->assertNotSame($wrapped, WCCR_Safe_Hooks::wrap(array($second, 'on_order_paid')));
	}

	public function test_order_hooks_keep_priority_and_arguments(): void
	{
		$checker = new WCCR_Purchase_Checker(new WCCR_Cart_Repository());
		$checker->register_hooks();

		$this->assertCount(4, $GLOBALS['wccr_test']['hooks']);
		foreach ($GLOBALS['wccr_test']['hooks'] as [$hook, $callback, $priority, $accepted_args]) {
			$this->assertSame(WCCR_Safe_Hooks::wrap(array($checker, 'on_order_paid')), $callback, $hook);
			$this->assertSame(25, $priority);
			$this->assertSame(1, $accepted_args);
		}
	}
}
