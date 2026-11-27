<?php

use PHPUnit\Framework\TestCase;

/**
 * Plugin actions in Action Scheduler: staggered first runs, one email action per case,
 * delete instead of cancel, and finished actions deleted right away.
 */
final class ActionSchedulerTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
	}

	private function first_run(string $hook): int
	{
		$method = new ReflectionMethod(WCCR_Action_Scheduler::class, 'first_run');
		return $method->invoke(null, $hook);
	}

	public function test_detector_starts_in_one_minute(): void
	{
		$now = time();
		$run = $this->first_run('wccr_detect_abandoned_carts');

		$this->assertGreaterThanOrEqual($now + 60, $run);
		$this->assertLessThanOrEqual(time() + 60, $run);
	}

	public function test_unpaid_sync_starts_seven_minutes_after_detector(): void
	{
		$detector = $this->first_run('wccr_detect_abandoned_carts');
		$sync     = $this->first_run('wccr_sync_unpaid_orders');

		$this->assertGreaterThanOrEqual(7 * 60, $sync - $detector);
		$this->assertLessThanOrEqual(7 * 60 + 1, $sync - $detector);
	}

	public function test_cleanup_runs_at_three_in_the_morning_site_time(): void
	{
		$GLOBALS['wccr_test']['timezone'] = 'Europe/Madrid';
		$tz  = new DateTimeZone('Europe/Madrid');
		$run = (new DateTimeImmutable('@' . $this->first_run('wccr_cleanup_old_data')))->setTimezone($tz);

		$this->assertSame('03:00:00', $run->format('H:i:s'));
		$this->assertSame((new DateTimeImmutable('tomorrow', $tz))->format('Y-m-d'), $run->format('Y-m-d'));
	}

	public function test_recurring_actions_use_their_staggered_first_run(): void
	{
		WCCR_Action_Scheduler::ensure_recurring_actions();

		$by_hook = array_column($GLOBALS['wccr_test']['as_recurring'], null, 'hook');
		$this->assertCount(3, $by_hook);
		$this->assertSame(7 * 60, $by_hook['wccr_sync_unpaid_orders']['timestamp'] - $by_hook['wccr_detect_abandoned_carts']['timestamp']);
		$this->assertTrue($by_hook['wccr_detect_abandoned_carts']['unique']);
	}

	public function test_next_email_is_scheduled_without_unique_flag(): void
	{
		// Regression: with unique=true Action Scheduler dropped email 2, because the running
		// wccr_send_step (same hook/args, "in progress") counted as a duplicate.
		WCCR_Action_Scheduler::schedule_send(42, time() + 300);

		$this->assertCount(1, $GLOBALS['wccr_test']['as_single']);
		$this->assertFalse($GLOBALS['wccr_test']['as_single'][0]['unique']);
		$this->assertSame(array('cart_id' => 42), $GLOBALS['wccr_test']['as_single'][0]['args']);
	}

	public function test_previous_pending_email_is_deleted_not_cancelled(): void
	{
		$GLOBALS['wccr_test']['as_ids'] = array(7, 8);

		WCCR_Action_Scheduler::cancel_send(42);

		$this->assertSame(array('7', '8'), $GLOBALS['wccr_test']['as_deleted']);
		$this->assertSame(array(), $GLOBALS['wccr_test']['as_unschedule']);
		$this->assertSame('pending', $GLOBALS['wccr_test']['as_queries'][0]['status']);
		$this->assertSame(array('cart_id' => 42), $GLOBALS['wccr_test']['as_queries'][0]['args']);
	}

	public function test_completed_email_action_is_deleted_right_away(): void
	{
		WCCR_Action_Scheduler::remember_send_step(101, new ActionScheduler_Action('wccr_send_step'));
		WCCR_Action_Scheduler::delete_completed_send_step(101);

		$this->assertSame(array('101'), $GLOBALS['wccr_test']['as_deleted']);
	}

	public function test_completed_recurring_or_foreign_actions_are_not_deleted_on_completion(): void
	{
		WCCR_Action_Scheduler::remember_send_step(102, new ActionScheduler_Action('wccr_detect_abandoned_carts'));
		WCCR_Action_Scheduler::delete_completed_send_step(102);
		WCCR_Action_Scheduler::delete_completed_send_step(103);

		$this->assertSame(array(), $GLOBALS['wccr_test']['as_deleted']);
	}

	public function test_cleanup_hooks_delete_after_action_scheduler_logs(): void
	{
		WCCR_Action_Scheduler::register_cleanup_hooks();

		$hooks = array_column($GLOBALS['wccr_test']['hooks'], 2, 0);
		$this->assertSame(100, $hooks['action_scheduler_completed_action']);
		$this->assertArrayHasKey('action_scheduler_after_execute', $hooks);
		$this->assertArrayHasKey('wccr_detect_abandoned_carts', $hooks);
	}

	public function test_default_purge_deletes_all_finished_actions(): void
	{
		$GLOBALS['wccr_test']['as_ids'] = array(5);

		$deleted = WCCR_Action_Scheduler::purge_finished_actions();

		$this->assertSame(array('complete', 'failed', 'canceled'), array_column($GLOBALS['wccr_test']['as_queries'], 'status'));
		$this->assertArrayNotHasKey('date', $GLOBALS['wccr_test']['as_queries'][0]);
		$this->assertSame(3, $deleted);
	}

	public function test_purge_with_retention_only_deletes_older_actions(): void
	{
		WCCR_Action_Scheduler::purge_finished_actions(7);

		$this->assertSame('<', $GLOBALS['wccr_test']['as_queries'][0]['date_compare']);
	}
}
