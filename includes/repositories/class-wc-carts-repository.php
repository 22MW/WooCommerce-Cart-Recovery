<?php
defined('ABSPATH') || exit;

/**
 * Reads and deletes the carts WooCommerce keeps by itself: the saved ("persistent") cart of
 * customers with an account and the guest sessions. It only touches `usermeta` (one meta key of
 * the cart) and `woocommerce_sessions`: never orders, customers or other user data.
 *
 * Not final on purpose: the unit tests replace the queries with a fake subclass.
 */
class WCCR_WC_Carts_Repository
{
	/** Meta that holds the last activity of a customer (set by WooCommerce, never written here). */
	public const LAST_ACTIVE_META = 'wc_last_active';

	/** Statuses of the plugin cases that are still being followed. */
	public const TRACKED_STATUSES = array('active', 'abandoned', 'clicked');

	private string $carts_table;
	private string $sessions_table;

	public function __construct()
	{
		global $wpdb;
		$this->carts_table    = $wpdb->prefix . 'wccr_abandoned_carts';
		$this->sessions_table = $wpdb->prefix . 'woocommerce_sessions';
	}

	/**
	 * Meta key of the saved cart of this site (WooCommerce adds the blog ID).
	 */
	public static function persistent_cart_meta_key(): string
	{
		return '_woocommerce_persistent_cart_' . get_current_blog_id();
	}

	/**
	 * One batch of customers who have a saved cart and whose last activity is older than the cutoff.
	 * Customers without `wc_last_active` are not returned: nobody knows when they were last active.
	 *
	 * @param int $cutoff        Unix time: only customers last active before it.
	 * @param int $after_meta_id Cursor: only saved carts with a higher meta ID.
	 * @return array<int, array{meta_id:int,user_id:int,email:string}>
	 */
	public function get_inactive_cart_users(int $cutoff, int $after_meta_id, int $limit): array
	{
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT um.umeta_id, um.user_id, u.user_email
				 FROM {$wpdb->usermeta} um
				 INNER JOIN {$wpdb->usermeta} la ON la.user_id = um.user_id AND la.meta_key = %s
				 LEFT JOIN {$wpdb->users} u ON u.ID = um.user_id
				 WHERE um.meta_key = %s AND um.umeta_id > %d
				   AND CAST(la.meta_value AS UNSIGNED) BETWEEN 1 AND %d
				 ORDER BY um.umeta_id ASC
				 LIMIT %d",
				self::LAST_ACTIVE_META,
				self::persistent_cart_meta_key(),
				$after_meta_id,
				$cutoff,
				$limit
			),
			ARRAY_A
		);

		$users = array();
		foreach ((array) $rows as $row) {
			$users[] = array(
				'meta_id' => (int) $row['umeta_id'],
				'user_id' => (int) $row['user_id'],
				'email'   => (string) ($row['user_email'] ?? ''),
			);
		}

		return $users;
	}

	/**
	 * Last activity of one customer, read from the database (not from the cache) right before
	 * deleting, so a customer who has just come back is not touched. 0 when unknown.
	 */
	public function get_last_active(int $user_id): int
	{
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s",
				$user_id,
				self::LAST_ACTIVE_META
			)
		);
	}

	/**
	 * Delete the saved cart of one customer. Goes through WordPress so caches and hooks run.
	 */
	public function delete_persistent_cart(int $user_id): bool
	{
		return (bool) delete_user_meta($user_id, self::persistent_cart_meta_key());
	}

	/**
	 * One batch of guest sessions that expired before the cutoff.
	 *
	 * @param int $cutoff   Unix time: only sessions whose expiry is before it.
	 * @param int $after_id Cursor: only sessions with a higher ID.
	 * @return array<int, array{id:int,key:string}>
	 */
	public function get_expired_sessions(int $cutoff, int $after_id, int $limit): array
	{
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT session_id, session_key FROM {$this->sessions_table} WHERE session_expiry < %d AND session_id > %d ORDER BY session_id ASC LIMIT %d",
				$cutoff,
				$after_id,
				$limit
			),
			ARRAY_A
		);

		$sessions = array();
		foreach ((array) $rows as $row) {
			$sessions[] = array(
				'id'  => (int) $row['session_id'],
				'key' => (string) $row['session_key'],
			);
		}

		return $sessions;
	}

	/**
	 * Delete sessions by key. The expiry condition is repeated so a session renewed after it was
	 * read (the customer came back) is not deleted.
	 *
	 * @param array<int, string> $keys   Session keys.
	 * @param int                $cutoff Same cutoff the sessions were read with.
	 * @return int Rows deleted.
	 */
	public function delete_expired_sessions(array $keys, int $cutoff): int
	{
		global $wpdb;

		$keys = array_values(array_filter(array_map('strval', $keys), static fn(string $key): bool => '' !== $key));
		if (empty($keys)) {
			return 0;
		}

		$placeholders = implode(',', array_fill(0, count($keys), '%s'));
		$deleted      = (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$this->sessions_table} WHERE session_key IN ({$placeholders}) AND session_expiry < %d",
				...array_merge($keys, array($cutoff))
			)
		);

		if ($deleted > 0 && class_exists('WC_Cache_Helper') && defined('WC_SESSION_CACHE_GROUP')) {
			WC_Cache_Helper::invalidate_cache_group(WC_SESSION_CACHE_GROUP);
		}

		return $deleted;
	}

	/**
	 * Cases the plugin is following (waiting, abandoned, in the email sequence) that match any of
	 * these customers or sessions. Only identifiers are read; the caller crosses them in PHP, so
	 * the different collations of the tables never matter.
	 *
	 * @param array<int, int>    $user_ids     User IDs.
	 * @param array<int, string> $email_hashes SHA-256 hashes of the account emails.
	 * @param array<int, string> $session_keys WooCommerce session keys.
	 * @return array<int, array{user_id:int,email_hash:string,session_key:string}>|null Null when the query
	 *         failed: the caller must not delete anything, because it does not know what is followed.
	 */
	public function get_tracked_cases(array $user_ids, array $email_hashes, array $session_keys): ?array
	{
		global $wpdb;

		$user_ids     = array_values(array_unique(array_filter(array_map('intval', $user_ids))));
		$email_hashes = array_values(array_unique(array_filter(array_map('strval', $email_hashes))));
		$session_keys = array_values(array_unique(array_filter(array_map('strval', $session_keys))));

		$conditions = array();
		$args       = array();
		foreach (array('user_id' => array($user_ids, '%d'), 'email_hash' => array($email_hashes, '%s'), 'session_key' => array($session_keys, '%s')) as $column => $list) {
			if (empty($list[0])) {
				continue;
			}
			$conditions[] = $column . ' IN (' . implode(',', array_fill(0, count($list[0]), $list[1])) . ')';
			$args         = array_merge($args, $list[0]);
		}

		if (empty($conditions)) {
			return array();
		}

		$statuses = "'" . implode("','", self::TRACKED_STATUSES) . "'";
		$rows     = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, email_hash, session_key FROM {$this->carts_table} WHERE status IN ({$statuses}) AND (" . implode(' OR ', $conditions) . ')',
				...$args
			),
			ARRAY_A
		);

		if (! is_array($rows) || '' !== (string) $wpdb->last_error) {
			return null;
		}

		$cases = array();
		foreach ($rows as $row) {
			$cases[] = array(
				'user_id'     => (int) ($row['user_id'] ?? 0),
				'email_hash'  => (string) ($row['email_hash'] ?? ''),
				'session_key' => (string) ($row['session_key'] ?? ''),
			);
		}

		return $cases;
	}
}
