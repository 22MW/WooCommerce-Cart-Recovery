<?php
defined('ABSPATH') || exit;

use WCCR\Licencia22mw\Licencia;
use WCCR\Licencia22mw\Textos;

/**
 * License tab of the Cart Recovery screen and the admin notice that leads to it.
 *
 * Every action (activate, check, deactivate, change key, check for updates) is handled by the
 * shared 22MW license core: by AJAX (admin.js) and, without JavaScript, by a normal form posted to
 * admin-post.php. This class only prints the screen with the data of datosPantalla(), which never
 * carries the key.
 */
final class WCCR_License_Page
{
	public const TAB = 'license';

	public function __construct(private Licencia $license) {}

	public function register_hooks(): void
	{
		add_action('admin_notices', array($this, 'maybe_render_notice'));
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
	 * Print the license tab: status, explanation, masked key, expiry and the buttons of the state.
	 * Every state is printed and the ones that do not apply are hidden, so admin.js can switch
	 * between them after an action without reloading.
	 */
	public function render_content(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'woocommerce-cart-recovery'));
		}

		$data    = $this->license->datosPantalla();
		$pending = $this->license->mensajePendiente();
?>
		<div id="wccr-license" class="wccr-license" data-wccr-license data-wccr-lic-open="<?php echo esc_attr($data['abierto'] ? '1' : '0'); ?>">
			<?php $this->render_pending_message($pending); ?>
			<div class="wccr-card">
				<h2 class="wccr-card-title"><?php esc_html_e('License', 'woocommerce-cart-recovery'); ?></h2>
				<div class="wccr-meta-line">
					<span class="wccr-meta-line__item">
						<span class="wccr-meta-line__label"><?php esc_html_e('Status', 'woocommerce-cart-recovery'); ?></span>
						<span class="wccr-status-badge <?php echo esc_attr(self::badge_class((string) $data['etiqueta'])); ?>" data-wccr-lic="etiqueta"><?php echo esc_html((string) $data['etiquetaTexto']); ?></span>
					</span>
					<span class="wccr-meta-line__item" data-wccr-lic-show="key"<?php $this->hidden_unless('key', $data); ?>>
						<span class="wccr-meta-line__label"><?php esc_html_e('Key', 'woocommerce-cart-recovery'); ?></span>
						<span class="wccr-meta-line__value" data-wccr-lic="key"><?php echo esc_html((string) $data['claveEnmascarada']); ?></span>
					</span>
					<span class="wccr-meta-line__item" data-wccr-lic-show="open"<?php $this->hidden_unless('open', $data); ?>>
						<span class="wccr-meta-line__label"><?php esc_html_e('Expires', 'woocommerce-cart-recovery'); ?></span>
						<span class="wccr-meta-line__value" data-wccr-lic="expires"><?php echo esc_html(self::format_expiry($data['expira'])); ?></span>
					</span>
				</div>

				<p data-wccr-lic="explanation"><?php echo esc_html((string) $data['explicacion']); ?></p>

				<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-wccr-lic-action="activar" data-wccr-lic-show="no-key"<?php $this->hidden_unless('no-key', $data); ?>>
					<?php echo $this->license->camposFormulario('activar'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hidden fields escaped by the core. ?>
					<div class="wccr-field">
						<label class="wccr-field__label" for="wccr_clave_activacion"><?php esc_html_e('Activation key', 'woocommerce-cart-recovery'); ?></label>
						<input type="text" class="wccr-field__input" name="clave_activacion" id="wccr_clave_activacion" value="" autocomplete="off" spellcheck="false">
						<span class="wccr-field__help"><?php esc_html_e('Paste the activation key from your order email or from My account ▸ My licenses.', 'woocommerce-cart-recovery'); ?></span>
					</div>
					<div class="wccr-actions wccr-actions--spaced">
						<button type="submit" class="button button-primary"><?php esc_html_e('Activate', 'woocommerce-cart-recovery'); ?></button>
					</div>
				</form>

				<div class="wccr-actions wccr-actions--spaced" data-wccr-lic-show="key"<?php $this->hidden_unless('key', $data); ?>>
					<?php $this->render_action_form('comprobar', __('Check', 'woocommerce-cart-recovery'), 'key', $data); ?>
					<?php $this->render_action_form('olvidar', __('Change key', 'woocommerce-cart-recovery'), 'closed-key', $data); ?>
					<?php $this->render_action_form('actualizaciones', __('Check for updates', 'woocommerce-cart-recovery'), 'open', $data); ?>
					<?php $this->render_action_form('desactivar', __('Deactivate', 'woocommerce-cart-recovery'), 'open', $data, 'wccr-delete-form'); ?>
				</div>

				<?php if (! empty($data['esLaTienda'])) : ?>
					<p><?php esc_html_e('This site is the store: update by uploading the ZIP in Plugins ▸ Add New ▸ Upload Plugin', 'woocommerce-cart-recovery'); ?></p>
				<?php endif; ?>
			</div>
		</div>
<?php
	}

	/**
	 * One button in its own admin-post form (works without JavaScript).
	 *
	 * @param array<string, mixed> $data Screen data.
	 */
	private function render_action_form(string $action, string $label, string $show, array $data, string $class = ''): void
	{
		printf(
			'<form method="post" action="%1$s" class="%2$s" data-wccr-lic-action="%3$s" data-wccr-lic-show="%4$s"%5$s>',
			esc_url(admin_url('admin-post.php')),
			esc_attr($class),
			esc_attr($action),
			esc_attr($show),
			self::is_visible($show, $data) ? '' : ' hidden'
		);
		echo $this->license->camposFormulario($action); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hidden fields escaped by the core.
		echo '<button type="submit" class="button">' . esc_html($label) . '</button></form>';
	}

	/**
	 * Result of the last action sent without JavaScript. Its tone comes from the license state,
	 * not from `ok`: green when active, warning when open but not checked, error when locked.
	 *
	 * @param array<string, mixed>|null $pending
	 */
	private function render_pending_message(?array $pending): void
	{
		if (null === $pending || ! isset($pending['mensaje']) || '' === (string) $pending['mensaje']) {
			return;
		}

		$license = is_array($pending['licencia'] ?? null) ? $pending['licencia'] : array();
		$tone    = self::tone($license);
		$class   = 'success' === $tone ? 'notice-success' : ('warning' === $tone ? 'notice-warning' : 'notice-error');

		printf('<div class="notice %1$s inline"><p>%2$s</p></div>', esc_attr($class), esc_html((string) $pending['mensaje']));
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
	 * @param array<string, mixed> $data
	 */
	private function hidden_unless(string $show, array $data): void
	{
		if (! self::is_visible($show, $data)) {
			echo ' hidden';
		}
	}

	/**
	 * Same rules as admin.js: no-key, key, closed-key and open.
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

	public static function badge_class(string $label): string
	{
		switch ($label) {
			case 'activa':
				return 'wccr-status-badge--success';
			case 'sin_comprobar':
				return 'wccr-status-badge--warning';
			case 'caducada':
			case 'revocada':
			case 'no_valida':
				return 'wccr-status-badge--danger';
			default:
				return 'wccr-status-badge--neutral';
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
