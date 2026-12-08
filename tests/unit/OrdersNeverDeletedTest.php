<?php

use PHPUnit\Framework\TestCase;

/**
 * The plugin never deletes, trashes, cancels or changes the status of a WooCommerce order.
 * When a recovery row linked to an order is deleted, the order only gets a meta flag so the
 * unpaid order sync (automatic and manual import) does not bring it back.
 * Plugin marks are written without saving the order, so its modification date never changes.
 */
final class OrdersNeverDeletedTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
	}

	private function add_order(int $id, string $status = 'pending'): WC_Order
	{
		$order = new WC_Order($id, $status);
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

	/** The mark is stored, with no order save and no modification date bump. */
	private function assert_written_without_saving(WC_Order $order, string $key): void
	{
		$this->assertArrayHasKey($key, $order->stored);
		$this->assertSame(0, $order->saves, 'The order must not be saved.');
		$this->assertSame(0, $order->touches, 'The modification date must not change.');
		// The HPOS override only lasts during the write.
		$this->assertTrue(apply_filters('woocommerce_orders_table_datastore_should_save_after_meta_change', true));
	}

	public function test_importing_an_order_marks_it_without_saving_it(): void
	{
		$GLOBALS['wccr_test']['linked'] = array();
		$order = $this->add_order(70);

		$this->detector()->import_existing_unpaid_orders();

		$this->assert_written_without_saving($order, '_wccr_managed_unpaid_order');
		$this->assert_written_without_saving($order, WCCR_Pending_Order_Detector::REVIEWED_META);
	}

	public function test_linking_a_recovered_order_stores_the_case_without_saving_the_order(): void
	{
		$classic = $this->add_order(71);
		$blocks  = $this->add_order(72);

		$GLOBALS['wccr_test']['session']['wccr_recovered_cart_id'] = 5;
		$this->detector()->link_recovered_order(71);
		$GLOBALS['wccr_test']['session']['wccr_recovered_cart_id'] = 6;
		$this->detector()->link_recovered_store_api_order($blocks);

		$this->assert_written_without_saving($classic, '_wccr_recovered_cart_id');
		$this->assert_written_without_saving($blocks, '_wccr_recovered_cart_id');
		$this->assertSame(5, $classic->stored['_wccr_recovered_cart_id']);
		$this->assertSame(6, $blocks->stored['_wccr_recovered_cart_id']);
		$this->assertSame(array(), $GLOBALS['wccr_test']['session']);
	}

	public function test_paid_order_check_is_marked_without_saving_the_order(): void
	{
		$order = $this->add_order(73, 'processing');

		(new WCCR_Purchase_Checker(new WCCR_Cart_Repository()))->on_order_paid(73);

		$this->assert_written_without_saving($order, '_wccr_purchase_checked');
	}

	/** @return int[] Order IDs the repository was asked about (any call). */
	private function order_ids_seen_by_repository(): array
	{
		$ids = array();
		foreach ($GLOBALS['wccr_test']['cart_calls'] as $call) {
			if ('delete_by_id' !== $call[0]) {
				$ids[] = $call[1];
			}
		}
		return $ids;
	}

	public function test_cleanup_flags_linked_orders_and_never_deletes_them(): void
	{
		$pending = $this->add_order(11, 'pending');
		$failed  = $this->add_order(12, 'failed');

		$service = new WCCR_Cleanup_Service(
			new WCCR_Cart_Repository(
				array(
					1 => array('id' => 1, 'linked_order_id' => 11),
					2 => array('id' => 2, 'linked_order_id' => 12),
					3 => array('id' => 3, 'linked_order_id' => null),
				)
			),
			new WCCR_Email_Log_Repository(),
			new WCCR_Stats_Repository(),
			new WCCR_Settings_Repository(),
			new WCCR_Audit_Logger()
		);
		$service->run();

		foreach (array($pending, $failed) as $order) {
			$this->assertSame(0, $order->deletes, 'Cleanup must never delete an order.');
			$this->assertSame(1, $order->meta[WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META] ?? 0);
		}
		$this->assertSame('pending', $pending->get_status());
		$this->assertSame('failed', $failed->get_status());
		$this->assert_written_without_saving($pending, WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META);
		$this->assert_written_without_saving($failed, WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META);

		// The recovery rows themselves are deleted.
		$this->assertSame(
			array(array('delete_by_id', 1), array('delete_by_id', 2), array('delete_by_id', 3)),
			$GLOBALS['wccr_test']['cart_calls']
		);
	}

	public function test_block_reimport_only_writes_meta_once(): void
	{
		$order = $this->add_order(20);

		WCCR_Pending_Order_Detector::block_reimport(20);
		WCCR_Pending_Order_Detector::block_reimport(20);

		$this->assertSame(array(WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META => 1), $order->meta);
		$this->assert_written_without_saving($order, WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META);
		$this->assertSame(0, $order->deletes);
	}

	public function test_block_reimport_ignores_missing_orders(): void
	{
		WCCR_Pending_Order_Detector::block_reimport(0);
		WCCR_Pending_Order_Detector::block_reimport(999);

		$this->assertSame(array(), $GLOBALS['wccr_test']['orders']);
	}

	public function test_flagged_order_is_not_reimported_by_the_periodic_sync(): void
	{
		$this->add_order(30)->meta[WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META] = 1;
		$this->add_order(31);

		$this->detector()->sync_stale_pending_orders();

		// The flagged order stops before any repository lookup; the other one reaches it.
		$this->assertSame(array(31), $this->order_ids_seen_by_repository());
	}

	public function test_flagged_order_is_not_reimported_by_the_manual_import(): void
	{
		$this->add_order(40, 'failed')->meta[WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META] = 1;

		$results = $this->detector()->import_existing_unpaid_orders();

		// Blocked orders are left out of the manual import query: they never use its quota.
		$this->assertSame(0, $results['reviewed']);
		$this->assertSame(0, $results['imported']);
		$this->assertSame(array(), $this->order_ids_seen_by_repository());
	}

	public function test_failed_status_hook_does_not_capture_a_flagged_order(): void
	{
		$this->add_order(50, 'failed')->meta[WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META] = 1;

		$this->detector()->capture_failed_order(50);

		$this->assertSame(array(), $this->order_ids_seen_by_repository());
	}

	public function test_privacy_erase_flags_linked_order_and_never_deletes_it(): void
	{
		$order   = $this->add_order(60);
		$privacy = new WCCR_Privacy(
			new WCCR_Cart_Repository(array(7 => array('id' => 7, 'linked_order_id' => 60))),
			new WCCR_Email_Log_Repository()
		);

		$privacy->erase('customer@example.com');

		$this->assertSame(0, $order->deletes);
		$this->assertSame(1, $order->meta[WCCR_Pending_Order_Detector::IMPORT_BLOCKED_META] ?? 0);
		$this->assertContains(array('delete_by_id', 7), $GLOBALS['wccr_test']['cart_calls']);
	}

	/**
	 * Static guard: no plugin code path deletes, trashes or changes the status of an order.
	 * Nothing deletes posts at all: unused coupons go to the trash through WC_Coupon.
	 */
	public function test_source_has_no_order_deletion_or_status_change(): void
	{
		$root  = dirname(__DIR__, 2);
		$files = array($root . '/uninstall.php', $root . '/woocommerce-cart-recovery.php');
		$iter  = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/includes', FilesystemIterator::SKIP_DOTS));
		foreach ($iter as $file) {
			if ('php' === $file->getExtension()) {
				$files[] = $file->getPathname();
			}
		}

		$forbidden = '/\$order\w*->(delete|update_status|set_status)\s*\(|wc_delete_order|wp_trash_post|wc_cancel|->cancel_order\s*\(/';
		foreach ($files as $path) {
			$code = (string) file_get_contents($path);
			$this->assertDoesNotMatchRegularExpression($forbidden, $code, basename($path));
			$this->assertDoesNotMatchRegularExpression('/\$order\w*->save\s*\(/', $code, basename($path) . ': no full order save');
			$this->assertStringNotContainsString('wp_delete_post', $code, basename($path));
		}
	}
}
