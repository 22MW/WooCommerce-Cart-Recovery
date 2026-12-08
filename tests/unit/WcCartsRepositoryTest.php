<?php

use PHPUnit\Framework\TestCase;

/**
 * The real queries of the WooCommerce carts cleanup, run against a recording fake of $wpdb: the
 * final SQL is read and checked. They are also run for real in Local (see _dev/estado.md).
 */
final class WcCartsRepositoryTest extends TestCase
{
	protected function setUp(): void
	{
		wccr_test_reset();
		$GLOBALS['wpdb']->prefix = 'm22w_';
	}

	private function last_sql(): string
	{
		return (string) end($GLOBALS['wpdb']->queries);
	}

	public function test_inactive_customers_are_read_by_last_activity_with_a_cursor_and_a_limit(): void
	{
		$GLOBALS['wccr_test']['blog_id'] = 3;
		$GLOBALS['wpdb']->rows           = array(array('umeta_id' => '15', 'user_id' => '4', 'user_email' => 'a@example.test'));

		$users = (new WCCR_WC_Carts_Repository())->get_inactive_cart_users(1700000000, 10, 200);

		$sql = $this->last_sql();
		$this->assertSame(array(array('meta_id' => 15, 'user_id' => 4, 'email' => 'a@example.test')), $users);
		$this->assertStringContainsString("um.meta_key = '_woocommerce_persistent_cart_3'", $sql);
		$this->assertStringContainsString("la.meta_key = 'wc_last_active'", $sql);
		$this->assertStringContainsString('um.umeta_id > 10', $sql);
		$this->assertStringContainsString('BETWEEN 1 AND 1700000000', $sql, 'Customers without a last activity (0) never match.');
		$this->assertStringContainsString('LIMIT 200', $sql);
		$this->assertStringContainsString('INNER JOIN', $sql);
		$this->assertStringNotContainsString('DELETE', $sql);
	}

	public function test_the_last_activity_is_read_again_from_the_database(): void
	{
		$GLOBALS['wpdb']->var = '1700000123';

		$last = (new WCCR_WC_Carts_Repository())->get_last_active(8);

		$this->assertSame(1700000123, $last);
		$this->assertStringContainsString("FROM wp_usermeta WHERE user_id = 8 AND meta_key = 'wc_last_active'", $this->last_sql());
	}

	public function test_expired_sessions_are_read_by_expiry_before_the_cutoff(): void
	{
		$GLOBALS['wpdb']->rows = array(array('session_id' => '5', 'session_key' => 'abc'));

		$sessions = (new WCCR_WC_Carts_Repository())->get_expired_sessions(1700000000, 2, 200);

		$this->assertSame(array(array('id' => 5, 'key' => 'abc')), $sessions);
		$this->assertStringContainsString('FROM m22w_woocommerce_sessions WHERE session_expiry < 1700000000 AND session_id > 2', $this->last_sql());
		$this->assertStringContainsString('LIMIT 200', $this->last_sql());
	}

	public function test_the_delete_repeats_the_expiry_condition_and_only_touches_the_sessions_table(): void
	{
		$GLOBALS['wpdb']->affected = 2;

		$deleted = (new WCCR_WC_Carts_Repository())->delete_expired_sessions(array('k1', 'k2'), 1700000000);

		$this->assertSame(2, $deleted);
		$this->assertSame("DELETE FROM m22w_woocommerce_sessions WHERE session_key IN ('k1','k2') AND session_expiry < 1700000000", $this->last_sql());
		$this->assertSame(1, $GLOBALS['wccr_test']['coupon_cache'], 'The WooCommerce session cache group is invalidated.');
	}

	public function test_deleting_no_keys_runs_no_query(): void
	{
		$this->assertSame(0, (new WCCR_WC_Carts_Repository())->delete_expired_sessions(array('', ''), 1700000000));
		$this->assertSame(array(), $GLOBALS['wpdb']->queries);
	}

	public function test_followed_cases_are_the_waiting_abandoned_and_clicked_ones_only(): void
	{
		$GLOBALS['wpdb']->rows = array(array('user_id' => '4', 'email_hash' => 'h', 'session_key' => 's'));

		$cases = (new WCCR_WC_Carts_Repository())->get_tracked_cases(array(4, 0), array('h'), array('s'));

		$sql = $this->last_sql();
		$this->assertSame(array(array('user_id' => 4, 'email_hash' => 'h', 'session_key' => 's')), $cases);
		$this->assertStringContainsString("FROM m22w_wccr_abandoned_carts WHERE status IN ('active','abandoned','clicked')", $sql);
		$this->assertStringNotContainsString('recovered', $sql);
		$this->assertStringNotContainsString('closed', $sql);
		$this->assertStringContainsString("user_id IN (4) OR email_hash IN ('h') OR session_key IN ('s')", $sql);
		$this->assertStringNotContainsString('JOIN', $sql, 'Crossed in PHP: the tables have different collations.');
	}

	public function test_followed_cases_skip_empty_lists_and_run_nothing_without_ids(): void
	{
		$repo = new WCCR_WC_Carts_Repository();

		$this->assertSame(array(), $repo->get_tracked_cases(array(), array(), array()));
		$this->assertSame(array(), $GLOBALS['wpdb']->queries);

		$repo->get_tracked_cases(array(), array(), array('only-session'));
		$this->assertStringContainsString("(session_key IN ('only-session'))", $this->last_sql());
		$this->assertStringNotContainsString('user_id IN', $this->last_sql());
	}

	public function test_followed_cases_return_null_when_the_query_fails_so_nobody_deletes_blindly(): void
	{
		$repo = new WCCR_WC_Carts_Repository();

		$GLOBALS['wpdb']->rows = null;
		$this->assertNull($repo->get_tracked_cases(array(4), array(), array()), 'get_results() returned null.');

		$GLOBALS['wpdb']->rows       = array();
		$GLOBALS['wpdb']->last_error = 'Lock wait timeout exceeded';
		$this->assertNull($repo->get_tracked_cases(array(4), array(), array()), 'The database reported an error.');

		$GLOBALS['wpdb']->last_error = '';
		$this->assertSame(array(), $repo->get_tracked_cases(array(4), array(), array()), 'No error and no rows is a real "nothing followed".');
	}

	public function test_a_customer_cart_is_deleted_through_wordpress_with_the_meta_of_this_site(): void
	{
		$GLOBALS['wccr_test']['blog_id']                        = 2;
		$GLOBALS['wccr_test']['user_meta'][7]['_woocommerce_persistent_cart_2'] = array('cart' => array());
		$GLOBALS['wccr_test']['user_meta'][7]['wc_last_active'] = '1700000000';

		$repo = new WCCR_WC_Carts_Repository();

		$this->assertTrue($repo->delete_persistent_cart(7));
		$this->assertFalse($repo->delete_persistent_cart(7), 'Already gone.');
		$this->assertSame(array('wc_last_active' => '1700000000'), $GLOBALS['wccr_test']['user_meta'][7], 'Nothing else of the customer is touched.');
	}
}
