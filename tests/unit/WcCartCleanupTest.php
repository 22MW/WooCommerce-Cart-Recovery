<?php

use PHPUnit\Framework\TestCase;

/**
 * In-memory stand-in for the queries of the WooCommerce carts: it applies the same rules the SQL
 * does (inactive before the cutoff, expired before the cutoff, cursor, limit) so the service is
 * tested on its own decisions. The real SQL is checked in WcCartsRepositoryTest and in Local.
 */
final class WcFakeCartsRepository extends WCCR_WC_Carts_Repository
{
	/** @var array<int, array{meta_id:int,user_id:int,email:string,last_active:int}> */
	public array $users = array();
	/** @var array<int, array{id:int,key:string,expiry:int}> */
	public array $sessions = array();
	/** @var array<int, array{user_id:int,email_hash:string,session_key:string}> Followed cases (already filtered by status). */
	public array $tracked = array();
	/** When true the query "fails": get_tracked_cases() returns null, like the real one. */
	public bool $tracked_fails = false;
	/** @var int[] */
	public array $deleted_carts = array();
	/** @var string[] */
	public array $deleted_sessions = array();
	public array $log = array();
	/** User whose last activity changes right before the delete (came back). */
	public array $reactivated = array();

	public function __construct() {}

	public function get_inactive_cart_users(int $cutoff, int $after_meta_id, int $limit): array
	{
		$this->log[] = 'users';
		$rows = array_filter($this->users, static fn(array $u): bool => $u['meta_id'] > $after_meta_id && $u['last_active'] >= 1 && $u['last_active'] <= $cutoff);
		return array_slice(array_values($rows), 0, $limit);
	}

	public function get_last_active(int $user_id): int
	{
		return $this->reactivated[$user_id] ?? (int) ($this->find($user_id)['last_active'] ?? 0);
	}

	private function find(int $user_id): array
	{
		foreach ($this->users as $user) {
			if ($user['user_id'] === $user_id) {
				return $user;
			}
		}
		return array();
	}

	public function delete_persistent_cart(int $user_id): bool
	{
		$this->deleted_carts[] = $user_id;
		return true;
	}

	public function get_expired_sessions(int $cutoff, int $after_id, int $limit): array
	{
		$this->log[] = 'sessions';
		$rows = array_filter($this->sessions, static fn(array $s): bool => $s['id'] > $after_id && $s['expiry'] < $cutoff);
		return array_slice(array_values(array_map(static fn(array $s): array => array('id' => $s['id'], 'key' => $s['key']), $rows)), 0, $limit);
	}

	public function delete_expired_sessions(array $keys, int $cutoff): int
	{
		$this->deleted_sessions = array_merge($this->deleted_sessions, $keys);
		return count($keys);
	}

	public function get_tracked_cases(array $user_ids, array $email_hashes, array $session_keys): ?array
	{
		$this->log[] = 'tracked';
		if ($this->tracked_fails) {
			return null;
		}
		return array_values(array_filter(
			$this->tracked,
			static fn(array $c): bool => in_array($c['user_id'], $user_ids, true)
				|| in_array($c['email_hash'], $email_hashes, true)
				// The database compares keys without caring for case; the fake does the same.
				|| in_array(strtolower($c['session_key']), array_map('strtolower', $session_keys), true)
		));
	}
}

/**
 * Daily cleanup of the WooCommerce carts: only what is inactive, never what the plugin follows.
 */
final class WcCartCleanupTest extends TestCase
{
	private WcFakeCartsRepository $repo;

	protected function setUp(): void
	{
		wccr_test_reset();
		$GLOBALS['wccr_test']['settings'] = array('wc_cart_cleanup_enabled' => 1, 'wc_cart_cleanup_days' => 30);
		$this->repo                       = new WcFakeCartsRepository();
	}

	private function days_ago(int $days): int
	{
		return time() - $days * DAY_IN_SECONDS;
	}

	private function add_user(int $id, int $days_inactive, string $email = ''): void
	{
		$this->repo->users[] = array('meta_id' => 1000 + $id, 'user_id' => $id, 'email' => $email ?: "user{$id}@example.test", 'last_active' => $this->days_ago($days_inactive));
	}

	private function add_session(int $id, string $key, int $expired_days_ago): void
	{
		$this->repo->sessions[] = array('id' => $id, 'key' => $key, 'expiry' => $this->days_ago($expired_days_ago));
	}

	private function run_cleanup(): void
	{
		(new WCCR_WC_Cart_Cleanup_Service($this->repo, new WCCR_Settings_Repository(), new WCCR_Audit_Logger()))->run();
	}

