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
		// The next 03:00: always ahead and never more than one day away.
		$this->assertGreaterThan(time(), $run->getTimestamp());
		$this->assertLessThanOrEqual(time() + DAY_IN_SECONDS, $run->getTimestamp());
	}

	public function test_cleanup_is_today_at_three_when_activated_before_three(): void
	{
		// Pick a timezone where it is currently between 00:00 and 02:59.
		$tz_name = null;
		foreach (DateTimeZone::listIdentifiers() as $candidate) {
			$hour = (int) (new DateTimeImmutable('now', new DateTimeZone($candidate)))->format('G');
			if ($hour < 2) {
				$tz_name = $candidate;
				break;
			}
		}
		if (null === $tz_name) {
			$this->markTestSkipped('No timezone is between 00:00 and 02:00 right now.');
		}

		$GLOBALS['wccr_test']['timezone'] = $tz_name;
		$tz  = new DateTimeZone($tz_name);
		$run = (new DateTimeImmutable('@' . $this->first_run('wccr_cleanup_old_data')))->setTimezone($tz);

		$this->assertSame((new DateTimeImmutable('today', $tz))->format('Y-m-d') . ' 03:00', $run->format('Y-m-d H:i'));
	}

	public function test_wc_carts_cleanup_runs_daily_at_half_past_three_site_time(): void
	{
		$GLOBALS['wccr_test']['timezone'] = 'Europe/Madrid';
		$tz   = new DateTimeZone('Europe/Madrid');
		$run  = (new DateTimeImmutable('@' . $this->first_run('wccr_cleanup_wc_carts')))->setTimezone($tz);
		$data = (new DateTimeImmutable('@' . $this->first_run('wccr_cleanup_old_data')))->setTimezone($tz);

		$this->assertSame('03:30:00', $run->format('H:i:s'));
		$this->assertGreaterThan(time(), $run->getTimestamp());
		$this->assertLessThanOrEqual(time() + DAY_IN_SECONDS, $run->getTimestamp());
		// Never at the same time as the first cleanup.
		$this->assertSame(30 * MINUTE_IN_SECONDS, ($run->getTimestamp() - $data->getTimestamp()) % DAY_IN_SECONDS);
		$this->assertSame(DAY_IN_SECONDS, WCCR_Action_Scheduler::recurring_hooks()['wccr_cleanup_wc_carts']);
	}

	public function test_deactivating_and_uninstalling_remove_the_wc_carts_task(): void
	{
		WCCR_Action_Scheduler::unschedule_all_actions();
		$this->assertContains('wccr_cleanup_wc_carts', array_column($GLOBALS['wccr_test']['as_queries'], 'hook'));

		$uninstall = (string) file_get_contents(dirname(__DIR__, 2) . '/uninstall.php');
		$this->assertSame(2, substr_count($uninstall, 'wccr_cleanup_wc_carts'), 'Both lists (WP-Cron and Action Scheduler) must clear it.');
	}

	public function test_recurring_actions_use_their_staggered_first_run(): void
	{
		WCCR_Action_Scheduler::ensure_recurring_actions();

		$by_hook = array_column($GLOBALS['wccr_test']['as_recurring'], null, 'hook');
		$this->assertCount(4, $by_hook);
		$this->assertArrayHasKey('wccr_cleanup_wc_carts', $by_hook);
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

	public function test_finished_actions_are_purged_by_the_detector_not_on_completion(): void
	{
		WCCR_Action_Scheduler::register_cleanup_hooks();

		$hooks = array_column($GLOBALS['wccr_test']['hooks'], 2, 0);
		$this->assertSame(1, $hooks['wccr_detect_abandoned_carts']);
		$this->assertArrayNotHasKey('action_scheduler_completed_action', $hooks);
		$this->assertArrayNotHasKey('action_scheduler_after_execute', $hooks);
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
