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
const AUTH_KEY          = 'test-auth-key';
const WP_HOME           = 'https://shop.test';

/** Key and store of the license every test starts with (plugin admin open). */
const WCCR_TEST_LICENSE_KEY   = 'AAAAAA-BBBBBB-CCCCCC-DDDDDD';
const WCCR_TEST_LICENSE_STORE = 'c2hvcC5leGFtcGxl'; // base64('shop.example'), without padding.

function wccr_test_reset(): void
{
	$GLOBALS['wccr_test'] = array(
		// Cutoff far in the past so the periodic sync sees the test orders.
		'options'          => array('wccr_sync_orders_since' => 1),
		'site_transients'  => array(),
		'environment'      => 'production',
		'cron'             => array(),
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
		'orders'           => array(),
		'filters'          => array(),
		'hpos'             => true,
		'linked'           => null,
		'upsert_fails'     => false,
		'order_queries'    => array(),
		'products'         => array(),
		'product_queries'  => array(),
		'cart_calls'       => array(),
		'can'              => true,
		'settings_errors'  => array(),
		'current_filter'   => '',
		'log'              => array(),
		'logger_fails'     => false,
		'session'          => array(),
		'transients'       => array(),
		'http'             => null,
		'http_calls'       => array(),
		'batches'          => array(),
		'archived'         => array(),
		'context'          => 'front',
		'locks'            => array(),
		'lock_free'        => true,
		'on_lock'          => null,
		'sent'             => array(),
		'coupons'          => array(),
		'coupon_cache'     => 0,
		'failing_options'  => array(),
		'close_fails'      => false,
		'is_checkout'      => false,
		'endpoint'         => '',
		'blocks_checkout'  => false,
		'scripts'          => array(),
		'localized'        => array(),
		'settings'         => array(),
		'audit'            => array(),
		'user_meta'        => array(),
		'blog_id'          => 1,
		'multisite'        => false,
	);
	// Fake database: records every prepared query and returns what a test sets in 'wpdb'.
	$GLOBALS['wpdb'] = new WCCR_Test_Wpdb();

	// Plugin admin open, as on a licensed site (once the license core is loaded by the bootstrap).
	if (class_exists(\WCCR\Licencia22mw\Licencia::class)) {
		wccr_test_set_license(true);
	}
}

/**
 * The plugin's only license instance, with the real 22MW core and the same configuration as the
 * main file (which is not loaded in the tests). A new instance after each reset.
 */
function wccr_licencia(): \WCCR\Licencia22mw\Licencia
{
	if (! isset($GLOBALS['wccr_test']['licencia'])) {
		$GLOBALS['wccr_test']['licencia'] = new \WCCR\Licencia22mw\Licencia(
			array(
				'prefijo'         => 'wccr',
				'producto_slug'   => WCCR_PRODUCT_SLUG,
				'version'         => WCCR_VERSION,
				'archivo'         => WCCR_PLUGIN_FILE,
				'nombre'          => 'Cart Recovery',
				'capacidad'       => 'manage_woocommerce',
				'claves_publicas' => array('k73s0t5b' => 'ZGVBqbgj5WA41rvLDziEwtSvaJ0VpIybkoaYqtcRdQU='),
			)
		);
	}
	return $GLOBALS['wccr_test']['licencia'];
}

/**
 * Plugin admin open or locked, through the real core and without any store call. Open is the
 * state the core keeps after taking over a valid earlier license (core migration, hash with
 * AUTH_KEY): it opens the admin until the first signed answer. Locked = no key on the site.
 */
function wccr_test_set_license(bool $open, string $key = WCCR_TEST_LICENSE_KEY): void
{
	unset($GLOBALS['wccr_test']['options']['wccr_lic22_estado']);
	$GLOBALS['wccr_test']['licencia'] = null;

	if ($open) {
		wccr_licencia()->migrarDesde(
			array(
				'clave'            => $key,
				'tienda'           => WCCR_TEST_LICENSE_STORE,
				'estado'           => 'activa',
				'fecha_expiracion' => '',
				'hash'             => hash('sha256', 'activa' . $key . AUTH_KEY),
			)
		);
		// Fresh instance (no cached evaluation) and no trace of the migration in the cron log.
		$GLOBALS['wccr_test']['licencia'] = null;
		$GLOBALS['wccr_test']['cron']     = array();
	}
}

