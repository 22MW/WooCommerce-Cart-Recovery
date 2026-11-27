<?php
/**
 * Minimal WordPress / Action Scheduler stand-ins for unit tests (no WordPress loaded).
 *
 * Every call that matters is recorded in $GLOBALS['wccr_test'] so tests can assert on it.
 * Reset it with wccr_test_reset() in setUp().
 */

const MINUTE_IN_SECONDS = 60;
const HOUR_IN_SECONDS   = 3600;
const DAY_IN_SECONDS    = 86400;

function wccr_test_reset(): void
{
	$GLOBALS['wccr_test'] = array(
		'options'          => array(),
		'actions'          => array(),
		'hooks'            => array(),
		'timezone'         => 'UTC',
		'as_ids'           => array(),
		'as_queries'       => array(),
		'as_single'        => array(),
		'as_unschedule'    => array(),
		'as_recurring'     => array(),
		'as_deleted'       => array(),
		'locale'           => null,
		'nocache'          => false,
		'closed'           => array(),
	);
}
wccr_test_reset();

/** Thrown by the wp_die() stub so tests can read the page that would be shown. */
final class WCCR_Test_Wp_Die extends Exception
{
	public function __construct(public string $html, public string $title, public array $args)
	{
		parent::__construct($html);
	}
}

// --- WordPress core ---------------------------------------------------------

function apply_filters(string $hook, $value, ...$args)
{
	return $value;
}

function do_action(string $hook, ...$args): void
{
	$GLOBALS['wccr_test']['actions'][] = array($hook, $args);
}

function add_action(string $hook, $callback, int $priority = 10, int $accepted_args = 1): bool
{
	$GLOBALS['wccr_test']['hooks'][] = array($hook, $callback, $priority, $accepted_args);
	return true;
}

function absint($value): int
{
	return abs((int) $value);
}

function wp_unslash($value)
{
	return is_array($value) ? array_map('wp_unslash', $value) : stripslashes((string) $value);
}

function sanitize_text_field($value): string
{
	return trim(strip_tags((string) $value));
}

function esc_html__(string $text, string $domain = 'default'): string
{
	return htmlspecialchars($text, ENT_QUOTES);
}

function esc_html(string $text): string
{
	return htmlspecialchars($text, ENT_QUOTES);
}

function esc_url(string $url): string
{
	return htmlspecialchars($url, ENT_QUOTES);
}

function home_url(string $path = ''): string
{
	return 'https://shop.test' . $path;
}

function add_query_arg(array $args, string $url): string
{
	return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($args);
}

function wp_salt(string $scheme = 'auth'): string
{
	return 'unit-test-salt';
}

function nocache_headers(): void
{
	$GLOBALS['wccr_test']['nocache'] = true;
}

function get_option(string $name, $default = false)
{
	return $GLOBALS['wccr_test']['options'][$name] ?? $default;
}

function update_option(string $name, $value, $autoload = null): bool
{
	$GLOBALS['wccr_test']['options'][$name] = $value;
	return true;
}

function get_bloginfo(string $show = ''): string
{
	return 'Test shop';
}

function wp_die($message = '', $title = '', $args = array()): void
{
	throw new WCCR_Test_Wp_Die((string) $message, (string) $title, (array) $args);
}

function wp_timezone(): DateTimeZone
{
	return new DateTimeZone($GLOBALS['wccr_test']['timezone']);
}

function wp_next_scheduled(string $hook)
{
	return false;
}

function wp_clear_scheduled_hook(string $hook): int
{
	return 0;
}

// --- Action Scheduler -------------------------------------------------------

function as_get_scheduled_actions(array $query, string $return = 'objects'): array
{
	$GLOBALS['wccr_test']['as_queries'][] = $query;
	return $GLOBALS['wccr_test']['as_ids'];
}

function as_schedule_single_action(int $timestamp, string $hook, array $args = array(), string $group = '', bool $unique = false): int
{
	$GLOBALS['wccr_test']['as_single'][] = compact('timestamp', 'hook', 'args', 'group', 'unique');
	return 1;
}

function as_schedule_recurring_action(int $timestamp, int $interval, string $hook, array $args = array(), string $group = '', bool $unique = false): int
{
	$GLOBALS['wccr_test']['as_recurring'][] = compact('timestamp', 'interval', 'hook', 'group', 'unique');
	return 1;
}

function as_unschedule_all_actions(string $hook, ?array $args = null, string $group = ''): void
{
	$GLOBALS['wccr_test']['as_unschedule'][] = compact('hook', 'args', 'group');
}

function as_has_scheduled_action(string $hook, ?array $args = null, string $group = ''): bool
{
	return false;
}

class ActionScheduler_Store
{
	public const STATUS_PENDING = 'pending';

	public function delete_action(string $action_id): void
	{
		$GLOBALS['wccr_test']['as_deleted'][] = $action_id;
	}
}

class ActionScheduler
{
	public static function store(): ActionScheduler_Store
	{
		return new ActionScheduler_Store();
	}
}

class ActionScheduler_Action
{
	public function __construct(private string $hook) {}

	public function get_hook(): string
	{
		return $this->hook;
	}
}

// --- Plugin collaborators (the real ones need $wpdb / WordPress) -------------

final class WCCR_Plugin_Locale_Switcher
{
	public static function switch_to_locale(string $locale): bool
	{
		$GLOBALS['wccr_test']['locale'] = $locale;
		return true;
	}
}

final class WCCR_Cart_Repository
{
	/** @param array<int, array<string, mixed>> $rows */
	public function __construct(private array $rows = array()) {}

	public function find_by_id(int $id): ?array
	{
		return $this->rows[$id] ?? null;
	}

	public function close_open_cases_by_email_hash(string $email_hash, string $reason): int
	{
		$GLOBALS['wccr_test']['closed'][] = array($email_hash, $reason);
		return 1;
	}
}