	public function test_it_does_nothing_when_the_setting_is_off(): void
	{
		$GLOBALS['wccr_test']['settings']['wc_cart_cleanup_enabled'] = 0;
		$this->add_user(1, 90);
		$this->add_session(1, str_repeat('a', 32), 90);

		$this->run_cleanup();

		$this->assertSame(array(), $this->repo->log, 'Not even a query.');
		$this->assertSame(array(), $this->repo->deleted_carts);
		$this->assertSame(array(), $GLOBALS['wccr_test']['audit']);
	}

	public function test_the_filter_turns_it_off_without_touching_the_setting(): void
	{
		add_filter('wccr_wc_cart_cleanup_enabled', '__return_false');
		$this->add_user(1, 90);

		$this->run_cleanup();

		$this->assertSame(array(), $this->repo->deleted_carts);
	}

	public function test_only_customers_inactive_for_more_than_the_days_are_cleared(): void
	{
		$this->add_user(1, 5);
		$this->add_user(2, 40);
		$this->add_user(3, 90);

		$this->run_cleanup();

		$this->assertSame(array(2, 3), $this->repo->deleted_carts);
	}

	public function test_customers_without_a_last_activity_date_are_never_touched(): void
	{
		$this->repo->users[] = array('meta_id' => 1, 'user_id' => 9, 'email' => 'a@example.test', 'last_active' => 0);

		$this->run_cleanup();

		$this->assertSame(array(), $this->repo->deleted_carts);
	}

	public function test_a_customer_who_came_back_after_the_batch_was_read_is_not_cleared(): void
	{
		$this->add_user(2, 40);
		$this->add_user(3, 40);
		$this->repo->reactivated[2] = time();

		$this->run_cleanup();

		$this->assertSame(array(3), $this->repo->deleted_carts);
	}

	public function test_followed_customers_are_excluded_by_user_by_email_and_whatever_the_case(): void
	{
		$this->add_user(1, 90);
		$this->add_user(2, 90, 'Two@Example.test');
		$this->add_user(3, 90);
		$this->add_user(4, 90);
		$this->repo->tracked = array(
			array('user_id' => 1, 'email_hash' => '', 'session_key' => 'x'),
			array('user_id' => 0, 'email_hash' => WCCR_Cart_Repository::compute_email_hash('two@example.test'), 'session_key' => 'y'),
		);

		$this->run_cleanup();

		$this->assertSame(array(3, 4), $this->repo->deleted_carts);
	}

	public function test_if_the_followed_cases_cannot_be_read_nothing_is_deleted(): void
	{
		$this->add_user(1, 90);
		$this->add_user(2, 90);
		$this->add_session(1, str_repeat('a', 32), 40);
		$this->repo->tracked_fails = true;

		$this->run_cleanup();

		$this->assertSame(array(), $this->repo->deleted_carts);
		$this->assertSame(array(), $this->repo->deleted_sessions);
		$this->assertSame(array(), $GLOBALS['wccr_test']['audit'] ?? array(), 'Nothing deleted, nothing logged.');
	}

	public function test_followed_guest_sessions_are_excluded_by_key(): void
	{
		$keys = array('a' => str_repeat('a', 32), 'b' => str_repeat('b', 32), 'c' => str_repeat('c', 32));
		$this->add_session(1, $keys['a'], 40);
		$this->add_session(2, $keys['b'], 40);
		$this->add_session(3, $keys['c'], 40);
		$this->repo->tracked = array(array('user_id' => 0, 'email_hash' => '', 'session_key' => strtoupper($keys['b'])));

		$this->run_cleanup();

		$this->assertSame(array($keys['a'], $keys['c']), $this->repo->deleted_sessions);
	}

	public function test_a_numeric_session_key_is_a_customer_and_follows_the_same_exclusion_by_user(): void
	{
		$this->add_session(1, '77', 40);
		$this->add_session(2, '78', 40);
		$this->repo->tracked = array(array('user_id' => 77, 'email_hash' => '', 'session_key' => ''));

		$this->run_cleanup();

		$this->assertSame(array('78'), $this->repo->deleted_sessions);
	}

	public function test_only_sessions_expired_for_more_than_the_days_are_read(): void
	{
		// Condition checked by the fake like the SQL: session_expiry < now - days.
		$this->add_session(1, str_repeat('a', 32), 5);
		$this->add_session(2, str_repeat('b', 32), 29);
		$this->add_session(3, str_repeat('c', 32), 31);

		$this->run_cleanup();

		$this->assertSame(array(str_repeat('c', 32)), $this->repo->deleted_sessions);
	}