/**
 * Minimal $wpdb: prepare() substitutes %d, %s and %i like the real one (without the placeholder
 * escaping), and every query is recorded in $queries. Tests set `rows` (results of get_results,
 * a list of rows or a callable receiving the SQL), `var` (get_var) and `affected` (query).
 */
final class WCCR_Test_Wpdb
{
	public string $prefix     = 'wp_';
	public string $usermeta   = 'wp_usermeta';
	public string $users      = 'wp_users';
	public string $options    = 'wp_options';
	/** @var string[] */
	public array $queries     = array();
	/** @var array|callable|null Null makes get_results() fail like the real one (with last_error set by the test). */
	public $rows              = array();
	public $var               = 0;
	public int $affected      = 0;
	public string $last_error = '';

	public function prepare(string $sql, ...$args): string
	{
		if (1 === count($args) && is_array($args[0])) {
			$args = $args[0];
		}
		$i = 0;
		return (string) preg_replace_callback('/%[dsi]/', function (array $m) use (&$i, $args): string {
			$value = $args[$i++] ?? '';
			return match ($m[0]) {
				'%d'    => (string) (int) $value,
				'%i'    => '`' . $value . '`',
				default => "'" . addslashes((string) $value) . "'",
			};
		}, $sql);
	}

	public function get_results(string $sql, $output = OBJECT): ?array
	{
		$this->queries[] = $sql;
		return is_callable($this->rows) ? ($this->rows)($sql) : $this->rows;
	}

	public function get_var(string $sql)
	{
		$this->queries[] = $sql;
		return is_callable($this->var) ? ($this->var)($sql) : $this->var;
	}

	public function query(string $sql): int
	{
		$this->queries[] = $sql;
		return $this->affected;
	}
}

const OBJECT      = 'OBJECT';
const ARRAY_A     = 'ARRAY_A';
const WC_SESSION_CACHE_GROUP = 'wc_session_id';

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
	foreach ($GLOBALS['wccr_test']['filters'][$hook] ?? array() as $callback) {
		$value = $callback($value, ...$args);
	}
	return $value;
}

function add_filter(string $hook, $callback, int $priority = 10, int $accepted_args = 1): bool
{
	$GLOBALS['wccr_test']['filters'][$hook][] = $callback;
	return true;
}

function remove_filter(string $hook, $callback, int $priority = 10): bool
{
	$key = array_search($callback, $GLOBALS['wccr_test']['filters'][$hook] ?? array(), true);
	if (false === $key) {
		return false;
	}
	unset($GLOBALS['wccr_test']['filters'][$hook][$key]);
	return true;
}

function __return_false(): bool
{
	return false;
}

function do_action(string $hook, ...$args): void
{
	$GLOBALS['wccr_test']['actions'][] = array($hook, $args);
}

function current_filter(): string
{
	return $GLOBALS['wccr_test']['current_filter'];
}

