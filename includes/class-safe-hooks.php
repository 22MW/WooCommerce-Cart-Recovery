<?php
defined('ABSPATH') || exit;

/**
 * Safety net for the callbacks that run inside the shop (cart, checkout, payment, public links):
 * a failure is logged (WooCommerce > Status > Logs, source `wccr`) and the request goes on.
 */
final class WCCR_Safe_Hooks
{
	/** @var array<string, Closure> */
	private static array $wrapped = array();

	/**
	 * Protected version of a callback. The same callback always gets the same closure, so the hook
	 * can still be removed with remove_action($hook, WCCR_Safe_Hooks::wrap($callback), $priority).
	 */
	public static function wrap(callable $callback): Closure
	{
		$key = self::key($callback);

		if (! isset(self::$wrapped[$key])) {
			self::$wrapped[$key] = static function (...$args) use ($callback) {
				try {
					return $callback(...$args);
				} catch (Throwable $error) {
					self::log($error);
					// A filter must get its original value back; actions ignore the return.
					return $args[0] ?? null;
				}
			};
		}

		return self::$wrapped[$key];
	}

	private static function key(callable $callback): string
	{
		if (is_array($callback)) {
			$target = is_object($callback[0]) ? '#' . spl_object_id($callback[0]) : (string) $callback[0];
			return $target . '::' . $callback[1];
		}

		return is_object($callback) ? '#' . spl_object_id($callback) : (string) $callback;
	}

	/**
	 * Record a failure in the WooCommerce log. Logging must never break the request either.
	 */
	public static function log(Throwable $error): void
	{
		try {
			$message = sprintf(
				'%s on hook "%s": %s (%s:%d)',
				get_class($error),
				(string) current_filter(),
				$error->getMessage(),
				$error->getFile(),
				$error->getLine()
			);
			wc_get_logger()->error($message, array('source' => 'wccr'));
		} catch (Throwable $logger_error) {
			error_log('WCCR: ' . get_class($error) . ': ' . $error->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
