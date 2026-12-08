<?php

use PHPUnit\Framework\TestCase;

/**
 * Unused recovery coupons go to the trash; a coupon used in an order is never touched.
 */
final class CouponRevokeTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
		$GLOBALS['wccr_test']['coupons'] = array(
			1 => array('code' => 'unused', 'usage' => 0, 'status' => 'publish'),
			2 => array('code' => 'used', 'usage' => 1, 'status' => 'publish'),
		);
	}

	public function test_unused_coupons_are_trashed_and_used_ones_kept(): void
	{
		(new WCCR_Coupon_Service())->revoke_coupons(array('unused', 'used', 'unknown'));

		$this->assertSame('trash', $GLOBALS['wccr_test']['coupons'][1]['status']);
		$this->assertSame('publish', $GLOBALS['wccr_test']['coupons'][2]['status']);
		$this->assertSame(1, $GLOBALS['wccr_test']['coupon_cache']);
	}
}
