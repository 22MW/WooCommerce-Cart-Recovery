<?php

use PHPUnit\Framework\TestCase;

/**
 * The wp-admin check of the recurring actions runs at most once an hour and never on AJAX.
 */
final class RecurringCheckTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
		$GLOBALS['wccr_test']['context'] = 'admin';
	}

	private function scheduled(): int
	{
		return count($GLOBALS['wccr_test']['as_recurring']);
	}

	public function test_ajax_requests_do_not_check(): void
	{
		$GLOBALS['wccr_test']['context'] = 'ajax';

		WCCR_Action_Scheduler::check_recurring_actions();

		$this->assertSame(0, $this->scheduled());
	}

	public function test_it_checks_once_per_period(): void
	{
		WCCR_Action_Scheduler::check_recurring_actions();
		WCCR_Action_Scheduler::check_recurring_actions();

		$this->assertSame(4, $this->scheduled());
	}

	public function test_deactivating_forgets_the_last_check(): void
	{
		WCCR_Action_Scheduler::check_recurring_actions();
		WCCR_Action_Scheduler::unschedule_all_actions();
		WCCR_Action_Scheduler::check_recurring_actions();

		$this->assertSame(8, $this->scheduled());
	}
}
