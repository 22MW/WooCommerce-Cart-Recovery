<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which page gets which capture script: the classic one follows the printed form, never the configured
 * checkout page; the Checkout block gets no script unless the fallback filter asks for it.
 */
final class CheckoutCaptureScriptTest extends TestCase
{
	private const HANDLE = 'wccr-checkout-capture';

	protected function setUp(): void
	{
		wccr_test_reset();
	}

	private function classic(): WCCR_Classic_Checkout_Capture_Adapter
	{
		return (new ReflectionClass(WCCR_Classic_Checkout_Capture_Adapter::class))->newInstanceWithoutConstructor();
	}

	private function blocks(): WCCR_Blocks_Checkout_Capture_Adapter
	{
		return (new ReflectionClass(WCCR_Blocks_Checkout_Capture_Adapter::class))->newInstanceWithoutConstructor();
	}

	private function src(): string
	{
		return basename($GLOBALS['wccr_test']['scripts'][self::HANDLE]['src'] ?? '');
	}

	public function test_classic_script_is_hooked_to_the_checkout_form(): void
	{
		$adapter = $this->classic();
		$adapter->register_hooks();

		$callbacks = array_column($GLOBALS['wccr_test']['hooks'], 1, 0);
		$this->assertSame(WCCR_Safe_Hooks::wrap(array($adapter, 'enqueue_capture_script')), $callbacks['woocommerce_after_checkout_form']);
	}

	public function test_form_outside_the_configured_checkout_loads_the_script_in_the_footer(): void
	{
		// Elementor widget on its own page: not "the checkout", and the configured page uses blocks.
		$GLOBALS['wccr_test']['blocks_checkout'] = true;

		$this->classic()->enqueue_capture_script();

		$this->assertSame('classic-email-capture.js', $this->src());
		$this->assertTrue($GLOBALS['wccr_test']['scripts'][self::HANDLE]['in_footer']);
		$this->assertSame('WCCRCheckoutCapture', $GLOBALS['wccr_test']['localized'][self::HANDLE][0]);
		$this->assertSame('nonce-wccr_capture_checkout_contact', $GLOBALS['wccr_test']['localized'][self::HANDLE][1]['nonce']);
	}

	public function test_block_checkout_gets_no_script_by_default(): void
	{
		$GLOBALS['wccr_test']['is_checkout']     = true;
		$GLOBALS['wccr_test']['blocks_checkout'] = true;

		$this->blocks()->enqueue_capture_script();

		$this->assertSame(array(), $GLOBALS['wccr_test']['scripts']);
	}

	public function test_classic_configured_checkout_gets_nothing_before_the_form(): void
	{
		$GLOBALS['wccr_test']['is_checkout'] = true;
		add_filter('wccr_blocks_js_fallback', static fn(): bool => true);

		$this->blocks()->enqueue_capture_script();

		$this->assertSame(array(), $GLOBALS['wccr_test']['scripts']);
	}

	public function test_fallback_filter_loads_the_blocks_script_and_it_is_not_doubled(): void
	{
		$GLOBALS['wccr_test']['is_checkout']     = true;
		$GLOBALS['wccr_test']['blocks_checkout'] = true;
		add_filter('wccr_blocks_js_fallback', static fn(): bool => true);

		$this->blocks()->enqueue_capture_script();
		$this->classic()->enqueue_capture_script();

		$this->assertCount(1, $GLOBALS['wccr_test']['scripts']);
		$this->assertSame('blocks-checkout-capture.js', $this->src());
	}

	/** @return array<string, array{string}> */
	public static function after_checkout(): array
	{
		return array('order received' => array('order-received'), 'pay for order' => array('order-pay'));
	}

	#[DataProvider('after_checkout')]
	public function test_fallback_stays_out_of_order_pages(string $endpoint): void
	{
		$GLOBALS['wccr_test']['is_checkout']     = true;
		$GLOBALS['wccr_test']['blocks_checkout'] = true;
		$GLOBALS['wccr_test']['endpoint']        = $endpoint;
		add_filter('wccr_blocks_js_fallback', static fn(): bool => true);

		$this->blocks()->enqueue_capture_script();

		$this->assertSame(array(), $GLOBALS['wccr_test']['scripts']);
	}
}
