<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Delays count from abandonment; only a late email pushes the next one to keep the distance.
 */
final class EmailSpacingTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
	}

	/**
	 * Status of case 1, abandoned $age_minutes ago, with the emails sent $sent minutes after abandonment.
	 *
	 * @return array{0:array<string,mixed>,1:int} Status and minutes from abandonment to the eligible date.
	 */
	private function eligibility(int $age_minutes, array $sent, array $delays = array(60, 1440, 2880)): array
	{
		$abandoned = time() - ($age_minutes * MINUTE_IN_SECONDS);
		foreach ($sent as $step => $after) {
			$GLOBALS['wccr_test']['sent'][1][$step] = $abandoned + ($after * MINUTE_IN_SECONDS);
		}

		$steps = array();
		foreach ($delays as $index => $delay) {
			$steps[$index + 1] = array('enabled' => 1, 'delay_minutes' => $delay, 'discount_type' => 'none');
		}

		$status = (new WCCR_Email_Eligibility_Service(new WCCR_Email_Log_Repository()))->get_status(
			array('id' => 1, 'status' => 'abandoned', 'abandoned_at_gmt' => gmdate('Y-m-d H:i:s', $abandoned), 'cart_total' => 20),
			array('steps' => $steps)
		);

		return array($status, intdiv((int) strtotime($status['eligible_at_gmt'] . ' UTC') - $abandoned, MINUTE_IN_SECONDS));
	}

	public static function on_time(): array
	{
		return array(
			'first email'           => array(array(), 60),
			'second, previous exact' => array(array(1 => 60), 1440),
			'second, 15 min late'   => array(array(1 => 75), 1440),
			'third, previous exact' => array(array(1 => 60, 2 => 1440), 2880),
		);
	}

	#[DataProvider('on_time')]
	public function test_times_do_not_change_when_cron_works(array $sent, int $due_after): void
	{
		$this->assertSame($due_after, $this->eligibility(100, $sent)[1]);
	}

	public function test_after_a_stopped_cron_the_next_email_keeps_the_distance(): void
	{
		// Email 1 went out 3 days late: email 2 is not sent right after it.
		[$status, $due_after] = $this->eligibility(4381, array(1 => 4380));

		$this->assertSame(4380 + 1380, $due_after);
		$this->assertSame('waiting_delay', $status['reason']);
		$this->assertSame(2, $status['current_step']);
	}

	public function test_the_deferred_email_is_still_sent_once_the_distance_has_passed(): void
	{
		[$status] = $this->eligibility(4380 + 1381, array(1 => 4380));

		$this->assertTrue($status['eligible_now']);
	}

	public function test_short_delays_keep_the_distance_too(): void
	{
		// Delays 1, 3 and 6 minutes with email 1 ten minutes late.
		$this->assertSame(13, $this->eligibility(11, array(1 => 11), array(1, 3, 6))[1]);
	}

	public function test_equal_or_inverted_delays_add_no_distance(): void
	{
		$this->assertSame(30, $this->eligibility(500, array(1 => 400), array(60, 30, 2880))[1]);
	}
}
