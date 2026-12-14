<?php
defined('ABSPATH') || exit;

/**
 * Register the Cart Recovery screen and print its shell with the 22MW Admin Kit
 * (22mw-admin-kit/README.md): header with the sections as buttons, documentation in a side panel.
 */
final class WCCR_Admin_Menu
{
	/** Value of ?page= of the screen. */
	public const PAGE = 'wccr-cart-recovery';

	/**
	 * Minimum 22MW Admin Kit version the screens need (2.1.0: buttons in the header, cards grid and
	 * facts()). If another plugin loaded an older copy first, its copy wins: see kit_ready().
	 */
	public const KIT_MIN = '2.1.0';

	public function __construct(
		private WCCR_Settings_Page $settings_page,
		private WCCR_Abandoned_Carts_Page $carts_page,
		private WCCR_Stats_Page $stats_page,
		private \WCCR\Licencia22mw\Licencia $license,
		private WCCR_License_Page $license_page
	) {}

	/**
	 * Register admin menu and asset hooks.
	 */
	public function register_hooks(): void
	{
		add_action('admin_init', array($this, 'kit_setup'));
		add_action('admin_menu', array($this, 'register_menu'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
		add_action('admin_notices', array($this, 'maybe_render_cron_notice'));
		add_filter('removable_query_args', array($this, 'add_removable_query_args'));
	}

	/**
	 * Is the current request the Cart Recovery screen?
	 */
	public static function is_plugin_page(): bool
	{
		$page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which screen it is.
		return self::PAGE === $page;
	}

	/**
	 * Does the loaded kit have the pieces of KIT_MIN? Also loads the class (it is declared the first
	 * time it is used, with the highest version any plugin recorded).
	 */
	public static function kit_ready(): bool
	{
		if (defined('WCCR_PLUGIN_DIR')) {
			require_once WCCR_PLUGIN_DIR . '22mw-admin-kit/admin-kit.php';
		}

		return class_exists('VF_Admin_Kit') && version_compare(\VF_Admin_Kit::VERSION, self::KIT_MIN, '>=');
	}

	/**
	 * Start the kit on the Cart Recovery screen, with its texts translated by this plugin.
	 */
	public function kit_setup(): void
	{
		if (! self::is_plugin_page()) {
			return;
		}

		self::kit_ready();
		if (! class_exists('VF_Admin_Kit')) {
			return;
		}

		\VF_Admin_Kit::setup(
			array(
				'base_url' => WCCR_PLUGIN_URL . '22mw-admin-kit/',
				'pages'    => array(self::PAGE),
				'labels'   => array(
					'menu'       => __('Menu', 'woocommerce-cart-recovery'),
					'help'       => __('Help', 'woocommerce-cart-recovery'),
					'close'      => __('Close', 'woocommerce-cart-recovery'),
					'ok'         => __('OK', 'woocommerce-cart-recovery'),
					'cancel'     => __('Cancel', 'woocommerce-cart-recovery'),
					'copied'     => __('Copied.', 'woocommerce-cart-recovery'),
					'show'       => __('Show', 'woocommerce-cart-recovery'),
					'hide'       => __('Hide', 'woocommerce-cart-recovery'),
					'remove'     => __('Remove', 'woocommerce-cart-recovery'),
					'error'      => __('Something went wrong. Please try again.', 'woocommerce-cart-recovery'),
					'theme'      => __('Day or night mode', 'woocommerce-cart-recovery'),
					'select_all' => __('Select all', 'woocommerce-cart-recovery'),
					'select'     => __('Select', 'woocommerce-cart-recovery'),
					'bulk'       => __('Bulk actions', 'woocommerce-cart-recovery'),
					'apply'      => __('Apply', 'woocommerce-cart-recovery'),
					'loading'    => __('Loading…', 'woocommerce-cart-recovery'),
					'details'    => __('Details', 'woocommerce-cart-recovery'),
				),
			)
		);
	}

	/**
	 * Drop the "deleted" parameters from the browser address, so a reload does not repeat the notice.
	 *
	 * @param string[] $args Query parameters WordPress removes from admin URLs.
	 * @return string[]
	 */
	public function add_removable_query_args(array $args): array
	{
		$args[] = 'wccr_deleted';
		$args[] = 'wccr_deleted_count';
		return $args;
	}

	/**
	 * Recommend a real server cron so reminders do not depend on site visits.
	 */
	public function maybe_render_cron_notice(): void
	{
		if (! self::is_plugin_page() || ! current_user_can('manage_woocommerce') || ! $this->license->abierto()) {
			return;
		}

		if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
			return;
		}

		echo '<div class="notice notice-info"><p>' . esc_html__('Tip: reminders are sent by WooCommerce scheduled actions, which by default only run when someone visits the site. For exact timing, add a server cron every 5 minutes (e.g. "wp action-scheduler run") and set DISABLE_WP_CRON to true in wp-config.php.', 'woocommerce-cart-recovery') . '</p></div>';
	}

	/**
	 * Register plugin menu pages. One screen under WooCommerce, always registered: with the plugin
	 * admin locked, the same URL shows only the license section (no redirects).
	 */
	public function register_menu(): void
	{
		$page_hook = add_submenu_page(
			'woocommerce',
			__('Cart Recovery', 'woocommerce-cart-recovery'),
			__('Cart Recovery', 'woocommerce-cart-recovery'),
			'manage_woocommerce',
			self::PAGE,
			array($this, 'render_page')
		);

		if ($page_hook) {
			// The delete forms check the license themselves (capability + nonce + open admin).
			add_action('load-' . $page_hook, array($this->carts_page, 'handle_requests'));
		}
	}

	/**
	 * Render the Cart Recovery screen: kit header with the sections as buttons, then the section.
	 */
	public function render_page(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'woocommerce-cart-recovery'));
		}

		$ready         = self::kit_ready();
		$tab           = $this->get_current_tab();
		$open          = $this->license->abierto();
		$documentation = new WCCR_Documentation(WCCR_PLUGIN_DIR . 'docs/', determine_locale());

		\VF_Admin_Kit::page_start(
			array(
				'title'        => __('Cart Recovery', 'woocommerce-cart-recovery'),
				'brand'        => __('Cart Recovery', 'woocommerce-cart-recovery'),
				'state'        => $this->get_brand_state($open),
				'version'      => 'v' . WCCR_VERSION,
				'logo_url'     => WCCR_PLUGIN_URL . 'assets/img/logo.svg',
				'logo_alt'     => __('Plugin logo', 'woocommerce-cart-recovery'),
				'nav_style'    => 'header',
				'nav'          => $this->get_nav($tab, $open),
				'header_extra' => $ready ? static function () use ($documentation, $tab): void {
					$documentation->render_button($tab);
				} : null,
			)
		);

		settings_errors('wccr_settings');

		if (! $ready) {
			$this->render_kit_outdated_note();
		}

		$this->render_active_tab($tab);

		if ($ready) {
			$documentation->render_templates();
		}

		\VF_Admin_Kit::page_end();
	}

	/**
	 * Header buttons: Carts, Settings and License; with the plugin admin locked, only License.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_nav(string $tab, bool $open): array
	{
		$items = array();
		if ($open) {
			$items[] = array('label' => __('Carts', 'woocommerce-cart-recovery'), 'url' => $this->get_tab_url('carts'), 'active' => 'carts' === $tab);
			$items[] = array('label' => __('Settings', 'woocommerce-cart-recovery'), 'url' => $this->get_tab_url('settings'), 'active' => 'settings' === $tab);
		}
		$items[] = array('label' => __('License', 'woocommerce-cart-recovery'), 'url' => $this->get_tab_url(WCCR_License_Page::TAB), 'active' => WCCR_License_Page::TAB === $tab);

		return $items;
	}

	/**
	 * Status dot of the plugin name: green with the admin open; red only when the license is
	 * expired, revoked or not valid (no license or a deactivated one is not an error).
	 */
	private function get_brand_state(bool $open): string
	{
		if ($open) {
			return 'ok';
		}

		$data = $this->license->datosPantalla();
		return 'danger' === WCCR_License_Page::badge_variant((string) ($data['etiqueta'] ?? '')) ? 'error' : '';
	}

	/**
	 * Notice when another plugin loaded an older copy of the kit first (only uses note(), in every version).
	 */
	private function render_kit_outdated_note(): void
	{
		\VF_Admin_Kit::note(
			'<strong>' . esc_html__('This screen cannot be shown in full.', 'woocommerce-cart-recovery') . '</strong> '
				. esc_html(
					sprintf(
						/* translators: 1: version of the 22MW Admin Kit that is loaded, 2: minimum version */
						__('Another plugin loaded an older copy of the 22MW Admin Kit (version %1$s) and Cart Recovery needs %2$s or later. Update that plugin or deactivate it for a moment to work here.', 'woocommerce-cart-recovery'),
						\VF_Admin_Kit::VERSION,
						self::KIT_MIN
					)
				),
			'warning'
		);
	}

	/**
	 * Render the selected section.
	 */
	private function render_active_tab(string $tab): void
	{
		echo '<div class="wccr-admin">';
		// With the plugin admin locked only the license screen is printed, whatever the URL asks for.
		if (WCCR_License_Page::TAB === $tab || ! $this->license->abierto()) {
			$this->license_page->render_content();
		} elseif (! self::kit_ready()) {
			// Only the notice: the sections need the pieces of KIT_MIN.
		} elseif ('settings' === $tab) {
			$this->settings_page->render_content();
		} else {
			$this->carts_page->render_content();
		}
		echo '</div>';
	}

	/**
	 * Return the current admin tab key.
	 */
	private function get_current_tab(): string
	{
		if (! $this->license->abierto()) {
			return WCCR_License_Page::TAB;
		}

		$tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'carts';
		return in_array($tab, array('carts', 'settings', WCCR_License_Page::TAB), true) ? $tab : 'carts';
	}

	/**
	 * Build the admin URL for a tab.
	 */
	private function get_tab_url(string $tab): string
	{
		return add_query_arg(
			array(
				'page' => self::PAGE,
				'tab'  => $tab,
			),
			admin_url('admin.php')
		);
	}

	/**
	 * Enqueue admin assets only on the Cart Recovery screen. The kit loads its own style and script.
	 */
	public function enqueue_assets(string $hook): void
	{
		if (false === strpos($hook, 'wccr') || ! self::is_plugin_page() || ! self::kit_ready()) {
			return;
		}

		wp_enqueue_style('wccr-admin', WCCR_PLUGIN_URL . 'assets/css/admin.css', array(\VF_Admin_Kit::HANDLE), WCCR_VERSION);
		wp_enqueue_script('wccr-admin', WCCR_PLUGIN_URL . 'assets/js/admin.js', array(), WCCR_VERSION, true);
		wp_enqueue_script('wccr-admin-screens', WCCR_PLUGIN_URL . 'assets/js/admin-screens.js', array(\VF_Admin_Kit::HANDLE), WCCR_VERSION, true);
		wp_localize_script(
			'wccr-admin',
			'WCCRAdminI18n',
			array(
				'copyLabel'       => __('Copy URL', 'woocommerce-cart-recovery'),
				'copiedLabel'     => __('Copied', 'woocommerce-cart-recovery'),
				'deleteConfirm'   => __('Delete this recovery item?', 'woocommerce-cart-recovery'),
				'cleanupConfirm'  => __('Activate 30 days? WooCommerce will move old unpaid orders to the trash, including those that already exist.', 'woocommerce-cart-recovery'),
				'showEmailsLabel' => __('View email details', 'woocommerce-cart-recovery'),
				'hideEmailsLabel' => __('Hide email details', 'woocommerce-cart-recovery'),
				'ajaxUrl'         => admin_url('admin-ajax.php'),
				'exclusionNonce'  => wp_create_nonce('wccr_exclusion_search'),
				'searchingLabel'  => __('Searching…', 'woocommerce-cart-recovery'),
				'noResultsLabel'  => __('No matches found.', 'woocommerce-cart-recovery'),
				'resetNonce'      => wp_create_nonce('wccr_reset_step_locale'),
				'resetLabel'      => __('Reset to translated defaults', 'woocommerce-cart-recovery'),
				'resettingLabel'  => __('Resetting…', 'woocommerce-cart-recovery'),
				'saveNonce'       => wp_create_nonce('wccr_save_settings_ajax'),
				'savingLabel'     => __('Saving…', 'woocommerce-cart-recovery'),
				'savedLabel'      => __('Saved', 'woocommerce-cart-recovery'),
				'saveErrorLabel'  => __('Error saving', 'woocommerce-cart-recovery'),
				'bulkConfirm'        => __('Are you sure you want to delete the selected carts?', 'woocommerce-cart-recovery'),
				'selectAllLabel'     => __('Select all', 'woocommerce-cart-recovery'),
				'deselectAllLabel'   => __('Deselect all', 'woocommerce-cart-recovery'),
			)
		);

		// License tab: action names and nonce from the core (never the key) and the screen texts.
		wp_localize_script(
			'wccr-admin',
			'WCCRLicense',
			$this->license->datosScript() + array(
				'deactivateConfirm' => __('Deactivate the license on this site? The site is released in the store and the plugin settings are locked until you activate a license again. Your shop keeps working.', 'woocommerce-cart-recovery'),
				'forgetConfirm'     => __('Remove the key from this site? You can enter another one afterwards. The store is not told.', 'woocommerce-cart-recovery'),
				'workingLabel'      => __('Working…', 'woocommerce-cart-recovery'),
				'errorLabel'        => __('The action could not be completed. Reload the page and try again.', 'woocommerce-cart-recovery'),
				'noExpiryLabel'     => __('No expiry date', 'woocommerce-cart-recovery'),
			)
		);
	}
}