function wc_get_logger(): object
{
	return new class {
		public function error(string $message, array $context = array()): void
		{
			if ($GLOBALS['wccr_test']['logger_fails']) {
				throw new RuntimeException('logger down');
			}
			$GLOBALS['wccr_test']['log'][] = array($message, $context);
		}
	};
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

// 22MW Admin Kit helpers.
function esc_url_raw(string $url): string
{
	return $url;
}

function esc_textarea(string $text): string
{
	return htmlspecialchars($text, ENT_QUOTES);
}

function trailingslashit(string $value): string
{
	return rtrim($value, '/\\') . '/';
}

/** @param array<string, mixed>|string $allowed */
function wp_kses(string $html, $allowed = array()): string
{
	return $html;
}

function esc_attr(string $text): string
{
	return htmlspecialchars($text, ENT_QUOTES);
}

function esc_attr_e(string $text, string $domain = 'default'): void
{
	echo htmlspecialchars($text, ENT_QUOTES);
}

// Pass-through on purpose: tests assert on what the plugin escapes by itself.
function wp_kses_post(string $html): string
{
	return $html;
}

// Enough for ASCII and Spanish headings.
function sanitize_title(string $title): string
{
	$title = strtr(mb_strtolower($title), array('á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n'));
	return trim(preg_replace('/[^a-z0-9]+/', '-', $title), '-');
}

function home_url(string $path = ''): string
{
	return 'https://shop.test' . $path;
}

function get_current_user_id(): int
{
	return 0;
}

function sanitize_key($key): string
{
	return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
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
	if (in_array($name, $GLOBALS['wccr_test']['failing_options'], true)) {
		return false;
	}
	$GLOBALS['wccr_test']['options'][$name] = $value;
	return true;
}

function add_option(string $name, $value = '', $deprecated = '', $autoload = null): bool
{
	if (isset($GLOBALS['wccr_test']['options'][$name])) {
		return false;
	}
	$GLOBALS['wccr_test']['options'][$name] = $value;
	return true;
}

function get_transient(string $name)
{
	return $GLOBALS['wccr_test']['transients'][$name] ?? false;
}

function set_transient(string $name, $value, int $expiration = 0): bool
{
	$GLOBALS['wccr_test']['transients'][$name] = $value;
	return true;
}

/** $GLOBALS['wccr_test']['http'] holds array(code, body); null means the request fails. */
function wp_remote_get(string $url, array $args = array())
{
	$GLOBALS['wccr_test']['http_calls'][] = array($url, $args);
	return $GLOBALS['wccr_test']['http'] ?? new WP_Error();
}

class WP_Error {}

function is_wp_error($thing): bool
{
	return $thing instanceof WP_Error;
}

function wp_remote_retrieve_response_code($response): int
{
	return (int) $response[0];
}

function wp_remote_retrieve_body($response): string
{
	return (string) $response[1];
}

function is_admin(): bool
{
	return in_array($GLOBALS['wccr_test']['context'], array('admin', 'ajax'), true);
}

function wp_doing_ajax(): bool
{
	return 'ajax' === $GLOBALS['wccr_test']['context'];
}

function wp_doing_cron(): bool
{
	return 'cron' === $GLOBALS['wccr_test']['context'];
}

function wp_cache_delete($key, string $group = ''): bool
{
	return true;
}

class WP_Upgrader
{
	public static function create_lock(string $name, ?int $timeout = null): bool
	{
		$GLOBALS['wccr_test']['locks'][] = 'create';
		if ($GLOBALS['wccr_test']['on_lock']) {
			($GLOBALS['wccr_test']['on_lock'])();
		}
		return $GLOBALS['wccr_test']['lock_free'];
	}

	public static function release_lock(string $name): bool
	{
		$GLOBALS['wccr_test']['locks'][] = 'release';
		return true;
	}
}

function delete_transient(string $name): bool
{
	unset($GLOBALS['wccr_test']['transients'][$name]);
	return true;
}

function sanitize_email(string $email): string
{
	return trim($email);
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
	$GLOBALS['wccr_test']['cron'][] = array('clear', $hook);
	return 0;
}

// --- Admin forms ------------------------------------------------------------

function __(string $text, string $domain = 'default'): string
{
	return $text;
}

function _n(string $single, string $plural, int $number, string $domain = 'default'): string
{
	return 1 === $number ? $single : $plural;
}

function esc_html_e(string $text, string $domain = 'default'): void
{
	echo htmlspecialchars($text, ENT_QUOTES);
}

function admin_url(string $path = ''): string
{
	return 'https://shop.test/wp-admin/' . $path;
}

function current_user_can(string $capability): bool
{
	return $GLOBALS['wccr_test']['can'];
}

function wp_verify_nonce(string $nonce, string $action): bool
{
	return 'nonce-' . $action === $nonce;
}

function wp_nonce_field(string $action, string $name = '_wpnonce', bool $referer = true, bool $display = true): string
{
	$field = '<input type="hidden" name="' . $name . '" value="nonce-' . $action . '">';
	if ($display) {
		echo $field;
	}
	return $field;
}

function add_settings_error(string $setting, string $code, string $message, string $type = 'error'): void
{
	$GLOBALS['wccr_test']['settings_errors'][] = array($code, $message, $type);
}

// Same result as WooCommerce's function: number to absint or '', unknown unit to days.
function wc_parse_relative_date_option($raw_value): array
{
	$value           = array_merge(array('number' => '', 'unit' => 'days'), (array) $raw_value);
	$value['number'] = ! empty($value['number']) ? absint($value['number']) : '';
	if (! in_array($value['unit'], array('days', 'weeks', 'months', 'years'), true)) {
		$value['unit'] = 'days';
	}
	return $value;
}

function selected($selected, $current = true, bool $display = true): string
{
	$result = (string) $selected === (string) $current ? " selected='selected'" : '';
	if ($display) {
		echo $result;
	}
	return $result;
}

function checked($checked, $current = true, bool $display = true): string
{
	$result = (string) $checked === (string) $current ? " checked='checked'" : '';
	if ($display) {
		echo $result;
	}
	return $result;
}

function is_multisite(): bool
{
	return $GLOBALS['wccr_test']['multisite'];
}

function get_current_blog_id(): int
{
	return $GLOBALS['wccr_test']['blog_id'];
}

/** User meta by [user_id][key]; deleting returns false when the meta does not exist. */
function delete_user_meta(int $user_id, string $key): bool
{
	if (! isset($GLOBALS['wccr_test']['user_meta'][$user_id][$key])) {
		return false;
	}
	unset($GLOBALS['wccr_test']['user_meta'][$user_id][$key]);
	return true;
}

function wc_get_order_status_name(string $status): string
{
	return ucfirst($status);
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

// --- WooCommerce coupons ----------------------------------------------------

/** $GLOBALS['wccr_test']['coupons'][id] = array('code' => ..., 'usage' => 0, 'status' => 'publish'). */
function wc_get_coupon_id_by_code(string $code): int
{
	foreach ($GLOBALS['wccr_test']['coupons'] as $id => $coupon) {
		if ($coupon['code'] === $code && 'publish' === $coupon['status']) {
			return $id;
		}
	}
	return 0;
}

class WC_Coupon
{
	public function __construct(private int $id = 0) {}

	public function get_usage_count(): int
	{
		return $GLOBALS['wccr_test']['coupons'][$this->id]['usage'];
	}

	public function delete(bool $force_delete = false): bool
	{
		$GLOBALS['wccr_test']['coupons'][$this->id]['status'] = $force_delete ? 'deleted' : 'trash';
		return true;
	}
}

class WC_Cache_Helper
{
	public static function invalidate_cache_group(string $group): void
	{
		++$GLOBALS['wccr_test']['coupon_cache'];
	}
}

// --- WooCommerce orders -----------------------------------------------------

/** In-memory order: records meta writes, saves, modification date bumps and any delete attempt. */
class WC_Order
{
	public array $meta  = array();
	public int $saves   = 0;
	public int $deletes = 0;
	/** Times a meta-only write would have bumped the modification date on HPOS. */
	public int $touches = 0;
	public int $age     = DAY_IN_SECONDS;
	public string $email = '';
	/** Meta actually written to the database (save() or save_meta_data()). */
	public array $stored = array();

	public function __construct(private int $id, private string $status = 'pending') {}

	public function save_meta_data(): void
	{
		$this->stored = $this->meta;
		if (apply_filters('woocommerce_orders_table_datastore_should_save_after_meta_change', true)) {
			++$this->touches;
		}
	}

	public function get_date_created(): DateTime
	{
		return new class('@' . (time() - $this->age)) extends DateTime {
			public function date(string $format): string
			{
				return $this->format($format);
			}
		};
	}

	public function get_customer_id(): int
	{
		return 0;
	}

	public function get_user_id(): int
	{
		return 0;
	}

	public function get_billing_email(): string
	{
		return $this->email;
	}

	public function get_billing_first_name(): string
	{
		return '';
	}

	public function get_billing_last_name(): string
	{
		return '';
	}

	public function get_total(string $context = 'view'): float
	{
		return 10.0;
	}

	public function get_currency(): string
	{
		return 'EUR';
	}

	public function get_id(): int
	{
		return $this->id;
	}

	public function get_status(): string
	{
		return $this->status;
	}

	public function get_meta(string $key, bool $single = true)
	{
		return $this->meta[$key] ?? '';
	}

	public function update_meta_data(string $key, $value): void
	{
		$this->meta[$key] = $value;
	}

	public function save(): int
	{
		++$this->saves;
		$this->stored = $this->meta;
		return $this->id;
	}

	public function delete(bool $force_delete = false): bool
	{
		++$this->deletes;
		return true;
	}
}

/** Only the session is used: get() and __unset(). */
function WC(): object
{
	$session = new class {
		public function get(string $key, $default = null)
		{
			return $GLOBALS['wccr_test']['session'][$key] ?? $default;
		}

		public function __unset($key)
		{
			unset($GLOBALS['wccr_test']['session'][$key]);
		}
	};

	return new class($session) {
		public function __construct(public object $session) {}
	};
}

function wc_get_order($order_id)
{
	return $GLOBALS['wccr_test']['orders'][absint($order_id)] ?? false;
}

/**
 * Reads `date_created` like WooCommerce does (same regex on both storages): numeric values are
 * compared to the second, date strings only by day, and an unparsable date becomes 1970-01-01.
 */
function wccr_test_date_matches(string $spec, int $created): bool
{
	if (! preg_match('/([^.<>]*)(>=|<=|>|<|\.\.\.)([^.<>]+)/', $spec, $parts)) {
		return false;
	}

	$by_day = ! is_numeric($parts[1]) && ! is_numeric($parts[3]);
	$parse  = static fn(string $raw): int => is_numeric($raw) ? (int) $raw : (int) strtotime($raw . ' UTC');
	$value  = $by_day ? intdiv($created, DAY_IN_SECONDS) : $created;
	$bound  = static fn(string $raw): int => $by_day ? intdiv($parse($raw), DAY_IN_SECONDS) : $parse($raw);

	return match ($parts[2]) {
		'>='  => $value >= $bound($parts[3]),
		'<='  => $value <= $bound($parts[3]),
		'>'   => $value > $bound($parts[3]),
		'<'   => $value < $bound($parts[3]),
		'...' => $value >= $bound($parts[1]) && $value <= $bound($parts[3]),
	};
}

/**
 * Honors status, billing email, creation date, meta clauses, order (by order ID) and limit. Like
 * WooCommerce, the posts storage ignores `meta_query` and only applies what the CPT data store
 * filter adds.
 */
function wc_get_orders(array $query): array
{
	$GLOBALS['wccr_test']['order_queries'][] = $query;

	if ($GLOBALS['wccr_test']['hpos']) {
		$clauses = $query['meta_query'] ?? array();
	} else {
		$wp_args = apply_filters('woocommerce_order_data_store_cpt_get_orders_query', array('meta_query' => array()), $query);
		$clauses = $wp_args['meta_query'];
	}

	$orders = array_filter(
		$GLOBALS['wccr_test']['orders'],
		static fn(WC_Order $order): bool => (! isset($query['status']) || in_array($order->get_status(), (array) $query['status'], true))
			&& (! isset($query['billing_email']) || $order->email === $query['billing_email'])
			&& (! isset($query['date_created']) || wccr_test_date_matches($query['date_created'], $order->get_date_created()->getTimestamp()))
	);
	'DESC' === ($query['order'] ?? 'DESC') ? krsort($orders) : ksort($orders);

	foreach ($clauses as $clause) {
		$orders = array_filter(
			$orders,
			static fn(WC_Order $order): bool => isset($order->meta[$clause['key']]) === ('EXISTS' === $clause['compare'])
		);
	}

	return array_slice(array_keys($orders), 0, $query['limit'] ?? null);
}

class WC_Product
{
	public function __construct(private int $id, private string $name, public string $description = '') {}

	public function get_id(): int
	{
		return $this->id;
	}

	public function get_name(): string
	{
		return $this->name;
	}
}

/**
 * Like WooCommerce, the text search is `s`, in the name and the description unless `search_columns`
 * says otherwise; any other search argument is ignored. Sorted by title.
 */
function wc_get_products(array $query): array
{
	$GLOBALS['wccr_test']['product_queries'][] = $query;

	$term     = (string) ($query['s'] ?? '');
	$columns  = $query['search_columns'] ?? array('post_title', 'post_content');
	$products = array_filter(
		$GLOBALS['wccr_test']['products'],
		static fn(WC_Product $product): bool => '' === $term
			|| (in_array('post_title', $columns, true) && false !== stripos($product->get_name(), $term))
			|| (in_array('post_content', $columns, true) && false !== stripos($product->description, $term))
	);
	usort($products, static fn(WC_Product $a, WC_Product $b): int => strcasecmp($a->get_name(), $b->get_name()));

	return array_slice($products, 0, $query['limit'] ?? null);
}

function wp_json_encode($data)
{
	return json_encode($data);
}

final class WCCR_Order_Snapshot_Builder
{
	/** @return array<int, array<string, mixed>> */
	public static function from_order(WC_Order $order): array
	{
		return array(array('product_id' => 1, 'quantity' => 1));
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

	public static function restore_previous_locale(): void {}
}

final class WCCR_Cart_Repository
{
	/** @param array<int, array<string, mixed>> $rows */
	public function __construct(private array $rows = array()) {}

	public function find_by_id(int $id): ?array
	{
		return $this->rows[$id] ?? null;
	}

	public static function compute_email_hash(?string $email): string
	{
		return hash('sha256', strtolower((string) $email));
	}

	public function close_open_cases_by_email_hash(string $email_hash, string $reason): int
	{
		if ($GLOBALS['wccr_test']['close_fails']) {
			throw new RuntimeException('cannot close');
		}
		$GLOBALS['wccr_test']['closed'][] = array($email_hash, $reason);
		return 1;
	}

	/** @return array<int, array<string, mixed>> */
	public function get_rows_older_than(int $days, int $limit): array
	{
		$GLOBALS['wccr_test']['batches'][] = $limit;
		return array_slice(array_values($this->rows), 0, $limit);
	}

	public function delete_rows_without_email(): int
	{
		return 0;
	}

	public function delete_historical_duplicates(): int
	{
		return 0;
	}

	public function delete_by_id(int $id): void
	{
		$GLOBALS['wccr_test']['cart_calls'][] = array('delete_by_id', $id);
		unset($this->rows[$id]);
	}

	public function has_linked_order_row(int $order_id): bool
	{
		$GLOBALS['wccr_test']['cart_calls'][] = array('has_linked_order_row', $order_id);
		// null: every order already has a row; array: only the listed order IDs have one.
		$linked = $GLOBALS['wccr_test']['linked'];
		return null === $linked || in_array($order_id, $linked, true);
	}

	/** @return array<int, array<string, mixed>> */
	public function find_all_by_email(string $email): array
	{
		return array_values($this->rows);
	}

	public function has_open_recovery_row_for_email(string $email): bool
	{
		return false;
	}

	public function find_by_linked_order_id(int $order_id): ?array
	{
		foreach ($this->rows as $row) {
			if (absint($row['linked_order_id'] ?? 0) === $order_id) {
				return $row;
			}
		}
		return null;
	}

	public function mark_recovered_order(int $id, int $order_id, ?float $recovered_total = null): void
	{
		$GLOBALS['wccr_test']['cart_calls'][] = array('mark_recovered_order', $id, $order_id);
		if (isset($this->rows[$id])) {
			$this->rows[$id]['status']             = 'recovered';
			$this->rows[$id]['recovered_order_id'] = $order_id;
		}
	}

	/** @return array<int, array<string, mixed>> */
	public function find_open_cases_for_customer(string $email, int $user_id): array
	{
		return array();
	}

	public function upsert_unpaid_order(int $order_id, ...$args): string
	{
		$GLOBALS['wccr_test']['cart_calls'][] = array('upsert_unpaid_order', $order_id);
		if (! $GLOBALS['wccr_test']['upsert_fails'] && is_array($GLOBALS['wccr_test']['linked'])) {
			$GLOBALS['wccr_test']['linked'][] = $order_id;
		}
		return 'imported';
	}
}

final class WCCR_Email_Log_Repository
{
	public function count_sent_for_cart(int $cart_id): int
	{
		return 0;
	}

	public function delete_for_cart(int $cart_id): void {}

	/** @return int[] */
	public function get_sent_steps_for_cart(int $cart_id): array
	{
		return array_keys($GLOBALS['wccr_test']['sent'][$cart_id] ?? array());
	}

	public function get_last_sent_at_for_cart(int $cart_id): int
	{
		return empty($GLOBALS['wccr_test']['sent'][$cart_id]) ? 0 : max($GLOBALS['wccr_test']['sent'][$cart_id]);
	}

	public function delete_old_failed_rows(int $days): int
	{
		return 0;
	}
}

final class WCCR_Stats_Repository
{
	public function archive_cart_metrics(array $cart, int $emails_sent): void {}

	public function archive_batch(array $carts, int $emails_sent): void
	{
		$GLOBALS['wccr_test']['archived'][] = count($carts);
	}
}

// A test that needs the real class (see tests/fixtures/installer-real-settings.php) loads it before
// this file; every other test gets this stand-in, which does not need WordPress.
if (! class_exists('WCCR_Settings_Repository', false)) {
final class WCCR_Settings_Repository
{
	/** @return array<string, mixed> */
	public function get(): array
	{
		return array_merge(array('cleanup_days' => 90, 'abandon_after_minutes' => 60), $GLOBALS['wccr_test']['settings']);
	}

	/** Same shape as the real defaults for the keys the tests care about (the real class needs WordPress). */
	public static function default_settings(): array
	{
		return array('cleanup_days' => 90, 'wc_cart_cleanup_enabled' => 0, 'wc_cart_cleanup_days' => 30);
	}

	public static function new_install_settings(): array
	{
		return array_merge(self::default_settings(), array('wc_cart_cleanup_enabled' => 1));
	}
}
}

final class WCCR_Audit_Logger
{
	public function log(string $action, string $object_type, int $object_id, array $extra = array()): void
	{
		$GLOBALS['wccr_test']['audit'][] = array($action, $object_type, $object_id, $extra);
	}

	public function delete_older_than(int $days): int
	{
		return 0;
	}
}

final class WCCR_Locale_Resolver_Manager
{
	public function resolve_locale(?int $user_id): string
	{
		return 'en_US';
	}
}

final class WCCR_Exclusion_Service
{
	public function payload_is_excluded(array $items): bool
	{
		return false;
	}
}

// --- Checkout capture assets ------------------------------------------------

const WCCR_PLUGIN_URL = 'https://example.test/plugin/';
const WCCR_VERSION    = '0.0.0-test';
define('WCCR_PLUGIN_DIR', dirname(__DIR__, 2) . '/');

function is_checkout(): bool
{
	return $GLOBALS['wccr_test']['is_checkout'];
}

function is_wc_endpoint_url(string $endpoint): bool
{
	return $GLOBALS['wccr_test']['endpoint'] === $endpoint;
}

function wc_get_page_id(string $page): int
{
	return 10;
}

function has_block(string $block, $post = null): bool
{
	return $GLOBALS['wccr_test']['blocks_checkout'];
}

function wp_create_nonce(string $action): string
{
	return 'nonce-' . $action;
}

// Like WordPress: the first registration of a handle wins.
function wp_enqueue_script(string $handle, string $src = '', array $deps = array(), $ver = false, $in_footer = false): void
{
	$GLOBALS['wccr_test']['scripts'][$handle] ??= array('src' => $src, 'in_footer' => $in_footer);
}

function wp_localize_script(string $handle, string $name, array $data): bool
{
	$GLOBALS['wccr_test']['localized'][$handle] = array($name, $data);
	return true;
}

// --- License client ---------------------------------------------------------

const WCCR_PRODUCT_SLUG = 'woocommerce-cart-recovery';
const WCCR_PLUGIN_FILE  = '/var/www/wp-content/plugins/woocommerce-cart-recovery/woocommerce-cart-recovery.php';

function wp_parse_url(string $url, int $component = -1)
{
	return parse_url($url, $component);
}

/** Same convention as wp_remote_get(): $GLOBALS['wccr_test']['http'] = array(code, body), null fails. */
function wp_safe_remote_post(string $url, array $args = array())
{
	$GLOBALS['wccr_test']['http_calls'][] = array($url, $args);
	return $GLOBALS['wccr_test']['http'] ?? new WP_Error();
}

function wp_get_environment_type(): string
{
	return $GLOBALS['wccr_test']['environment'];
}

function delete_option(string $name): bool
{
	unset($GLOBALS['wccr_test']['options'][$name]);
	return true;
}

function delete_site_transient(string $name): bool
{
	$GLOBALS['wccr_test']['site_transients'][$name] = 'deleted';
	return true;
}

function wp_schedule_event(int $timestamp, string $recurrence, string $hook): bool
{
	$GLOBALS['wccr_test']['cron'][] = array('event', $hook, $recurrence);
	return true;
}

function wp_schedule_single_event(int $timestamp, string $hook): bool
{
	$GLOBALS['wccr_test']['cron'][] = array('single', $hook, $timestamp - time());
	return true;
}

function plugin_basename(string $file): string
{
	return basename(dirname($file)) . '/' . basename($file);
}

function wpautop(string $text): string
{
	return '<p>' . $text . '</p>';
}

function date_i18n(string $format, int $timestamp): string
{
	return gmdate('Y-m-d', $timestamp);
}

/** Set $GLOBALS['wccr_test']['screen'] to the screen id of the request. */
function get_current_screen(): ?object
{
	return isset($GLOBALS['wccr_test']['screen']) ? (object) array('id' => $GLOBALS['wccr_test']['screen']) : null;
}

/** Like WordPress: JSON and stop. The stub throws so tests can read the answer. */
/** @param mixed $data */
function wp_send_json_success($data = null, ?int $status_code = null): void
{
	throw new WCCR_Test_Json_Exit(array('success' => true, 'data' => $data), (int) ($status_code ?? 200));
}

/**
 * Like WordPress: checks $_REQUEST[$query_arg] (or _ajax_nonce / _wpnonce) and stops with 403 when it is wrong.
 *
 * @param string|false $query_arg
 */
function check_ajax_referer(string $action, $query_arg = false): int
{
	$nonce = false !== $query_arg ? ($_REQUEST[$query_arg] ?? '') : ($_REQUEST['_ajax_nonce'] ?? ($_REQUEST['_wpnonce'] ?? ''));
	if (! wp_verify_nonce((string) $nonce, $action)) {
		throw new WCCR_Test_Json_Exit(array('success' => false, 'data' => -1), 403);
	}
	return 1;
}

function wp_send_json_error($data = null, ?int $status_code = null): void
{
	throw new WCCR_Test_Json_Exit(array('success' => false, 'data' => $data), (int) $status_code);
}

final class WCCR_Test_Json_Exit extends Exception
{
	public function __construct(public array $payload, public int $status)
	{
		parent::__construct('json');
	}
}

function wp_date(string $format): string
{
	return gmdate($format);
}

function determine_locale(): string
{
	return 'en_US';
}

function settings_errors(string $setting = ''): void {}

function has_action(string $hook, $callback = false): bool
{
	return false;
}
