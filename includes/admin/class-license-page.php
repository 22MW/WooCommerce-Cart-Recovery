<?php
defined('ABSPATH') || exit;

use WCCR\Licencia22mw\Licencia;
use WCCR\Licencia22mw\Textos;

/**
 * License tab of the Cart Recovery screen and the admin notice that leads to it.
 *
 * Every action (activate, check, deactivate, change key, check for updates) is handled by the
 * shared 22MW license core: by a normal form posted to admin-post.php (works without JavaScript)
 * and, with JavaScript, without reloading (admin-screens.js with vfKit.ajax). This class only
 * prints the screen with the 22MW Admin Kit and the data of datosPantalla(), which never carries
 * the key.
 */
final class WCCR_License_Page
{
	public const TAB = 'license';

	/** AJAX action that returns the status card already built, after an action without reloading. */
	public const CARD_ACTION = 'wccr_license_card';

	public function __construct(private Licencia $license) {}

	public function register_hooks(): void
	{
		add_action('admin_notices', array($this, 'maybe_render_notice'));
		add_action('wp_ajax_' . self::CARD_ACTION, array($this, 'ajax_card'));
	}

	/**
	 * Message of a plugin form sent while the plugin admin is locked (nothing was changed). Each
	 * handler checks wccr_licencia()->abierto() itself, on purpose: the gate is spread out.
	 */
	public static function add_locked_notice(): void
	{
		add_settings_error('wccr_settings', 'wccr_license_locked', Textos::bloqueado(), 'error');
	}

	public static function get_url(): string
	{
		return add_query_arg(array('page' => 'wccr-cart-recovery', 'tab' => self::TAB), admin_url('admin.php'));
	}

