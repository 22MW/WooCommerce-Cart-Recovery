<?php
defined('ABSPATH') || exit;

/**
 * Daily cleanup of the carts WooCommerce keeps by itself: the saved cart of customers with an
 * account who have not been active for X days, and the guest sessions that expired more than X
 * days ago.
 *
 * Never touched: the carts the plugin follows (waiting, abandoned or in the email sequence: the
 * plugin keeps its own copy and recovers from it), orders, customers and any other user data.
 * Customers without a last-activity date are skipped. Each pass works in batches within a time
 * limit and leaves the rest for the next one.
 */
final class WCCR_WC_Cart_Cleanup_Service
{
	public const BATCH_SIZE = 200;

	/** Seconds spent deleting before leaving the rest for the next run (filter `wccr_cleanup_time_limit`). */
	private const TIME_LIMIT = 20;

	public function __construct(
		private WCCR_WC_Carts_Repository $carts_repository,
		private WCCR_Settings_Repository $settings_repository,
		private WCCR_Audit_Logger $audit_logger
	) {}

	/**
	 * Run the scheduled cleanup. Does nothing when the setting is off.
	 */
	public function run(): void
	{
		$settings = $this->settings_repository->get();

		// Filter to turn it off from code without touching the saved setting.
		if (! apply_filters('wccr_wc_cart_cleanup_enabled', ! empty($settings['wc_cart_cleanup_enabled']))) {
			return;
		}

		$days   = WCCR_Settings_Limits::wc_cart_days($settings['wc_cart_cleanup_days'] ?? 0);
		$cutoff = time() - ($days * DAY_IN_SECONDS);
		if ($cutoff < 1) {
			return;
		}

		$deadline = microtime(true) + (float) apply_filters('wccr_cleanup_time_limit', self::TIME_LIMIT);
		$users    = $this->clear_customer_carts($cutoff, $deadline);
		$sessions = microtime(true) < $deadline ? $this->delete_guest_sessions($cutoff, $deadline) : 0;

		// Nothing deleted, nothing logged: this runs every day.
		if ($users + $sessions > 0) {
			$this->audit_logger->log('wc_carts_cleanup', 'system', 0, array('users' => $users, 'sessions' => $sessions, 'days' => $days));
		}

		do_action('wccr_wc_carts_cleanup_completed', $days, $users, $sessions);
	}

	/**
	 * Empty the saved cart of customers inactive since the cutoff, unless the plugin follows them.
	 *
	 * @return int Saved carts deleted.
	 */
	private function clear_customer_carts(int $cutoff, float $deadline): int
	{
		$deleted = 0;
		$after   = 0;

		do {
			$batch = $this->carts_repository->get_inactive_cart_users($cutoff, $after, self::BATCH_SIZE);
			if (empty($batch)) {
				break;
			}

			$after = (int) end($batch)['meta_id'];
			$cases = $this->carts_repository->get_tracked_cases(
				array_column($batch, 'user_id'),
				array_map(static fn(array $user): string => WCCR_Cart_Repository::compute_email_hash($user['email']), $batch),
				array()
			);
			if (null === $cases) {
				// Unknown which carts the plugin follows: delete nothing in this pass.
				break;
			}
			$tracked = $this->tracked_identifiers($cases);

			foreach ($batch as $user) {
				$hash = WCCR_Cart_Repository::compute_email_hash($user['email']);
				if (isset($tracked['users'][$user['user_id']]) || ('' !== $hash && isset($tracked['hashes'][$hash]))) {
					continue;
				}

				// The customer may have come back since the batch was read: ask the database again.
				$last_active = $this->carts_repository->get_last_active($user['user_id']);
				if ($last_active < 1 || $last_active >= $cutoff) {
					continue;
				}

				if ($this->carts_repository->delete_persistent_cart($user['user_id'])) {
					++$deleted;
				}
			}
		} while (self::BATCH_SIZE === count($batch) && microtime(true) < $deadline);

		return $deleted;
	}

	/**
	 * Delete the sessions that expired before the cutoff, unless the plugin follows them.
	 *
	 * @return int Sessions deleted.
	 */
	private function delete_guest_sessions(int $cutoff, float $deadline): int
	{
		$deleted = 0;
		$after   = 0;

		do {
			$batch = $this->carts_repository->get_expired_sessions($cutoff, $after, self::BATCH_SIZE);
			if (empty($batch)) {
				break;
			}

			$after   = (int) end($batch)['id'];
			$keys    = array_column($batch, 'key');
			$numeric = array_map('intval', array_filter($keys, 'ctype_digit'));
			$cases   = $this->carts_repository->get_tracked_cases($numeric, array(), $keys);
			if (null === $cases) {
				// Unknown which sessions the plugin follows: delete nothing in this pass.
				break;
			}
			$tracked = $this->tracked_identifiers($cases);

			$free = array();
			foreach ($keys as $key) {
				// A numeric key is the session of a customer with an account: same exclusion by user.
				$followed = isset($tracked['sessions'][strtolower($key)]) || (ctype_digit($key) && isset($tracked['users'][(int) $key]));
				if (! $followed) {
					$free[] = $key;
				}
			}

			$deleted += $this->carts_repository->delete_expired_sessions($free, $cutoff);
		} while (self::BATCH_SIZE === count($batch) && microtime(true) < $deadline);

		return $deleted;
	}

	/**
	 * Index the identifiers of the followed cases for quick lookups (hashes and keys lowercase).
	 *
	 * @param array<int, array{user_id:int,email_hash:string,session_key:string}> $cases Followed cases.
	 * @return array{users:array<int,true>,hashes:array<string,true>,sessions:array<string,true>}
	 */
	private function tracked_identifiers(array $cases): array
	{
		$index = array('users' => array(), 'hashes' => array(), 'sessions' => array());

		foreach ($cases as $case) {
			if ((int) $case['user_id'] > 0) {
				$index['users'][(int) $case['user_id']] = true;
			}
			if ('' !== (string) $case['email_hash']) {
				$index['hashes'][strtolower((string) $case['email_hash'])] = true;
			}
			if ('' !== (string) $case['session_key']) {
				$index['sessions'][strtolower((string) $case['session_key'])] = true;
			}
		}

		return $index;
	}
}
