<?php

use PHPUnit\Framework\TestCase;

/**
 * Four order hooks mark a case as recovered: it only happens the first time for each order.
 */
final class RecoveredOnceTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
	}

	private function detector(array $rows): WCCR_Pending_Order_Detector
	{
		return new WCCR_Pending_Order_Detector(
			new WCCR_Cart_Repository($rows),
			new WCCR_Locale_Resolver_Manager(),
			new WCCR_Settings_Repository(),
			new WCCR_Exclusion_Service()
		);
	}

	private function add_order(int $id): void
	{
		$GLOBALS['wccr_test']['orders'][$id] = new WC_Order($id, 'processing');
	}

	/** @return int[] Order IDs of every wccr_cart_recovered fired. */
	private function recovered_events(): array
	{
		$events = array_filter($GLOBALS['wccr_test']['actions'], static fn(array $action): bool => 'wccr_cart_recovered' === $action[0]);
		return array_values(array_map(static fn(array $action): int => $action[1][1], $events));
	}

	public function test_repeated_hooks_recover_the_case_once(): void
	{
		$this->add_order(10);
		$detector = $this->detector(array(1 => array('id' => 1, 'status' => 'abandoned', 'linked_order_id' => 10)));

		$detector->mark_order_recovered(10); // processing
		$detector->mark_order_recovered(10); // payment_complete
		$detector->mark_order_recovered(10); // completed

		$this->assertSame(array(10), $this->recovered_events());
		$this->assertSame(array(array('mark_recovered_order', 1, 10)), $GLOBALS['wccr_test']['cart_calls']);
	}

	public function test_a_case_recovered_by_another_order_is_updated(): void
	{
		$this->add_order(11);
		$detector = $this->detector(
			array(1 => array('id' => 1, 'status' => 'recovered', 'recovered_order_id' => 10, 'linked_order_id' => 11))
		);

		$detector->mark_order_recovered(11);

		$this->assertSame(array(11), $this->recovered_events());
	}
}
