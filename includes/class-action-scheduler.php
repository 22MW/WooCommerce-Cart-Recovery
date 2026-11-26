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

		$hooks = array_merge( array_keys( self::recurring_hooks() ), self::legacy_hooks(), array( self::SEND_STEP_HOOK ) );
		foreach ( $hooks as $hook ) {
			as_unschedule_all_actions( $hook, null, self::GROUP );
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
		as_schedule_single_action( max( time(), $timestamp ), self::SEND_STEP_HOOK, array( 'cart_id' => $cart_id ), self::GROUP, true );
	}

	/**
	 * Cancel pending email actions for one recovery case.
	 */
	public static function cancel_send( int $cart_id ): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::SEND_STEP_HOOK, array( 'cart_id' => $cart_id ), self::GROUP );
		}
	}

	/**
	 * Delete completed/failed/cancelled plugin actions older than the retention period.
	 *
	 * Action Scheduler keeps finished actions for 30 days by default; the plugin keeps
	 * its own for 7 days so the Scheduled Actions screen does not fill up.
	 */
	public static function purge_finished_actions(): int {
		if ( ! function_exists( 'as_get_scheduled_actions' ) || ! class_exists( 'ActionScheduler' ) ) {
			return 0;
		}

		$days    = max( 1, absint( apply_filters( 'wccr_action_retention_days', 7 ) ) );
		$before  = time() - ( $days * DAY_IN_SECONDS );
		$deleted = 0;

		foreach ( array( 'complete', 'failed', 'canceled' ) as $status ) {
			$ids = as_get_scheduled_actions(
				array(
					'group'        => self::GROUP,
					'status'       => $status,
					'date'         => gmdate( 'Y-m-d H:i:s', $before ),
					'date_compare' => '<',
					'per_page'     => 500,
				),
				'ids'
			);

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
	 * Schedule one recurring action unless an identical one already exists.
	 */
	private static function schedule_recurring_action( string $hook, int $interval ): void {
		if ( self::has_scheduled_action( $hook ) ) {
			return;
		}

		as_schedule_recurring_action( time() + MINUTE_IN_SECONDS, $interval, $hook, array(), self::GROUP, true );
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
