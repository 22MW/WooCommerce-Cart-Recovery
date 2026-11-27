<?php
defined( 'ABSPATH' ) || exit;

/**
 * Register and maintain plugin actions in WooCommerce Action Scheduler.
 *
 * v0.2.1: only two light recurring jobs remain (detector every 15 minutes, cleanup daily).
 * Every recovery email is its own single action (`wccr_send_step`) scheduled at its exact time.
 */
final class WCCR_Action_Scheduler {
	public const GROUP          = 'wccr';
	public const SEND_STEP_HOOK = 'wccr_send_step';

	/**
	 * Recurring hooks and their default interval in seconds.
	 *
	 * @return array<string, int>
	 */
	public static function recurring_hooks(): array {
		return array(
			'wccr_detect_abandoned_carts' => (int) apply_filters( 'wccr_detect_interval', 15 * MINUTE_IN_SECONDS ),
			'wccr_sync_unpaid_orders'     => (int) apply_filters( 'wccr_sync_unpaid_interval', 15 * MINUTE_IN_SECONDS ),
			'wccr_cleanup_old_data'       => DAY_IN_SECONDS,
		);
	}

	/**
	 * Hooks used by older versions that must be removed on upgrade/uninstall.
	 *
	 * @return string[]
	 */
	public static function legacy_hooks(): array {
		return array( 'wccr_process_recovery_queue' );
	}

	/**
	 * Register all recurring actions used by the plugin.
	 */
	public static function ensure_recurring_actions(): void {
		self::clear_legacy_wp_cron();

		if ( ! self::is_available() ) {
			return;
		}

		foreach ( self::recurring_hooks() as $hook => $interval ) {
			self::schedule_recurring_action( $hook, max( MINUTE_IN_SECONDS, $interval ) );
		}
	}

	/**
	 * Remove every action owned by the plugin (recurring, single and legacy).
	 */
	public static function unschedule_all_actions(): void {
		self::clear_legacy_wp_cron();

		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}