	/**
	 * Notice while the plugin admin is locked or the license could not be checked. Only for those
	 * who can manage the license, only on the dashboard, the plugins screen and the Cart Recovery
	 * screen, and never on the license tab itself (it explains the same thing).
	 */
	public function maybe_render_notice(): void
	{
		if (! $this->license->puedeGestionar() || ! function_exists('get_current_screen')) {
			return;
		}

		$screen = get_current_screen();
		if (! $screen || ! in_array($screen->id, array('dashboard', 'plugins', 'woocommerce_page_wccr-cart-recovery'), true)) {
			return;
		}

		$data = $this->license->datosPantalla();
		if ($data['abierto'] && 'sin_comprobar' !== $data['etiqueta']) {
			return;
		}

		if ('woocommerce_page_wccr-cart-recovery' === $screen->id && $this->is_license_tab_request((bool) $data['abierto'])) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__('Cart Recovery:', 'woocommerce-cart-recovery'),
			esc_html((string) $data['explicacion']),
			esc_url(self::get_url()),
			esc_html($data['abierto'] ? Textos::enlaceLicencia() : Textos::enlaceActivar())
		);
	}

	/**
	 * With the admin locked, every tab of the screen shows the license panel.
	 */
	private function is_license_tab_request(bool $open): bool
	{
		if (! $open) {
			return true;
		}

		$tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
		return self::TAB === $tab;
	}

	/**
	 * Print the license section with the kit: the pending message of an action sent without
	 * JavaScript, the status card and, on the store site, how to update. With JavaScript the
	 * buttons work without reloading (admin-screens.js, data-wccr-license).
	 */
	public function render_content(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'woocommerce-cart-recovery'));
		}

		$data    = $this->license->datosPantalla();
		$pending = $this->license->mensajePendiente();
		$shown   = is_array($pending) ? (string) ($pending['mensaje'] ?? '') : '';

		\VF_Admin_Kit::panel_start(
			__('License', 'woocommerce-cart-recovery'),
			array(
				'wide'  => true,
				'intro' => esc_html__('The license opens the Cart Recovery settings and lets you install updates. The shop, the recovery emails and the scheduled tasks work the same with or without a license.', 'woocommerce-cart-recovery'),
			)
		);

		if ('' !== $shown) {
			\VF_Admin_Kit::note(esc_html($shown), self::note_variant(self::tone(is_array($pending['licencia'] ?? null) ? $pending['licencia'] : $data)));
		}

		echo '<div data-wccr-license="' . esc_attr((string) wp_json_encode($this->script_config($data))) . '">';
		$this->render_card($data, $shown);
		echo '</div>';

		if (! empty($data['esLaTienda'])) {
			\VF_Admin_Kit::note(esc_html__('This site is the store: update by uploading the ZIP in Plugins ▸ Add New ▸ Upload Plugin', 'woocommerce-cart-recovery'));
		}

		\VF_Admin_Kit::panel_end();
	}

	/**
	 * Data of the screen script: datosScript() of the core (never the key), the action and nonce
	 * that return the card already built, and whether the admin is open (if it changes, the
	 * screen reloads: the header buttons change).
	 *
	 * @param array<string, mixed> $data datosPantalla().
	 * @return array<string, mixed>
	 */
	public function script_config(array $data): array
	{
		return $this->license->datosScript() + array(
			'card'      => self::CARD_ACTION,
			'cardNonce' => wp_create_nonce(self::CARD_ACTION),
			'abierto'   => ! empty($data['abierto']),
		);
	}

	/**
	 * AJAX: the status card already built, after an action sent without reloading. Same permission
	 * as the actions (puedeGestionar()); it does not need the admin open: this screen opens it.
	 */
	public function ajax_card(): void
	{
		if (! $this->license->puedeGestionar()) {
			wp_send_json_error(array('message' => Textos::sinPermiso()), 403);
		}

		check_ajax_referer(self::CARD_ACTION, 'nonce');
		WCCR_Admin_Menu::kit_ready();

		// The message of the action is already on screen: the explanation does not repeat it.
		$shown = isset($_POST['mensaje']) ? sanitize_text_field(wp_unslash((string) $_POST['mensaje'])) : '';
		$data  = $this->license->datosPantalla();

		ob_start();
		$this->render_card($data, $shown);
		wp_send_json_success(
			array(
				'html'    => (string) ob_get_clean(),
				'abierto' => ! empty($data['abierto']),
				'peligro' => 'danger' === self::badge_variant((string) ($data['etiqueta'] ?? '')),
			)
		);
	}

	/**
	 * Status card: badge, masked key, expiry, explanation and the buttons of the state (locked
	 * without key, locked with key, open). Each button is in its own admin-post form, so it also
	 * works without JavaScript.
	 *
	 * @param array<string, mixed> $data  datosPantalla().
	 * @param string               $shown Message already on screen (the explanation does not repeat it).
	 */
	public function render_card(array $data, string $shown = ''): void
	{
		\VF_Admin_Kit::card_start(__('License status', 'woocommerce-cart-recovery'));

		\VF_Admin_Kit::row_start('', __('Status', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::badge((string) $data['etiquetaTexto'], self::badge_variant((string) $data['etiqueta']));
		\VF_Admin_Kit::row_end();

		if (self::is_visible('key', $data)) {
			\VF_Admin_Kit::row_start('wccr-lic-key', __('Key', 'woocommerce-cart-recovery'));
			\VF_Admin_Kit::input(array('id' => 'wccr-lic-key', 'value' => (string) $data['claveEnmascarada'], 'attrs' => array('readonly' => 'readonly')));
			\VF_Admin_Kit::row_end();
		}

		if (self::is_visible('open', $data)) {
			\VF_Admin_Kit::row_start('wccr-lic-expires', __('Expires', 'woocommerce-cart-recovery'));
			\VF_Admin_Kit::input(array('id' => 'wccr-lic-expires', 'value' => self::format_expiry($data['expira'] ?? null), 'attrs' => array('readonly' => 'readonly')));
			\VF_Admin_Kit::row_end();
		}

		// Expired, revoked or not valid: the explanation goes as a warning, not as information.
		if (self::show_explanation($data) && $shown !== (string) $data['explicacion']) {
			\VF_Admin_Kit::note(esc_html((string) $data['explicacion']), 'danger' === self::badge_variant((string) ($data['etiqueta'] ?? '')) ? 'warning' : '');
		}

		if (self::is_visible('no-key', $data)) {
			echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-wccr-lic-action="activar">';
			echo $this->license->camposFormulario('activar'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hidden fields escaped by the core.
			\VF_Admin_Kit::row_start('wccr_clave_activacion', __('Activation key', 'woocommerce-cart-recovery'));
			\VF_Admin_Kit::password(
				array(
					'id'    => 'wccr_clave_activacion',
					'name'  => 'clave_activacion',
					'hint'  => __('Paste the activation key from your order email or from My account ▸ My licenses.', 'woocommerce-cart-recovery'),
					'attrs' => array(
						'required'   => 'required',
						'spellcheck' => 'false',
					),
				)
			);
			\VF_Admin_Kit::row_end();
			\VF_Admin_Kit::actions_start();
			\VF_Admin_Kit::button(__('Activate', 'woocommerce-cart-recovery'), array('type' => 'submit', 'variant' => 'primary'));
			\VF_Admin_Kit::actions_end();
			echo '</form>';
		} else {
			\VF_Admin_Kit::actions_start();
			$this->render_action_form('comprobar', __('Check', 'woocommerce-cart-recovery'), array('variant' => 'primary'));
			if (self::is_visible('closed-key', $data)) {
				$this->render_action_form(
					'olvidar',
					__('Change key', 'woocommerce-cart-recovery'),
					array('confirm' => __('Remove the key from this site? You can enter another one afterwards. The store is not told.', 'woocommerce-cart-recovery'))
				);
			}
			if (self::is_visible('open', $data)) {
				$this->render_action_form('actualizaciones', __('Check for updates', 'woocommerce-cart-recovery'));
				$this->render_action_form(
					'desactivar',
					__('Deactivate', 'woocommerce-cart-recovery'),
					array(
						'variant' => 'danger',
						'confirm' => __('Deactivate the license on this site? The site is released in the store and the plugin settings are locked until you activate a license again. Your shop keeps working.', 'woocommerce-cart-recovery'),
					)
				);
			}
			\VF_Admin_Kit::actions_end();
		}

		\VF_Admin_Kit::card_end();
	}

	/**
	 * One button in its own admin-post form (works without JavaScript). The confirmation is the
	 * kit one: its accept button carries the name of the action, in red for a danger button.
	 *
	 * @param array<string, string> $args variant, confirm.
	 */
	private function render_action_form(string $action, string $label, array $args = array()): void
	{
		$variant = (string) ($args['variant'] ?? '');
		$attrs   = array();
		if (! empty($args['confirm']) && method_exists('VF_Admin_Kit', 'confirm_attrs')) {
			$attrs = \VF_Admin_Kit::confirm_attrs(
				array(
					'confirm'        => (string) $args['confirm'],
					'confirm_title'  => $label,
					'confirm_ok'     => $label,
					'confirm_danger' => 'danger' === $variant,
				)
			);
		}

		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="vf-inline-form" data-wccr-lic-action="' . esc_attr($action) . '">';
		echo $this->license->camposFormulario($action); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hidden fields escaped by the core.
		\VF_Admin_Kit::button($label, array('type' => 'submit', 'variant' => $variant, 'attrs' => $attrs));
		echo '</form>';
	}

	/**
	 * Should the explanation go under the status? Not when it only repeats the badge ("The license
	 * is active.") or asks for a key the activation field already asks for.
	 *
	 * @param array<string, mixed> $data datosPantalla().
	 */
	public static function show_explanation(array $data): bool
	{
		if (in_array((string) ($data['motivo'] ?? ''), array('activa', 'sin_clave', 'desactivada'), true)) {
			return false;
		}

		return '' !== (string) ($data['explicacion'] ?? '');
	}

	/**
	 * Kit note variant of a tone: success, warning or danger.
	 */
	public static function note_variant(string $tone): string
	{
		return 'error' === $tone ? 'danger' : $tone;
	}

	/**
	 * success, warning or error, from the license data an action returns.
	 *
	 * @param array<string, mixed> $license
	 */
	public static function tone(array $license): string
	{
		if (empty($license['abierto'])) {
			return 'error';
		}

		return 'activa' === ($license['etiqueta'] ?? '') ? 'success' : 'warning';
	}

	/**
	 * Which part of the card applies: no-key (activation field), key (masked key and Check),
	 * closed-key (Change key) and open (expiry, Check for updates and Deactivate).
	 *
	 * @param array<string, mixed> $data
	 */
	public static function is_visible(string $show, array $data): bool
	{
		$open    = ! empty($data['abierto']);
		$has_key = ! empty($data['tieneClave']);

		switch ($show) {
			case 'no-key':
				return ! $open && ! $has_key;
			case 'key':
				return $has_key;
			case 'closed-key':
				return ! $open && $has_key;
			case 'open':
				return $open;
			default:
				return false;
		}
	}

	/**
	 * Kit badge variant of the license state. The text says the state; the colour only goes with it.
	 */
	public static function badge_variant(string $label): string
	{
		switch ($label) {
			case 'activa':
				return 'success';
			case 'sin_comprobar':
				return 'warning';
			case 'caducada':
			case 'revocada':
			case 'no_valida':
				return 'danger';
			default:
				return 'soft';
		}
	}

	/**
	 * @param mixed $expires Unix time or null (no expiry date).
	 */
	public static function format_expiry($expires): string
	{
		if (! is_int($expires)) {
			return __('No expiry date', 'woocommerce-cart-recovery');
		}

		return date_i18n((string) get_option('date_format'), $expires);
	}
}
