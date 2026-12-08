<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Empty, invalid or too small settings never end up as 0 (the cleanup goes back to 90 days), and the
 * cleanup does nothing below one day.
 */
final class SettingsLimitsTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
	}

	public static function bad_values(): array
	{
		return array(
			'empty'    => array(''),
			'zero'     => array(0),
			'zero str' => array('0'),
			'negative' => array('-30'),
			'text'     => array('abc'),
			'null'     => array(null),
			'array'    => array(array('5')),
		);
	}

	#[DataProvider('bad_values')]
	public function test_bad_values_become_the_minimum(mixed $value): void
	{
		$result = WCCR_Settings_Limits::apply(
			array(
				'abandon_after_minutes' => $value,
				'cleanup_days'          => $value,
				'coupon_expiry_days'    => $value,
				'steps'                 => array(1 => array('delay_minutes' => $value)),
			)
		);

		$this->assertSame(1, $result['abandon_after_minutes']);
		$this->assertSame(90, $result['cleanup_days']);
		$this->assertSame(1, $result['coupon_expiry_days']);
		$this->assertSame(1, $result['steps'][1]['delay_minutes']);
	}

	public function test_a_short_cleanup_period_goes_up_to_seven_days(): void
	{
		foreach (array('1' => 7, '6' => 7, '7' => 7, '8' => 8) as $value => $expected) {
			$this->assertSame($expected, WCCR_Settings_Limits::apply(array('cleanup_days' => (string) $value))['cleanup_days']);
		}
	}

	#[DataProvider('bad_values')]
	public function test_wc_cart_cleanup_days_bad_values_become_thirty(mixed $value): void
	{
		$this->assertSame(30, WCCR_Settings_Limits::apply(array('wc_cart_cleanup_days' => $value))['wc_cart_cleanup_days']);
	}

	public function test_wc_cart_cleanup_days_has_a_minimum_of_seven(): void
	{
		foreach (array('1' => 7, '6' => 7, '7' => 7, '8' => 8, '30' => 30, '365' => 365) as $value => $expected) {
			$this->assertSame($expected, WCCR_Settings_Limits::apply(array('wc_cart_cleanup_days' => (string) $value))['wc_cart_cleanup_days'], (string) $value);
		}
		$this->assertSame(7, WCCR_Settings_Limits::MIN_WC_CART_DAYS);
		$this->assertSame(30, WCCR_Settings_Limits::DEFAULT_WC_CART_DAYS);
	}

	public function test_wc_cart_cleanup_switch_is_always_zero_or_one(): void
	{
		foreach (array(1 => 1, '1' => 1, true => 1, 'on' => 1, 0 => 0, '0' => 0, '' => 0, null => 0, false => 0) as $raw => $expected) {
			$this->assertSame($expected, WCCR_Settings_Limits::apply(array('wc_cart_cleanup_enabled' => $raw))['wc_cart_cleanup_enabled']);
		}
		$this->assertSame(0, WCCR_Settings_Limits::apply(array('wc_cart_cleanup_enabled' => array()))['wc_cart_cleanup_enabled']);
	}

	public function test_valid_values_are_kept(): void
	{
		$result = WCCR_Settings_Limits::apply(
			array(
				'abandon_after_minutes' => '1',
				'cleanup_days'          => '120',
				'coupon_expiry_days'    => 3,
				'from_name'             => 'Shop',
				'steps'                 => array(
					2 => array('delay_minutes' => '1440', 'discount_type' => 'fixed_cart', 'discount_amount' => '150.5', 'subject' => 'Hi'),
				),
			)
		);

		$this->assertSame(1, $result['abandon_after_minutes']);
		$this->assertSame(120, $result['cleanup_days']);
		$this->assertSame(3, $result['coupon_expiry_days']);
		$this->assertSame('Shop', $result['from_name']);
		$this->assertSame(array('delay_minutes' => 1440, 'discount_type' => 'fixed_cart', 'discount_amount' => 150.5, 'subject' => 'Hi'), $result['steps'][2]);
	}

	public function test_discount_type_and_amount_stay_within_limits(): void
	{
		$result = WCCR_Settings_Limits::apply(
			array(
				'steps' => array(
					1 => array('discount_type' => 'percent', 'discount_amount' => '250'),
					2 => array('discount_type' => 'free_everything', 'discount_amount' => '-5'),
					3 => array('discount_type' => 'fixed_cart', 'discount_amount' => ''),
				),
			)
		);

		$this->assertSame(100.0, $result['steps'][1]['discount_amount']);
		$this->assertSame('none', $result['steps'][2]['discount_type']);
		$this->assertSame(0.0, $result['steps'][2]['discount_amount']);
		$this->assertSame(0.0, $result['steps'][3]['discount_amount']);
	}

	public function test_missing_keys_are_not_added(): void
	{
		$this->assertSame(array(), WCCR_Settings_Limits::apply(array()));
	}

	public static function days_below_one(): array
	{
		return array(
			'zero'     => array(0),
			'negative' => array(-1),
			'empty'    => array(''),
		);
	}

	#[DataProvider('days_below_one')]
	public function test_cleanup_does_nothing_below_one_day(mixed $days): void
	{
		add_filter('wccr_cleanup_days', static fn() => $days);

		$service = new WCCR_Cleanup_Service(
			new WCCR_Cart_Repository(array(1 => array('id' => 1, 'linked_order_id' => null))),
			new WCCR_Email_Log_Repository(),
			new WCCR_Stats_Repository(),
			new WCCR_Settings_Repository(),
			new WCCR_Audit_Logger()
		);
		$service->run();

		$this->assertSame(array(), $GLOBALS['wccr_test']['cart_calls']);
		$this->assertSame(array(), $GLOBALS['wccr_test']['actions']);
	}
}
