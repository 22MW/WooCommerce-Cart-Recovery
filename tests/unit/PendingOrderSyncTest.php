<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Reviewed orders stay pending/failed, so they must not keep filling the sync quota.
 * Every case runs on both order storages (HPOS and legacy posts).
 */
final class PendingOrderSyncTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
		$GLOBALS['wccr_test']['linked'] = array();
	}

	public static function storages(): array
	{
		return array(
			'HPOS'          => array(true),
			'posts storage' => array(false),
		);
	}

	private function add_order(int $id, array $meta = array()): WC_Order
	{
		$order       = new WC_Order($id);
		$order->meta = $meta;
		$GLOBALS['wccr_test']['orders'][$id] = $order;
		return $order;
	}

	private function detector(): WCCR_Pending_Order_Detector
	{
		return new WCCR_Pending_Order_Detector(
			new WCCR_Cart_Repository(),
			new WCCR_Locale_Resolver_Manager(),
			new WCCR_Settings_Repository(),
			new WCCR_Exclusion_Service()
		);
	}

	/** @return int[] */
	private function imported_ids(): array
	{
		$calls = array_filter($GLOBALS['wccr_test']['cart_calls'], static fn(array $call): bool => 'upsert_unpaid_order' === $call[0]);
		return array_values(array_column($calls, 1));
	}

	#[DataProvider('storages')]
	public function test_periodic_sync_reaches_new_orders_behind_more_than_fifty_old_ones(bool $hpos): void
	{
		$GLOBALS['wccr_test']['hpos'] = $hpos;
		// 60 old orders that are skipped for good (already linked to a recovery row), then 3 new ones.
		for ($id = 1; $id <= 60; $id++) {
			$this->add_order($id);
		}
		$GLOBALS['wccr_test']['linked'] = range(1, 60);
		$this->add_order(61);
		$this->add_order(62);
		$this->add_order(63);

		$this->detector()->sync_stale_pending_orders();
		$this->assertSame(array(), $this->imported_ids());

		$this->detector()->sync_stale_pending_orders();
		$this->assertSame(array(61, 62, 63), $this->imported_ids());
	}

	#[DataProvider('storages')]
	public function test_manual_import_does_not_spend_its_quota_on_imported_or_blocked_orders(bool $hpos): void
	{
		$GLOBALS['wccr_test']['hpos'] = $hpos;
		$this->add_order(1);
		for ($id = 2; $id <= 151; $id++) {
			$this->add_order($id, array('_wccr_managed_unpaid_order' => 1));
		}
		for ($id = 152; $id <= 301; $id++) {
			$this->add_order($id, array(WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META => 1));
		}

		$results = $this->detector()->import_existing_unpaid_orders();

		$this->assertSame(1, $results['reviewed']);
		$this->assertSame(array(1), $this->imported_ids());
	}

	#[DataProvider('storages')]
	public function test_manual_import_takes_never_reviewed_orders_first_then_reviews_again(bool $hpos): void
	{
		$GLOBALS['wccr_test']['hpos'] = $hpos;
		$this->add_order(1);
		for ($id = 2; $id <= 251; $id++) {
			$this->add_order($id, array(WCCR_Pending_Order_Detector::REVIEWED_META => 1));
		}

		$results = $this->detector()->import_existing_unpaid_orders();

		$this->assertSame(200, $results['reviewed']);
		// The old never reviewed order enters, then the newest reviewed ones.
		$this->assertSame(array_merge(array(1), range(251, 53)), $this->imported_ids());
	}

	#[DataProvider('storages')]
	public function test_too_recent_order_is_not_marked(bool $hpos): void
	{
		$GLOBALS['wccr_test']['hpos'] = $hpos;
		$order      = $this->add_order(1);
		$order->age = 60;

		$results = $this->detector()->import_existing_unpaid_orders();

		$this->assertSame(1, $results['skipped']);
		$this->assertArrayNotHasKey(WCCR_Pending_Order_Detector::REVIEWED_META, $order->meta);
	}

	public function test_order_is_not_marked_when_the_recovery_row_was_not_stored(): void
	{
		$GLOBALS['wccr_test']['upsert_fails'] = true;
		$order = $this->add_order(1);

		$results = $this->detector()->import_existing_unpaid_orders();

		$this->assertSame(0, $results['imported']);
		$this->assertSame(1, $results['skipped']);
		$this->assertSame(array(), $order->meta);
	}

	public function test_reviewed_mark_does_not_save_the_order_or_bump_its_modification_date(): void
	{
		$order = $this->add_order(1);
		$GLOBALS['wccr_test']['linked'] = array(1);

		$this->detector()->sync_stale_pending_orders();

		$this->assertSame(array(WCCR_Pending_Order_Detector::REVIEWED_META => 1), $order->meta);
		$this->assertSame(0, $order->saves);
		$this->assertSame(0, $order->touches);
		$this->assertSame('pending', $order->get_status());
		// The HPOS override is removed right after the write.
		$this->assertTrue(apply_filters('woocommerce_orders_table_datastore_should_save_after_meta_change', true));
	}

	#[DataProvider('storages')]
	public function test_periodic_sync_only_imports_orders_created_after_the_cutoff(bool $hpos): void
	{
		$GLOBALS['wccr_test']['hpos'] = $hpos;
		$GLOBALS['wccr_test']['options']['wccr_sync_orders_since'] = time() - 3 * HOUR_IN_SECONDS;
		$this->add_order(1)->age = 4 * HOUR_IN_SECONDS; // Same day, before the cutoff.
		$this->add_order(2)->age = 2 * HOUR_IN_SECONDS;
		$this->add_order(3)->age = 60; // Too recent.

		$this->detector()->sync_stale_pending_orders();

		$this->assertSame(array(2), $this->imported_ids());
		$this->assertMatchesRegularExpression('/^\d+\.\.\.\d+$/', $GLOBALS['wccr_test']['order_queries'][0]['date_created']);
	}

	public function test_manual_import_still_brings_orders_created_before_the_cutoff(): void
	{
		$GLOBALS['wccr_test']['options']['wccr_sync_orders_since'] = time();
		$this->add_order(1);

		$this->detector()->import_existing_unpaid_orders();

		$this->assertSame(array(1), $this->imported_ids());
	}

	public function test_cutoff_is_stored_once_and_never_moved(): void
	{
		unset($GLOBALS['wccr_test']['options']['wccr_sync_orders_since']);

		$before = time();
		$first  = WCCR_Installer::order_sync_cutoff();
		$this->assertGreaterThanOrEqual($before, $first);
		$this->assertSame($first, $GLOBALS['wccr_test']['options']['wccr_sync_orders_since']);

		$GLOBALS['wccr_test']['options']['wccr_sync_orders_since'] = 1000;
		$this->assertSame(1000, WCCR_Installer::order_sync_cutoff());
	}

	public function test_paid_order_earlier_the_same_day_does_not_block_the_import(): void
	{
		$noon = intdiv(time(), DAY_IN_SECONDS) * DAY_IN_SECONDS - 12 * HOUR_IN_SECONDS; // Yesterday.
		$this->add_paid_order(1, $noon - HOUR_IN_SECONDS);
		$unpaid        = $this->add_order(2);
		$unpaid->email = 'customer@example.com';
		$unpaid->age   = time() - $noon;

		$this->detector()->import_existing_unpaid_orders();

		$this->assertSame(array(2), $this->imported_ids());
	}

	public function test_paid_order_later_the_same_day_blocks_the_import(): void
	{
		$noon = intdiv(time(), DAY_IN_SECONDS) * DAY_IN_SECONDS - 12 * HOUR_IN_SECONDS;
		$this->add_paid_order(1, $noon + HOUR_IN_SECONDS);
		$unpaid        = $this->add_order(2);
		$unpaid->email = 'customer@example.com';
		$unpaid->age   = time() - $noon;

		$this->detector()->import_existing_unpaid_orders();

		$this->assertSame(array(), $this->imported_ids());
	}

	private function add_paid_order(int $id, int $created): void
	{
		$order        = new WC_Order($id, 'completed');
		$order->email = 'customer@example.com';
		$order->age   = time() - $created;
		$GLOBALS['wccr_test']['orders'][$id] = $order;
	}

	public function test_failed_status_hook_still_captures_a_reviewed_order(): void
	{
		$this->add_order(1, array(WCCR_Pending_Order_Detector::REVIEWED_META => 1));

		$this->detector()->capture_failed_order(1);

		$this->assertSame(array(1), $this->imported_ids());
	}
}
