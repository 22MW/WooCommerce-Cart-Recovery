<?php

use PHPUnit\Framework\TestCase;
use WCCR\Licencia22mw\Estado;
use WCCR\Licencia22mw\Licencia;
use WCCR\Licencia22mw\Textos;

require_once dirname(__DIR__, 2) . '/includes/admin/class-abandoned-carts-page.php';

/**
 * 22MW license (shared core 1.1.0) in Cart Recovery: the core copy and its boot, the gates of the
 * plugin admin, the license tab and the admin notice. The core logic itself (signatures, states,
 * updates, package signature) is covered by the core's own tests.
 */
final class LicenseTest extends TestCase
{
	private const ROOT = __DIR__ . '/../..';

	protected function setUp(): void
	{
		wccr_test_reset();
		$_GET  = array();
		$_POST = array();
		$_SERVER['REQUEST_METHOD'] = 'POST';
	}

	private static function read(string $path): string
	{
		return (string) file_get_contents(self::ROOT . '/' . $path);
	}

	/**
	 * Every PHP, JS and CSS file the plugin ships, as path => content.
	 *
	 * @return array<string, string>
	 */
	private static function shipped_sources(): array
	{
		$files = array('woocommerce-cart-recovery.php', 'uninstall.php', 'readme.txt');
		foreach (array('includes', 'assets', 'templates') as $dir) {
			$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::ROOT . '/' . $dir, FilesystemIterator::SKIP_DOTS));
			foreach ($iterator as $file) {
				if (in_array($file->getExtension(), array('php', 'js', 'css'), true)) {
					$files[] = substr($file->getPathname(), strlen(self::ROOT) + 1);
				}
			}
		}

		$sources = array();
		foreach ($files as $file) {
			$sources[$file] = self::read($file);
		}
		return $sources;
	}

	private static function locked_with_key(): void
	{
		$state         = new Estado();
		$state->clave  = WCCR_TEST_LICENSE_KEY;
		$state->tienda = WCCR_TEST_LICENSE_STORE;
		wccr_test_set_license(false);
		$GLOBALS['wccr_test']['options']['wccr_lic22_estado'] = $state->aArray();
	}

	private function render_tab(): string
	{
		ob_start();
		(new WCCR_License_Page(wccr_licencia()))->render_content();
		return (string) ob_get_clean();
	}

	private function render_notice(string $screen): string
	{
		$GLOBALS['wccr_test']['screen'] = $screen;
		ob_start();
		(new WCCR_License_Page(wccr_licencia()))->maybe_render_notice();
		return (string) ob_get_clean();
	}

	/**
	 * The form of one action, or '' when it is not printed.
	 */
	private static function form(string $html, string $action): string
	{
		return preg_match('/<form[^>]*data-wccr-lic-action="' . $action . '"[^>]*>/', $html, $m) ? $m[0] : '';
	}

	/* ─────────────── Core copy and boot ─────────────── */

	public function test_the_copied_core_is_version_1_1_0_with_php_8_1(): void
	{
		$this->assertSame('1.1.0', Licencia::VERSION_NUCLEO);
		$this->assertSame('8.1', Licencia::PHP_MINIMO);
		$this->assertFileExists(self::ROOT . '/includes/licencia-22mw/Paquete.php', 'The 1.1.0 core checks the package signature.');
		$this->assertTrue(method_exists(Textos::class, 'paqueteSinFirma') && method_exists(Textos::class, 'paqueteNoValido'));
	}

	public function test_no_placeholder_of_the_core_is_left(): void
	{
		foreach (self::shipped_sources() as $file => $source) {
			$this->assertStringNotContainsString('Mw22\\LicenciaNucleo', $source, $file);
			$this->assertStringNotContainsString('mw22-licencia-nucleo', $source, $file);
			$this->assertStringNotContainsString('PEGAR_AQUI_CLAVE_PUBLICA_22MW', $source, $file);
		}
	}

	public function test_the_previous_license_code_and_the_github_updater_are_gone(): void
	{
		$this->assertDirectoryDoesNotExist(self::ROOT . '/includes/license');
		$this->assertFileDoesNotExist(self::ROOT . '/includes/class-github-updater.php');

		foreach (self::shipped_sources() as $file => $source) {
			foreach (array('WCCR_License::', 'WCCR_License_Updater', 'is_admin_open', 'wccr_license_key', 'wccr_license_state', 'api.github.com', 'pre_update_option') as $old) {
				$this->assertStringNotContainsString($old, $source, $file . ' still has ' . $old);
			}
		}
	}

	public function test_the_main_file_boots_the_core_with_the_agreed_data(): void
	{
		$main = self::read('woocommerce-cart-recovery.php');

		$this->assertStringContainsString("require_once WCCR_PLUGIN_DIR . 'includes/licencia-22mw/cargar.php';", $main);
		$this->assertStringContainsString("'prefijo'         => 'wccr',", $main);
		$this->assertStringContainsString("'producto_slug'   => WCCR_PRODUCT_SLUG,", $main);
		$this->assertStringContainsString("'version'         => WCCR_VERSION,", $main);
		$this->assertStringContainsString("'capacidad'       => 'manage_woocommerce',", $main);
		$this->assertStringContainsString("array('k73s0t5b' => 'ZGVBqbgj5WA41rvLDziEwtSvaJ0VpIybkoaYqtcRdQU=')", $main);
		$this->assertStringContainsString('wccr_licencia()->registrar();', $main);
		$this->assertStringContainsString("wccr_licencia()->enlaceFilaPlugins(admin_url('admin.php?page=wccr-cart-recovery&tab=license'));", $main);
		$this->assertStringContainsString("register_deactivation_hook(__FILE__, array(wccr_licencia(), 'limpiarCron'));", $main);
		$this->assertStringContainsString("define('WCCR_PRODUCT_SLUG', 'woocommerce-cart-recovery');", $main);
		$this->assertMatchesRegularExpression('/\* Update URI:\s+https:\/\/licenser-update\.local\/woocommerce-cart-recovery/', $main);
		$this->assertStringNotContainsString('migrarDesde', $main, 'No migration: the previous integration was never published.');
	}

	public function test_php_8_1_is_required_in_the_header_and_the_readme(): void
	{
		$this->assertMatchesRegularExpression('/\* Requires PHP:\s+8\.1\b/', self::read('woocommerce-cart-recovery.php'));
		$this->assertMatchesRegularExpression('/^Requires PHP: 8\.1$/m', self::read('readme.txt'));
	}

	public function test_uninstall_removes_the_license_with_the_core_only(): void
	{
		$uninstall = self::read('uninstall.php');

		$this->assertStringContainsString("require_once __DIR__ . '/includes/licencia-22mw/cargar.php';", $uninstall);
		$this->assertStringContainsString('->borrarTodo();', $uninstall);
		$this->assertStringContainsString("'prefijo'         => 'wccr',", $uninstall);
		$this->assertStringNotContainsString('wccr_license_', $uninstall);
	}

	public function test_the_core_texts_are_in_english(): void
	{
		preg_match_all("/__\( '([^']*)'/", self::read('includes/licencia-22mw/wp/Textos.php'), $m);

		$this->assertCount(61, $m[1]);
		foreach ($m[1] as $text) {
			$this->assertDoesNotMatchRegularExpression('/[áéíóúñ¿¡«»]/u', $text);
		}
		$this->assertSame('Activate the license to change the plugin settings. Nothing was changed.', Textos::bloqueado());
		$this->assertSame('Activate license', Textos::enlaceActivar());
	}

	/* ─────────────── Gates ─────────────── */

	public function test_the_tests_start_with_the_admin_open_and_can_lock_it(): void
	{
		$this->assertTrue(wccr_licencia()->abierto());
		$this->assertArrayNotHasKey('wccr_license_key', $GLOBALS['wccr_test']['options']);

		wccr_test_set_license(false);
		$this->assertFalse(wccr_licencia()->abierto());
	}

	public function test_order_cleanup_activation_changes_nothing_when_locked(): void
	{
		wccr_test_set_license(false);
		$GLOBALS['wccr_test']['options']['woocommerce_trash_pending_orders'] = array('number' => '', 'unit' => 'days');
		$_POST = array(
			'wccr_order_cleanup_nonce'     => 'nonce-wccr_activate_order_cleanup',
			'wccr_order_cleanup_confirmed' => '1',
		);

		WCCR_Order_Cleanup_Notice::maybe_activate();

		$this->assertSame(array('number' => '', 'unit' => 'days'), $GLOBALS['wccr_test']['options']['woocommerce_trash_pending_orders']);
		$this->assertSame(array(array('wccr_license_locked', Textos::bloqueado(), 'error')), $GLOBALS['wccr_test']['settings_errors']);
	}

	public function test_order_periods_are_not_saved_when_locked(): void
	{
		wccr_test_set_license(false);
		$before = $GLOBALS['wccr_test']['options'];
		$_POST  = array(
			WCCR_Order_Cleanup_Settings::NONCE_FIELD => 'nonce-' . WCCR_Order_Cleanup_Settings::NONCE_ACTION,
			'wccr_trash'                             => array('pending' => array('number' => '5', 'unit' => 'days')),
		);

		WCCR_Order_Cleanup_Settings::maybe_save_periods();

		$this->assertSame($before, $GLOBALS['wccr_test']['options']);
		$this->assertSame('wccr_license_locked', $GLOBALS['wccr_test']['settings_errors'][0][0] ?? '');
	}

	public function test_a_locked_admin_answers_a_form_only_after_capability_and_nonce(): void
	{
		wccr_test_set_license(false);
		$_POST = array('wccr_order_cleanup_nonce' => 'wrong', 'wccr_order_cleanup_confirmed' => '1');

		WCCR_Order_Cleanup_Notice::maybe_activate();

		$this->assertSame(array(), $GLOBALS['wccr_test']['settings_errors'], 'A forged request gets no answer at all.');
	}

	public function test_deleting_carts_is_refused_when_locked(): void
	{
		wccr_test_set_license(false);
		// No repositories: reaching them would fail, so a pass means nothing was touched.
		$page   = (new ReflectionClass(WCCR_Abandoned_Carts_Page::class))->newInstanceWithoutConstructor();
		$single = new ReflectionMethod(WCCR_Abandoned_Carts_Page::class, 'maybe_handle_delete');
		$bulk   = new ReflectionMethod(WCCR_Abandoned_Carts_Page::class, 'maybe_handle_bulk_delete');

		$_POST = array('wccr_delete_cart_id' => '7', 'wccr_delete_nonce' => 'nonce-wccr_delete_cart_7');
		$single->invoke($page);
		$_POST = array('wccr_bulk_nonce' => 'nonce-wccr_bulk_delete', 'wccr_bulk_action' => 'delete', 'wccr_cart_ids' => array('7', '8'));
		$bulk->invoke($page);

		$this->assertSame(array('wccr_license_locked', 'wccr_license_locked'), array_column($GLOBALS['wccr_test']['settings_errors'], 0));
	}

	public function test_admin_ajax_is_refused_with_403_and_the_core_answer_when_locked(): void
	{
		wccr_test_set_license(false);

		try {
			wccr_licencia()->exigirAbiertoAjax();
			$this->fail('The gate must stop the request.');
		} catch (WCCR_Test_Json_Exit $exit) {
			$this->assertSame(403, $exit->status);
			$this->assertSame(Textos::bloqueado(), $exit->payload['data']['mensaje']);
			$this->assertFalse($exit->payload['data']['licencia']['abierto']);
			$this->assertArrayNotHasKey('clave', $exit->payload['data']['licencia']);
		}
	}

	public function test_the_card_comes_back_built_after_an_action_without_reloading(): void
	{
		$page = new WCCR_License_Page(wccr_licencia());
		$_REQUEST = $_POST = array('nonce' => 'nonce-' . WCCR_License_Page::CARD_ACTION, 'mensaje' => 'Done.');

		try {
			$page->ajax_card();
			$this->fail('The card must be sent.');
		} catch (WCCR_Test_Json_Exit $exit) {
			$this->assertTrue($exit->payload['success']);
			$this->assertTrue($exit->payload['data']['abierto']);
			$this->assertFalse($exit->payload['data']['peligro']);
			$this->assertStringContainsString('data-wccr-lic-action="desactivar"', $exit->payload['data']['html']);
			$this->assertStringNotContainsString(WCCR_TEST_LICENSE_KEY, $exit->payload['data']['html']);
		}

		$_REQUEST['nonce'] = 'forged';
		try {
			$page->ajax_card();
			$this->fail('A forged nonce gets nothing.');
		} catch (WCCR_Test_Json_Exit $exit) {
			$this->assertSame(403, $exit->status);
		}

		$GLOBALS['wccr_test']['can'] = false;
		$_REQUEST['nonce'] = 'nonce-' . WCCR_License_Page::CARD_ACTION;
		try {
			$page->ajax_card();
			$this->fail('Without permission it gets nothing.');
		} catch (WCCR_Test_Json_Exit $exit) {
			$this->assertSame(403, $exit->status);
			$this->assertArrayNotHasKey('html', (array) $exit->payload['data']);
		}
		$_REQUEST = $_POST = array();
	}

	public function test_every_admin_ajax_handler_starts_with_the_core_gate(): void
	{
		$page = self::read('includes/admin/class-settings-page.php');

		foreach (array('ajax_save_settings', 'ajax_reset_step_locale', 'ajax_search_excluded_products', 'ajax_search_excluded_terms') as $handler) {
			$this->assertMatchesRegularExpression('/function ' . $handler . '\(\): void\s*\{\s*wccr_licencia\(\)->exigirAbiertoAjax\(\);/', $page, $handler);
		}
	}

	public function test_every_admin_form_handler_checks_the_license(): void
	{
		$page = self::read('includes/admin/class-settings-page.php');

		foreach (array('maybe_save', 'maybe_reset_step_locale_defaults', 'maybe_run_now', 'maybe_import_unpaid_orders') as $handler) {
			$this->assertMatchesRegularExpression('/function ' . $handler . '\(\): void\s*\{(?:(?!function ).)*?if \(! wccr_licencia\(\)->abierto\(\)\) \{\s*WCCR_License_Page::add_locked_notice\(\);\s*return;/s', $page, $handler);
		}
		$this->assertMatchesRegularExpression("/register_setting\('wccr_settings_group', 'wccr_settings', \\\$args\);\s*(?:\/\/[^\n]*\s*)?wccr_licencia\(\)->protegerGrupoAjustes\('wccr_settings_group'\);/", $page);
	}

	public function test_options_php_cannot_save_the_settings_group_when_locked(): void
	{
		wccr_test_set_license(false);
		wccr_licencia()->protegerGrupoAjustes('wccr_settings_group');
		$this->assertSame('do_not_allow', apply_filters('option_page_capability_wccr_settings_group', 'manage_options'));

		// One instance per request, as in WordPress.
		wccr_test_set_license(true);
		$GLOBALS['wccr_test']['filters'] = array();
		wccr_licencia()->protegerGrupoAjustes('wccr_settings_group');
		$this->assertSame('manage_options', apply_filters('option_page_capability_wccr_settings_group', 'manage_options'));
	}

	public function test_the_shop_side_never_depends_on_the_license(): void
	{
		foreach (self::shipped_sources() as $file => $source) {
			if (! preg_match('#^includes/(checkout|domain|email|privacy|purchase|repositories|scheduling|snapshot|locale)/#', $file) && 'templates' !== strtok($file, '/')) {
				continue;
			}
			$this->assertStringNotContainsString('wccr_licencia', $source, $file);
		}

		// Visitors' checkout capture stays open (also for logged-out visitors).
		$blocks = self::read('includes/checkout/class-blocks-checkout-capture-adapter.php');
		$this->assertStringContainsString("add_action('wp_ajax_nopriv_wccr_capture_checkout_contact'", $blocks);
	}

	/* ─────────────── License tab ─────────────── */

	public function test_visibility_rules_of_the_screen(): void
	{
		$locked  = array('abierto' => false, 'tieneClave' => false);
		$keyed   = array('abierto' => false, 'tieneClave' => true);
		$open    = array('abierto' => true, 'tieneClave' => true);

		$this->assertSame(array(true, false, false, false), array_map(static fn($s) => WCCR_License_Page::is_visible($s, $locked), array('no-key', 'key', 'closed-key', 'open')));
		$this->assertSame(array(false, true, true, false), array_map(static fn($s) => WCCR_License_Page::is_visible($s, $keyed), array('no-key', 'key', 'closed-key', 'open')));
		$this->assertSame(array(false, true, false, true), array_map(static fn($s) => WCCR_License_Page::is_visible($s, $open), array('no-key', 'key', 'closed-key', 'open')));
	}

	public function test_tone_and_badge_come_from_the_license_state(): void
	{
		$this->assertSame('success', WCCR_License_Page::tone(array('abierto' => true, 'etiqueta' => 'activa')));
		$this->assertSame('warning', WCCR_License_Page::tone(array('abierto' => true, 'etiqueta' => 'sin_comprobar')));
		$this->assertSame('error', WCCR_License_Page::tone(array('abierto' => false, 'etiqueta' => 'sin_comprobar')));
		$this->assertSame('success', WCCR_License_Page::badge_variant('activa'));
		$this->assertSame('warning', WCCR_License_Page::badge_variant('sin_comprobar'));
		$this->assertSame('danger', WCCR_License_Page::badge_variant('revocada'));
		$this->assertSame('soft', WCCR_License_Page::badge_variant('inactiva'));
		$this->assertSame('danger', WCCR_License_Page::note_variant('error'));
		$this->assertSame('success', WCCR_License_Page::note_variant('success'));
	}

	public function test_locked_without_key_shows_only_the_activation_field(): void
	{
		wccr_test_set_license(false);
		$html = $this->render_tab();

		$this->assertNotSame('', self::form($html, 'activar'));
		$this->assertStringContainsString('type="password" class="vf-input" autocomplete="off" id="wccr_clave_activacion" name="clave_activacion"', $html);
		$this->assertStringContainsString('action="https://shop.test/wp-admin/admin-post.php"', self::form($html, 'activar'));
		$this->assertStringContainsString('value="wccr_lic22_activar"', $html);
		foreach (array('comprobar', 'olvidar', 'desactivar', 'actualizaciones') as $action) {
			$this->assertSame('', self::form($html, $action), $action);
		}
		$this->assertStringContainsString('&quot;abierto&quot;:false', $html);
		$this->assertStringContainsString('class="vf-badge vf-badge--soft">Inactive<', $html);
		$this->assertStringContainsString('Inactive', $html);
	}

	public function test_locked_with_key_offers_check_and_change_key(): void
	{
		self::locked_with_key();
		$html = $this->render_tab();

		$this->assertSame('', self::form($html, 'activar'));
		$this->assertNotSame('', self::form($html, 'comprobar'));
		$this->assertNotSame('', self::form($html, 'olvidar'));
		$this->assertSame('', self::form($html, 'desactivar'));
		$this->assertStringContainsString('data-vf-confirm="Remove the key from this site?', $html, 'Change key asks first, with the kit confirmation.');
		$this->assertStringContainsString('Not checked', $html);
		$this->assertStringNotContainsString(WCCR_TEST_LICENSE_KEY, $html);
		$this->assertStringContainsString('DDDDDD', $html, 'Only the last block of the key is shown.');
	}

	public function test_open_shows_expiry_deactivate_and_updates_and_never_the_key(): void
	{
		$html = $this->render_tab();

		foreach (array('comprobar', 'desactivar', 'actualizaciones') as $action) {
			$this->assertNotSame('', self::form($html, $action), $action);
		}
		$this->assertSame('', self::form($html, 'activar'));
		$this->assertSame('', self::form($html, 'olvidar'));
		$this->assertMatchesRegularExpression('/data-wccr-lic-action="desactivar">.*?<button type="submit" class="vf-button vf-button--danger" data-vf-confirm="Deactivate the license on this site\?[^"]*" data-vf-confirm-title="Deactivate" data-vf-confirm-ok="Deactivate" data-vf-confirm-danger="1">Deactivate<\/button>/s', $html);
		$this->assertStringContainsString('No expiry date', $html);
		$this->assertStringContainsString('&quot;abierto&quot;:true', $html);
		$this->assertStringNotContainsString('window.confirm', $html);
		$this->assertStringNotContainsString(WCCR_TEST_LICENSE_KEY, $html);
		$this->assertStringNotContainsString('This site is the store', $html);
	}

	public function test_on_the_store_site_it_says_how_to_update(): void
	{
		$state = $GLOBALS['wccr_test']['options']['wccr_lic22_estado'];
		$state['tienda'] = rtrim(strtr(base64_encode('shop.test'), '+/', '-_'), '=');
		$GLOBALS['wccr_test']['options']['wccr_lic22_estado'] = $state;

		$this->assertStringContainsString('This site is the store: update by uploading the ZIP in Plugins ▸ Add New ▸ Upload Plugin', $this->render_tab());
	}

	public function test_the_result_of_a_form_sent_without_javascript_is_shown_once(): void
	{
		wccr_test_set_license(false);
		$GLOBALS['wccr_test']['transients']['wccr_lic22_msg_0'] = array(
			'ok'       => false,
			'mensaje'  => 'This key belongs to another product.',
			'codigo'   => 'otro_producto',
			'licencia' => array('abierto' => false, 'etiqueta' => 'no_valida'),
		);

		$this->assertStringContainsString('<div class="vf-note vf-note--danger" role="alert"><div>This key belongs to another product.</div></div>', $this->render_tab());
		$this->assertArrayNotHasKey('wccr_lic22_msg_0', $GLOBALS['wccr_test']['transients']);
		$this->assertStringNotContainsString('This key belongs to another product.', $this->render_tab());
	}

	/* ─────────────── Admin notice ─────────────── */

	public function test_notice_on_dashboard_and_plugins_when_locked(): void
	{
		wccr_test_set_license(false);

		foreach (array('dashboard', 'plugins') as $screen) {
			$html = $this->render_notice($screen);
			$this->assertStringContainsString('notice-warning', $html, $screen);
			$this->assertStringContainsString('>Activate license</a>', $html, $screen);
			$this->assertStringContainsString('page=wccr-cart-recovery', $html, $screen);
		}
	}

	public function test_no_notice_on_the_license_screen_other_screens_or_without_capability(): void
	{
		wccr_test_set_license(false);
		$this->assertSame('', $this->render_notice('woocommerce_page_wccr-cart-recovery'), 'Locked: the plugin screen is the license screen.');
		$this->assertSame('', $this->render_notice('edit-post'));

		$GLOBALS['wccr_test']['can'] = false;
		$this->assertSame('', $this->render_notice('dashboard'));
	}

	public function test_no_notice_while_active_and_a_license_link_while_not_checked(): void
	{
		$this->assertSame('', $this->render_notice('dashboard'));

		$state          = $GLOBALS['wccr_test']['options']['wccr_lic22_estado'];
		$state['fallo'] = array('cuando' => time(), 'motivo' => 'sin_conexion', 'mensaje' => '', 'reintentar' => 0);
		$GLOBALS['wccr_test']['options']['wccr_lic22_estado'] = $state;
		$GLOBALS['wccr_test']['licencia']                     = null;

		$html = $this->render_notice('woocommerce_page_wccr-cart-recovery');
		$this->assertStringContainsString('>License</a>', $html, 'Open but not checked: "Activate license" would mislead.');

		$_GET['tab'] = 'license';
		$this->assertSame('', $this->render_notice('woocommerce_page_wccr-cart-recovery'));
	}
}
