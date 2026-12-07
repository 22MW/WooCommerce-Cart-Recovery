<?php

use PHPUnit\Framework\TestCase;

/**
 * An order resolves a case when it was created after the case started, or up to
 * ORDER_MATCH_WINDOW seconds before (email first given in the checkout request itself).
 */
final class PurchaseCheckerWindowTest extends TestCase
{
	public function test_order_after_case_counts(): void
	{
		$this->assertTrue(WCCR_Purchase_Checker::order_counts_for_case(1000, 1500));
	}

	public function test_order_one_second_before_case_counts(): void
	{
		// QA 2026-11-27: case created at 10:08:49 for an order created at 10:08:48.
		$this->assertTrue(WCCR_Purchase_Checker::order_counts_for_case(1001, 1000));
	}

	public function test_order_at_the_edge_of_the_window_counts(): void
	{
		$this->assertTrue(WCCR_Purchase_Checker::order_counts_for_case(1000 + WCCR_Purchase_Checker::ORDER_MATCH_WINDOW, 1000));
	}

	public function test_older_order_does_not_count(): void
	{
		$this->assertFalse(WCCR_Purchase_Checker::order_counts_for_case(1001 + WCCR_Purchase_Checker::ORDER_MATCH_WINDOW, 1000));
	}
}
