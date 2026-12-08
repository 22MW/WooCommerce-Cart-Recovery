<?php

use PHPUnit\Framework\TestCase;

/**
 * The cleanup deletes old rows in batches, archives each batch once and stops at its time limit.
 */
final class CleanupBatchTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
	}

	private function run_cleanup(int $rows): void
	{
		$data = array();
		for ($id = 1; $id <= $rows; $id++) {
			$data[$id] = array('id' => $id, 'linked_order_id' => null);
		}

		(new WCCR_Cleanup_Service(
			new WCCR_Cart_Repository($data),
			new WCCR_Email_Log_Repository(),
			new WCCR_Stats_Repository(),
			new WCCR_Settings_Repository(),
			new WCCR_Audit_Logger()
		))->run();
	}

	private function deleted(): int
	{
		return count(array_filter($GLOBALS['wccr_test']['cart_calls'], static fn(array $call): bool => 'delete_by_id' === $call[0]));
	}

	public function test_all_old_rows_are_deleted_in_batches(): void
	{
		$this->run_cleanup(450);

		$this->assertSame(450, $this->deleted());
		$this->assertSame(array(200, 200, 200), $GLOBALS['wccr_test']['batches']);
		$this->assertSame(array(200, 200, 50), $GLOBALS['wccr_test']['archived']);
	}

	public function test_the_time_limit_leaves_the_rest_for_the_next_run(): void
	{
		add_filter('wccr_cleanup_time_limit', static fn() => 0);

		$this->run_cleanup(450);

		$this->assertSame(200, $this->deleted());
		$this->assertSame(array(200), $GLOBALS['wccr_test']['archived']);
		$this->assertContains('wccr_cleanup_completed', array_column($GLOBALS['wccr_test']['actions'], 0));
	}
}