	public function test_recovered_and_closed_cases_do_not_protect_a_cart_because_they_are_not_followed(): void
	{
		// The repository only returns active, abandoned and clicked cases (checked against the SQL
		// in WcCartsRepositoryTest); the service deletes whatever is not in that list.
		$this->add_user(5, 90);
		$this->repo->tracked = array();

		$this->run_cleanup();

		$this->assertSame(array(5), $this->repo->deleted_carts);
	}

	public function test_it_works_in_batches_of_200_and_goes_on_until_the_end(): void
	{
		for ($i = 1; $i <= 450; $i++) {
			$this->add_user($i, 90);
		}

		$this->run_cleanup();

		$this->assertCount(450, $this->repo->deleted_carts);
		$this->assertSame(3, count(array_filter($this->repo->log, static fn(string $l): bool => 'users' === $l)), '200 + 200 + 50: the short batch ends it.');
	}

	public function test_the_time_limit_leaves_the_rest_for_the_next_pass(): void
	{
		add_filter('wccr_cleanup_time_limit', static fn() => 0);
		for ($i = 1; $i <= 450; $i++) {
			$this->add_user($i, 90);
		}
		$this->add_session(1, str_repeat('a', 32), 90);

		$this->run_cleanup();

		$this->assertCount(200, $this->repo->deleted_carts);
		$this->assertSame(array(), $this->repo->deleted_sessions, 'Sessions wait for the next pass.');
		$this->assertContains('wccr_wc_carts_cleanup_completed', array_column($GLOBALS['wccr_test']['actions'], 0));
	}

	public function test_it_logs_the_counts_only_when_something_was_deleted(): void
	{
		$this->run_cleanup();
		$this->assertSame(array(), $GLOBALS['wccr_test']['audit']);

		$this->add_user(1, 90);
		$this->add_session(1, str_repeat('a', 32), 90);
		$this->run_cleanup();

		$this->assertSame(array(array('wc_carts_cleanup', 'system', 0, array('users' => 1, 'sessions' => 1, 'days' => 30))), $GLOBALS['wccr_test']['audit']);
	}

	public function test_the_days_are_never_below_the_minimum_even_if_the_setting_is(): void
	{
		$GLOBALS['wccr_test']['settings']['wc_cart_cleanup_days'] = 1;
		$this->add_user(1, 3);
		$this->add_user(2, 8);

		$this->run_cleanup();

		$this->assertSame(array(2), $this->repo->deleted_carts, '1 day is read as 7.');

		$GLOBALS['wccr_test']['settings']['wc_cart_cleanup_days'] = 'abc';
		$this->repo->deleted_carts = array();
		$this->add_user(3, 20);
		$this->run_cleanup();
		$this->assertSame(array(), $this->repo->deleted_carts, 'Invalid is read as 30: 20 days is not enough.');
	}

	public function test_the_new_code_never_mentions_orders_or_customers(): void
	{
		foreach (array('includes/domain/class-wc-cart-cleanup-service.php', 'includes/repositories/class-wc-carts-repository.php') as $file) {
			$code = (string) file_get_contents(dirname(__DIR__, 2) . '/' . $file);
			foreach (array('wc_get_order', 'wc_get_orders', 'shop_order', 'wc_orders', 'wc_order_', '_posts', 'WC_Order', 'WC_Customer', 'wp_delete_user') as $forbidden) {
				$this->assertStringNotContainsString($forbidden, $code, "$file mentions $forbidden");
			}
		}
	}

	public function test_the_task_the_setting_and_the_files_are_wired(): void
	{
		$root = dirname(__DIR__, 2);
		$read = static fn(string $file): string => (string) file_get_contents($root . '/' . $file);

		$this->assertStringContainsString("add_action('wccr_cleanup_wc_carts', array(\$wc_cart_cleanup, 'run'))", $read('includes/class-plugin.php'));
		foreach (array('repositories/class-wc-carts-repository.php', 'domain/class-wc-cart-cleanup-service.php', 'admin/class-order-cleanup-settings.php') as $file) {
			$this->assertStringContainsString("includes/{$file}", $read('woocommerce-cart-recovery.php'), $file);
		}

		$page = $read('includes/admin/class-settings-page.php');
		$this->assertStringContainsString("'wc_cart_cleanup_enabled' => ! empty(\$_POST['wc_cart_cleanup_enabled']) ? 1 : 0", $page);
		$this->assertStringContainsString("\$_POST['wc_cart_cleanup_days']", $page);
		$this->assertStringContainsString("'name'    => 'wc_cart_cleanup_enabled'", $page);
		$this->assertStringContainsString("'name'  => 'wc_cart_cleanup_days'", $page);
		$this->assertStringNotContainsString('would delete', strtolower($page), 'No preview of what would be deleted (P33).');
	}
}