		// [TF 2026-11-27] Borrar (no cancelar) las pendientes y no dejar filas terminadas.
		$hooks = array_merge( array_keys( self::recurring_hooks() ), self::legacy_hooks(), array( self::SEND_STEP_HOOK ) );
		foreach ( $hooks as $hook ) {
			self::delete_pending( $hook, null );
		}
		self::purge_finished_actions( 0 );
	}

	/**
	 * [TF 2026-11-27] Delete pending actions of a hook (optionally only those with these args)
	 * instead of cancelling them, so no "canceled" rows are left behind.
	 *
	 * @param array<string, mixed>|null $args Exact args, or null for any args.
	 */
	private static function delete_pending( string $hook, ?array $args ): void {
		if ( ! function_exists( 'as_get_scheduled_actions' ) || ! class_exists( 'ActionScheduler' ) ) {
			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( $hook, $args, self::GROUP );
			}
			return;
		}

		$query = array(
			'hook'     => $hook,
			'group'    => self::GROUP,
			'status'   => ActionScheduler_Store::STATUS_PENDING,
			'per_page' => -1,
		);
		if ( null !== $args ) {
			$query['args'] = $args;
		}

		foreach ( (array) as_get_scheduled_actions( $query, 'ids' ) as $action_id ) {
			try {
				ActionScheduler::store()->delete_action( (string) $action_id );
			} catch ( Throwable $e ) {
				as_unschedule_all_actions( $hook, $args, self::GROUP );
			}
		}
	}

	/**
	 * Schedule the next email action for one recovery case, replacing any previous one.
	 */
	public static function schedule_send( int $cart_id, int $timestamp ): void {
		if ( ! self::is_available() ) {
			return;
		}

		self::cancel_send( $cart_id );
		as_schedule_single_action( max( time(), $timestamp ), self::SEND_STEP_HOOK, array( 'cart_id' => $cart_id ), self::GROUP, false );
	}

	/**
	 * Cancel pending email actions for one recovery case.
	 */
	public static function cancel_send( int $cart_id ): void {
		// [TF 2026-11-27] Borrar en vez de cancelar.
		self::delete_pending( self::SEND_STEP_HOOK, array( 'cart_id' => $cart_id ) );
	}

	/**
	 * Delete completed/failed/cancelled plugin actions older than the retention period.
	 *
	 * Action Scheduler keeps finished actions for 30 days by default; the plugin deletes
	 * its own right away (retention 0 days, filter `wccr_action_retention_days`).
	 *
	 * @param int|string|null $days Retention in days; null (or a non-numeric hook argument) uses the filter.
	 */
	public static function purge_finished_actions( $days = null ): int {
		if ( ! function_exists( 'as_get_scheduled_actions' ) || ! class_exists( 'ActionScheduler' ) ) {
			return 0;
		}

		// [TF 2026-11-27] Por defecto 0 días: se borran todas las terminadas de una vez.
		$days    = is_numeric( $days ) ? absint( $days ) : absint( apply_filters( 'wccr_action_retention_days', 0 ) );
		$deleted = 0;

		foreach ( array( 'complete', 'failed', 'canceled' ) as $status ) {
			$query = array(
				'group'    => self::GROUP,
				'status'   => $status,
				'per_page' => 500,
			);
			if ( $days > 0 ) {
				$query['date']         = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
				$query['date_compare'] = '<';
			}
			$ids = as_get_scheduled_actions( $query, 'ids' );

			foreach ( (array) $ids as $action_id ) {
				try {
					ActionScheduler::store()->delete_action( (string) $action_id );
					++$deleted;
				} catch ( Throwable $e ) {
					continue;
				}
			}
		}

		return $deleted;
	}

	/**
	 * [TF 2026-11-27] IDs of email actions running in this request, to delete them once completed.
	 *
	 * @var array<int, bool>
	 */
	private static array $running_send_ids = array();

	/**
	 * [TF 2026-11-27] Hooks that delete finished plugin actions right away.
	 *
	 * - Email actions (single): deleted the moment Action Scheduler marks them complete.
	 * - Recurring actions: they cannot be deleted on completion (Action Scheduler reads their
	 *   status afterwards to schedule the next run), so every detector run first deletes all
	 *   finished plugin actions. At most one finished row per recurring hook is ever left.
	 */
	public static function register_cleanup_hooks(): void {
		add_action( 'action_scheduler_after_execute', array( self::class, 'remember_send_step' ), 10, 2 );
		add_action( 'action_scheduler_completed_action', array( self::class, 'delete_completed_send_step' ), 100, 1 );
		add_action( 'wccr_detect_abandoned_carts', array( self::class, 'purge_finished_now' ), 1 );
	}

	/**
	 * [TF 2026-11-27] Remember an email action that has just run (no extra query).
	 *
	 * @param int|string $action_id Action ID.
	 * @param mixed      $action    Action object.
	 */
	public static function remember_send_step( $action_id, $action = null ): void {
		if ( $action instanceof ActionScheduler_Action && self::SEND_STEP_HOOK === $action->get_hook() ) {
			self::$running_send_ids[ (int) $action_id ] = true;
		}
	}

	/**
	 * [TF 2026-11-27] Delete an email action (and its logs) as soon as it is marked complete.
	 *
	 * @param int|string $action_id Action ID.
	 */
	public static function delete_completed_send_step( $action_id ): void {
		$action_id = (int) $action_id;
		if ( empty( self::$running_send_ids[ $action_id ] ) ) {
			return;
		}

		unset( self::$running_send_ids[ $action_id ] );
		try {
			ActionScheduler::store()->delete_action( (string) $action_id );
		} catch ( Throwable $e ) {
			return;
		}
	}

	/**
	 * [TF 2026-11-27] Delete every finished plugin action now (complete, failed, canceled).
	 */
	public static function purge_finished_now(): void {
		self::purge_finished_actions( 0 );
	}

	/**
	 * [TF 2026-11-27] First run of each recurring action, staggered so they never coincide:
	 * detector at +1 min, unpaid-order sync at +8 min, daily cleanup at 03:00 site time.
	 */
	private static function first_run( string $hook ): int {
		if ( 'wccr_sync_unpaid_orders' === $hook ) {
			return time() + 8 * MINUTE_IN_SECONDS;
		}

		if ( 'wccr_cleanup_old_data' === $hook ) {
			try {
				return ( new DateTimeImmutable( 'tomorrow 03:00', wp_timezone() ) )->getTimestamp();
			} catch ( Exception $e ) {
				return time() + HOUR_IN_SECONDS;
			}
		}

		return time() + MINUTE_IN_SECONDS;
	}

	/**
	 * Schedule one recurring action unless an identical one already exists.
	 */
	private static function schedule_recurring_action( string $hook, int $interval ): void {
		if ( self::has_scheduled_action( $hook ) ) {
			return;
		}

		as_schedule_recurring_action( self::first_run( $hook ), $interval, $hook, array(), self::GROUP, true );
	}

	/**
	 * Check whether an action already exists for the given hook.
	 */
	private static function has_scheduled_action( string $hook ): bool {
		if ( function_exists( 'as_has_scheduled_action' ) ) {
			return (bool) as_has_scheduled_action( $hook, array(), self::GROUP );
		}

		if ( function_exists( 'as_next_scheduled_action' ) ) {
			return false !== as_next_scheduled_action( $hook, array(), self::GROUP );
		}

		return false;
	}

	/**
	 * Clear the old WordPress cron hooks replaced by Action Scheduler.
	 */
	private static function clear_legacy_wp_cron(): void {
		foreach ( array( 'wccr_detect_abandoned_carts', 'wccr_sync_unpaid_orders', 'wccr_process_recovery_queue', 'wccr_cleanup_old_data' ) as $hook ) {
			if ( wp_next_scheduled( $hook ) ) {
				wp_clear_scheduled_hook( $hook );
			}
		}
	}

	/**
	 * Check whether WooCommerce Action Scheduler is available.
	 */
	public static function is_available(): bool {
		return function_exists( 'as_schedule_recurring_action' )
			&& function_exists( 'as_schedule_single_action' )
			&& function_exists( 'as_unschedule_all_actions' );
	}
}
