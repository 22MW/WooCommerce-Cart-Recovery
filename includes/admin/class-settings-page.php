<?php
defined('ABSPATH') || exit;

/**
 * Render and save plugin settings.
 */
final class WCCR_Settings_Page
{
	public function __construct(
		private WCCR_Settings_Repository $settings_repository,
		private WCCR_Locale_Resolver_Manager $locale_resolver,
		private WCCR_Exclusion_Translation_Service $exclusion_translation_service,
		private WCCR_Abandoned_Cart_Detector $detector,
		private WCCR_Recovery_Scheduler $recovery_scheduler,
		private WCCR_Pending_Order_Detector $pending_order_detector
	) {}

	/**
	 * Register admin hooks for settings management.
	 */
	public function register_hooks(): void
	{
		add_action('admin_init', array($this, 'register_setting'));
		add_action('admin_init', array($this, 'maybe_reset_step_locale_defaults'));
		add_action('admin_init', array($this, 'maybe_save'));
		add_action('admin_init', array($this, 'maybe_run_now'));
		add_action('admin_init', array($this, 'maybe_import_unpaid_orders'));
		add_action('admin_init', array('WCCR_Order_Cleanup_Notice', 'maybe_activate'));
		add_action('admin_init', array('WCCR_Order_Cleanup_Settings', 'maybe_save_periods'));
		add_action('wp_ajax_wccr_search_excluded_products', array($this, 'ajax_search_excluded_products'));
		add_action('wp_ajax_wccr_search_excluded_terms', array($this, 'ajax_search_excluded_terms'));
		add_action('wp_ajax_wccr_reset_step_locale', array($this, 'ajax_reset_step_locale'));
		add_action('wp_ajax_wccr_save_settings', array($this, 'ajax_save_settings'));
	}

	/**
	 * Register the plugin option with the Settings API.
	 */
	public function register_setting(): void
	{
		$args = array(
			'type'              => 'object',
			'description'       => __('WooCommerce Cart Recovery settings.', 'woocommerce-cart-recovery'),
			'sanitize_callback' => null,
		);

		// Building the translated defaults switches locale: not worth it on every AJAX request.
		if (! wp_doing_ajax()) {
			$args['default'] = WCCR_Settings_Repository::default_settings();
		}

		register_setting('wccr_settings_group', 'wccr_settings', $args);
		// options.php only: the plugin itself, cron and the shop keep writing the option.
		wccr_licencia()->protegerGrupoAjustes('wccr_settings_group');
	}

	/**
	 * Persist settings after nonce and capability validation.
	 */
	public function maybe_save(): void
	{
		if (isset($_POST['wccr_reset_translation'])) {
			return;
		}

		if (! isset($_POST['wccr_settings_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wccr_settings_nonce'])), 'wccr_save_settings')) {
			return;
		}

		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		$settings = $this->parse_posted_settings();
		$this->settings_repository->save($settings);
		add_settings_error('wccr_settings', 'wccr_saved', __('Settings saved.', 'woocommerce-cart-recovery'), 'updated');
	}

	/**
	 * AJAX: save all settings without page reload.
	 */
	public function ajax_save_settings(): void
	{
		wccr_licencia()->exigirAbiertoAjax();

		check_ajax_referer('wccr_save_settings_ajax'); // _ajax_nonce, sent by the kit form (ajax_form_start()).

		if (! current_user_can('manage_woocommerce')) {
			wp_send_json_error(array('message' => 'Forbidden'), 403);
		}

		$settings = $this->parse_posted_settings();
		$this->settings_repository->save($settings);
		wp_send_json_success(array('message' => __('Settings saved.', 'woocommerce-cart-recovery')));
	}

	/**
	 * Parse and sanitize all settings from $_POST.
	 *
	 * @return array<string, mixed>
	 */
	private function parse_posted_settings(): array
	{
		$locales        = $this->locale_resolver->get_available_locales();
		$default_locale = $this->locale_resolver->get_default_locale();

		$settings = array(
			'abandon_after_minutes' => sanitize_text_field(wp_unslash($_POST['abandon_after_minutes'] ?? 60)),
			'cleanup_days'          => sanitize_text_field(wp_unslash($_POST['cleanup_days'] ?? 90)),
			'coupon_expiry_days'    => sanitize_text_field(wp_unslash($_POST['coupon_expiry_days'] ?? 7)),
			'wc_cart_cleanup_enabled' => ! empty($_POST['wc_cart_cleanup_enabled']) ? 1 : 0,
			'wc_cart_cleanup_days'  => sanitize_text_field(wp_unslash($_POST['wc_cart_cleanup_days'] ?? WCCR_Settings_Limits::DEFAULT_WC_CART_DAYS)),
			'from_name'             => sanitize_text_field(wp_unslash($_POST['from_name'] ?? '')),
			'excluded_product_ids'  => $this->exclusion_translation_service->expand_product_ids($this->collect_id_list($_POST['excluded_product_ids'] ?? array())),
			'excluded_term_ids'     => $this->exclusion_translation_service->expand_term_ids($this->collect_id_list($_POST['excluded_term_ids'] ?? array())),
			'steps'                 => array(),
		);

		foreach (array(1, 2, 3) as $step) {
			$settings['steps'][$step] = array(
				'enabled'         => ! empty($_POST['steps'][$step]['enabled']) ? 1 : 0,
				'delay_minutes'   => sanitize_text_field(wp_unslash($_POST['steps'][$step]['delay_minutes'] ?? 60)),
				'discount_type'   => sanitize_text_field(wp_unslash($_POST['steps'][$step]['discount_type'] ?? 'none')),
				'discount_amount' => sanitize_text_field(wp_unslash($_POST['steps'][$step]['discount_amount'] ?? 0)),
				'min_cart_total'  => (float) ($_POST['steps'][$step]['min_cart_total'] ?? 0),
				'translations'    => $this->collect_step_translations($step, $locales),
			);

			$default_translation = $settings['steps'][$step]['translations'][$default_locale] ?? reset($settings['steps'][$step]['translations']);
			$settings['steps'][$step]['subject'] = is_array($default_translation) ? (string) ($default_translation['subject'] ?? '') : '';
			$settings['steps'][$step]['body']    = is_array($default_translation) ? (string) ($default_translation['body'] ?? '') : '';
		}

		return WCCR_Settings_Limits::apply($settings);
	}

	/**
	 * Reset one locale translation block to the translated plugin defaults.
	 */
	public function maybe_reset_step_locale_defaults(): void
	{
		if (! isset($_POST['wccr_reset_translation'], $_POST['wccr_settings_nonce'])) {
			return;
		}

		if (! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wccr_settings_nonce'])), 'wccr_save_settings') || ! current_user_can('manage_woocommerce')) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		$target = isset($_POST['wccr_reset_translation']) ? sanitize_text_field(wp_unslash($_POST['wccr_reset_translation'])) : '';
		$parts  = explode('|', $target, 2);
		$step   = isset($parts[0]) ? absint($parts[0]) : 0;
		$locale = isset($parts[1]) ? sanitize_text_field($parts[1]) : '';
		if (! in_array($step, array(1, 2, 3), true) || '' === $locale) {
			return;
		}

		$settings    = $this->settings_repository->get();
		$translation = $this->settings_repository->get_translated_default_step_settings($step, $locale);
		$settings['steps'][$step]['translations'][$locale] = $translation;
		$this->settings_repository->save($settings);

		add_settings_error('wccr_settings', 'wccr_reset_defaults', __('Translated defaults restored.', 'woocommerce-cart-recovery'), 'updated');
	}

	/**
	 * AJAX: return translated defaults for one step+locale without reloading (they go into the
	 * fields; nothing is saved until the settings are saved).
	 */
	public function ajax_reset_step_locale(): void
	{
		wccr_licencia()->exigirAbiertoAjax();

		check_ajax_referer('wccr_reset_step_locale'); // _ajax_nonce, sent by the kit button (ajax_attrs()).

		if (! current_user_can('manage_woocommerce')) {
			wp_send_json_error(array('message' => 'Forbidden'), 403);
		}

		$step   = isset($_POST['step']) ? absint($_POST['step']) : 0;
		$locale = isset($_POST['locale']) ? sanitize_text_field(wp_unslash($_POST['locale'])) : '';

		if (! in_array($step, array(1, 2, 3), true) || '' === $locale) {
			wp_send_json_error(array('message' => 'Invalid params'), 400);
		}

		$translation = $this->settings_repository->get_translated_default_step_settings($step, $locale);
		wp_send_json_success(array(
			'subject' => $translation['subject'] ?? '',
			'body'    => $translation['body'] ?? '',
			'message' => __('Translated texts loaded. Save the changes to keep them.', 'woocommerce-cart-recovery'),
		));
	}

	/**
	 * Manually run detector and queue from the settings screen.
	 */
	public function maybe_run_now(): void
	{
		if (! isset($_POST['wccr_run_now_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wccr_run_now_nonce'])), 'wccr_run_now')) {
			return;
		}

		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		$this->detector->run();
		$this->pending_order_detector->sync_stale_pending_orders();
		$this->recovery_scheduler->process_due_now();

		add_settings_error('wccr_settings', 'wccr_run_done', __('Recovery detector and email queue executed manually.', 'woocommerce-cart-recovery'), 'updated');
	}

	/**
	 * Manually import existing pending and failed orders.
	 */
	public function maybe_import_unpaid_orders(): void
	{
		if (! isset($_POST['wccr_import_unpaid_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wccr_import_unpaid_nonce'])), 'wccr_import_unpaid_orders')) {
			return;
		}

		if (! current_user_can('manage_woocommerce')) {
			return;
		}

		if (! wccr_licencia()->abierto()) {
			WCCR_License_Page::add_locked_notice();
			return;
		}

		$results = $this->pending_order_detector->import_existing_unpaid_orders();

		add_settings_error(
			'wccr_settings',
			'wccr_import_done',
			$this->get_import_notice_message($results),
			'updated'
		);
	}

	/**
	 * Render the settings section with the 22MW Admin Kit. The general settings are one form saved
	 * without reloading (wccr_save_settings, with the kit save bar). The order cleanup notice and
	 * periods go after it, with their own normal forms: they are WooCommerce settings, never saved
	 * with the plugin ones.
	 */
	public function render_content(): void
	{
		if (! current_user_can('manage_woocommerce')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'woocommerce-cart-recovery'));
		}

		if (! wccr_licencia()->abierto()) {
			(new WCCR_License_Page(wccr_licencia()))->render_content();
			return;
		}

		$settings = $this->settings_repository->get();
		$locales  = $this->locale_resolver->get_available_locales();

		\VF_Admin_Kit::panel_start(__('Settings', 'woocommerce-cart-recovery'), array('wide' => true));

		\VF_Admin_Kit::ajax_form_start('wccr_save_settings', 'wccr_save_settings_ajax', array('id' => 'wccr-settings-form'));
		$this->render_general_settings($settings);
		$this->render_wc_cart_cleanup_settings($settings);
		$this->render_exclusion_settings($settings);
		$this->render_step_settings($settings);
		$this->render_locale_tabs($settings, $locales);
		\VF_Admin_Kit::savebar(__('There are unsaved changes.', 'woocommerce-cart-recovery'), __('Save changes', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::ajax_form_end();

		// WooCommerce order cleanup: its own forms, outside the general one.
		\VF_Admin_Kit::card_start(__('WooCommerce order cleanup periods', 'woocommerce-cart-recovery'));
		WCCR_Order_Cleanup_Notice::render();
		WCCR_Order_Cleanup_Settings::render_fields();
		\VF_Admin_Kit::card_end();

		\VF_Admin_Kit::panel_end();
	}

	/**
	 * Abandon time, data cleanup and coupon expiry.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	private function render_general_settings(array $settings): void
	{
		\VF_Admin_Kit::card_start(__('General', 'woocommerce-cart-recovery'));

		\VF_Admin_Kit::row_start('abandon_after_minutes', __('Mark cart as abandoned after (minutes)', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::input(
			array(
				'id'    => 'abandon_after_minutes',
				'name'  => 'abandon_after_minutes',
				'type'  => 'number',
				'value' => (string) $settings['abandon_after_minutes'],
				'hint'  => __('2h = 120 · 10h = 600 · 1d = 1440 · 10d = 14400 · 30d = 43200', 'woocommerce-cart-recovery'),
				'attrs' => array('min' => '1'),
			)
		);
		\VF_Admin_Kit::row_end();

		\VF_Admin_Kit::row_start('cleanup_days', __('Delete data after (days)', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::input(
			array(
				'id'    => 'cleanup_days',
				'name'  => 'cleanup_days',
				'type'  => 'number',
				'value' => (string) $settings['cleanup_days'],
				'attrs' => array('min' => (string) WCCR_Settings_Limits::MIN_CLEANUP_DAYS),
			)
		);
		\VF_Admin_Kit::row_end();

		\VF_Admin_Kit::row_start('coupon_expiry_days', __('Coupon expiry (days)', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::input(
			array(
				'id'    => 'coupon_expiry_days',
				'name'  => 'coupon_expiry_days',
				'type'  => 'number',
				'value' => (string) $settings['coupon_expiry_days'],
				'attrs' => array('min' => '1'),
			)
		);
		\VF_Admin_Kit::row_end();

		\VF_Admin_Kit::card_end();
	}

	/**
	 * Render the switch and days of the WooCommerce carts cleanup.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	private function render_wc_cart_cleanup_settings(array $settings): void
	{
		\VF_Admin_Kit::card_start(__('Delete WooCommerce carts without activity', 'woocommerce-cart-recovery'));

		\VF_Admin_Kit::row_start('wc_cart_cleanup_enabled', __('Enabled', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::toggle(
			array(
				'id'      => 'wc_cart_cleanup_enabled',
				'name'    => 'wc_cart_cleanup_enabled',
				'value'   => '1',
				'checked' => ! empty($settings['wc_cart_cleanup_enabled']),
			)
		);
		\VF_Admin_Kit::row_end();

		\VF_Admin_Kit::row_start('wc_cart_cleanup_days', __('Delete after (days without activity)', 'woocommerce-cart-recovery'), array('show_if' => 'wc_cart_cleanup_enabled'));
		\VF_Admin_Kit::input(
			array(
				'id'    => 'wc_cart_cleanup_days',
				'name'  => 'wc_cart_cleanup_days',
				'type'  => 'number',
				'value' => (string) $settings['wc_cart_cleanup_days'],
				'attrs' => array('min' => (string) WCCR_Settings_Limits::MIN_WC_CART_DAYS),
			)
		);
		\VF_Admin_Kit::row_end();

		\VF_Admin_Kit::text(esc_html__('Once a day, empties the cart WooCommerce saves for customers with an account who have not been active for that many days, and deletes the guest sessions that expired more than that many days ago. It never touches the carts this plugin is following (waiting, abandoned or in the email sequence), orders or customers. Customers without a last-activity date are skipped. Minimum 7 days.', 'woocommerce-cart-recovery'));
		if (is_multisite()) {
			\VF_Admin_Kit::text(esc_html__('On a multisite network the last activity of a customer is shared by all the sites, and this cleanup only affects the current site.', 'woocommerce-cart-recovery'));
		}

		\VF_Admin_Kit::card_end();
	}

	/**
	 * Render the exclusion pickers used by capture and unpaid-order import. The kit draws the
	 * picker; the search and the hidden fields of the chosen items are admin-screens.js.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	private function render_exclusion_settings(array $settings): void
	{
		$selected_products = $this->get_selected_product_items(array_map('absint', $settings['excluded_product_ids'] ?? array()));
		$selected_terms    = $this->get_selected_term_items(array_map('absint', $settings['excluded_term_ids'] ?? array()));

		\VF_Admin_Kit::card_start(__('Recovery exclusions', 'woocommerce-cart-recovery'), __('If a cart or unpaid order contains any excluded product or taxonomy term, it will not be captured or imported into recovery.', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::cols_start(2);
		$this->render_exclusion_picker('wccr_search_excluded_products', __('Excluded products', 'woocommerce-cart-recovery'), __('Start typing a product name…', 'woocommerce-cart-recovery'), 'excluded_product_ids[]', $selected_products);
		$this->render_exclusion_picker('wccr_search_excluded_terms', __('Excluded taxonomy terms', 'woocommerce-cart-recovery'), __('Start typing a taxonomy term…', 'woocommerce-cart-recovery'), 'excluded_term_ids[]', $selected_terms);
		\VF_Admin_Kit::cols_end();
		\VF_Admin_Kit::card_end();
	}

	/**
	 * One exclusion picker: the kit picker with the chosen items and, next to it, their hidden fields
	 * (what the form sends). A template with one chip lets the script add chips with the kit markup.
	 *
	 * @param array<int, array{id:int,label:string}> $selected_items Selected items.
	 */
	private function render_exclusion_picker(string $search_action, string $label, string $placeholder, string $input_name, array $selected_items): void
	{
		$chips = array();
		foreach ($selected_items as $item) {
			$chips[(string) $item['id']] = $item['label'];
		}
		$remove = __('Remove exclusion', 'woocommerce-cart-recovery');

		\VF_Admin_Kit::group_start(
			array(
				'attrs' => array(
					'data-wccr-exclusions' => $search_action,
					'data-wccr-nonce'      => wp_create_nonce('wccr_exclusion_search'),
					'data-wccr-name'       => $input_name,
					'data-wccr-searching'  => __('Searching…', 'woocommerce-cart-recovery'),
					'data-wccr-empty'      => __('No matches found.', 'woocommerce-cart-recovery'),
				),
			)
		);
		\VF_Admin_Kit::picker(
			array(
				'label'       => $label,
				'chips'       => $chips,
				'placeholder' => $placeholder,
				'remove'      => $remove,
				'field'       => $search_action,
			)
		);
		foreach ($selected_items as $item) {
			\VF_Admin_Kit::hidden($input_name, (string) $item['id']);
		}
		\VF_Admin_Kit::template_start(array('data-wccr-chip-template' => ''));
		\VF_Admin_Kit::picker(array('chips' => array('0' => ''), 'remove' => $remove));
		\VF_Admin_Kit::template_end();
		\VF_Admin_Kit::group_end();
	}

	/**
	 * One fold per email: on or off, delay and the discount. The amount and the minimum total only
	 * show with a discount (the minimum only applies to emails with a coupon).
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	private function render_step_settings(array $settings): void
	{
		\VF_Admin_Kit::card_start(__('Recovery emails', 'woocommerce-cart-recovery'));

		foreach (array(1, 2, 3) as $step) {
			$step_settings = isset($settings['steps'][$step]) && is_array($settings['steps'][$step]) ? $settings['steps'][$step] : array();
			$prefix        = 'wccr-step-' . $step;
			$name          = 'steps[' . $step . ']';
			$discount      = $prefix . '-discount-type=percent|fixed_cart';

			\VF_Admin_Kit::fold_start(
				/* translators: %d: email step number */
				sprintf(__('Email %d', 'woocommerce-cart-recovery'), $step),
				array(
					'id'     => $prefix,
					'badges' => array(
						array('label' => __('Enabled', 'woocommerce-cart-recovery'), 'variant' => 'success', 'hidden' => empty($step_settings['enabled']), 'attrs' => array('data-vf-show-if' => $prefix . '-enabled')),
						array('label' => __('Disabled', 'woocommerce-cart-recovery'), 'variant' => 'soft', 'hidden' => ! empty($step_settings['enabled']), 'attrs' => array('data-vf-hide-if' => $prefix . '-enabled')),
					),
				)
			);

			\VF_Admin_Kit::row_start($prefix . '-enabled', __('Enabled', 'woocommerce-cart-recovery'));
			\VF_Admin_Kit::toggle(
				array(
					'id'      => $prefix . '-enabled',
					'name'    => $name . '[enabled]',
					'value'   => '1',
					'checked' => ! empty($step_settings['enabled']),
				)
			);
			\VF_Admin_Kit::row_end();

			\VF_Admin_Kit::row_start($prefix . '-delay', __('Delay (minutes)', 'woocommerce-cart-recovery'));
			\VF_Admin_Kit::input(array('id' => $prefix . '-delay', 'name' => $name . '[delay_minutes]', 'type' => 'number', 'value' => (string) ($step_settings['delay_minutes'] ?? 60), 'attrs' => array('min' => '1')));
			\VF_Admin_Kit::row_end();

			\VF_Admin_Kit::row_start($prefix . '-discount-type', __('Discount type', 'woocommerce-cart-recovery'));
			\VF_Admin_Kit::select(
				array(
					'id'      => $prefix . '-discount-type',
					'name'    => $name . '[discount_type]',
					'value'   => (string) ($step_settings['discount_type'] ?? 'none'),
					'options' => array(
						'none'       => __('None', 'woocommerce-cart-recovery'),
						'percent'    => __('Percentage', 'woocommerce-cart-recovery'),
						'fixed_cart' => __('Fixed cart discount', 'woocommerce-cart-recovery'),
					),
				)
			);
			\VF_Admin_Kit::row_end();

			\VF_Admin_Kit::row_start($prefix . '-discount-amount', __('Discount amount', 'woocommerce-cart-recovery'), array('show_if' => $discount));
			\VF_Admin_Kit::input(array('id' => $prefix . '-discount-amount', 'name' => $name . '[discount_amount]', 'type' => 'number', 'value' => (string) ($step_settings['discount_amount'] ?? 0), 'attrs' => array('min' => '0', 'step' => '0.01')));
			\VF_Admin_Kit::row_end();

			\VF_Admin_Kit::row_start($prefix . '-min-total', __('Minimum cart total', 'woocommerce-cart-recovery'), array('show_if' => $discount));
			\VF_Admin_Kit::input(array('id' => $prefix . '-min-total', 'name' => $name . '[min_cart_total]', 'type' => 'number', 'value' => (string) ($step_settings['min_cart_total'] ?? 0), 'attrs' => array('step' => '0.01')));
			\VF_Admin_Kit::row_end();

			\VF_Admin_Kit::fold_end();
		}

		\VF_Admin_Kit::card_end();
	}

	/**
	 * Build a useful admin notice for unpaid-order imports.
	 *
	 * @param array{reviewed:int,imported:int,merged:int,updated:int,skipped:int} $results Import counters.
	 */
	private function get_import_notice_message(array $results): string
	{
		if (0 === (int) $results['reviewed']) {
			return __('No eligible pending or failed orders were found.', 'woocommerce-cart-recovery');
		}

		return sprintf(
			/* translators: 1: reviewed count, 2: imported count, 3: merged count, 4: updated count, 5: skipped count */
			__('Unpaid orders reviewed: %1$d. Imported: %2$d. Merged: %3$d. Updated: %4$d. Skipped: %5$d.', 'woocommerce-cart-recovery'),
			(int) $results['reviewed'],
			(int) $results['imported'],
			(int) $results['merged'],
			(int) $results['updated'],
			(int) $results['skipped']
		);
	}

	/**
	 * Collect translated subject/body values for one email step.
	 *
	 * @param array<int, array{locale:string,label:string}> $locales Active locales.
	 * @return array<string, array{subject:string,body:string}>
	 */
	private function collect_step_translations(int $step, array $locales): array
	{
		$translations = array();

		foreach ($locales as $locale) {
			$locale_key = sanitize_text_field((string) ($locale['locale'] ?? ''));
			if ('' === $locale_key) {
				continue;
			}

			$subject = $_POST['steps'][$step]['translations'][$locale_key]['subject'] ?? '';
			$body    = $_POST['steps'][$step]['translations'][$locale_key]['body'] ?? '';

			$translations[$locale_key] = array(
				'subject' => sanitize_text_field(wp_unslash($subject)),
				'body'    => wp_kses_post(wp_unslash($body)),
			);
		}

		return $translations;
	}

	/**
	 * Normalize one list of object IDs from the submitted settings form.
	 *
	 * @param mixed $ids Raw ID list.
	 * @return array<int, int>
	 */
	private function collect_id_list($ids): array
	{
		if (! is_array($ids)) {
			return array();
		}

		return array_values(
			array_unique(
				array_filter(
					array_map('absint', $ids)
				)
			)
		);
	}

	/**
	 * Build representative product chips from stored expanded IDs.
	 *
	 * @param array<int, int> $stored_ids Expanded stored IDs.
	 * @return array<int, array{id:int,label:string}>
	 */
	private function get_selected_product_items(array $stored_ids): array
	{
		$items   = array();
		$handled = array();

		foreach ($stored_ids as $product_id) {
			if (isset($handled[$product_id])) {
				continue;
			}

			$product = wc_get_product($product_id);
			if (! $product instanceof WC_Product) {
				continue;
			}

			foreach ($this->exclusion_translation_service->get_related_product_ids($product_id) as $related_id) {
				$handled[$related_id] = true;
			}

			$items[] = array(
				'id'    => $product_id,
				'label' => sprintf('%1$s (#%2$d)', $product->get_name(), $product_id),
			);
		}

		return $items;
	}

	/**
	 * Build representative term chips from stored expanded IDs.
	 *
	 * @param array<int, int> $stored_ids Expanded stored IDs.
	 * @return array<int, array{id:int,label:string}>
	 */
	private function get_selected_term_items(array $stored_ids): array
	{
		$items   = array();
		$handled = array();

		foreach ($stored_ids as $term_id) {
			if (isset($handled[$term_id])) {
				continue;
			}

			$term = get_term($term_id);
			if (! $term instanceof WP_Term) {
				continue;
			}

			foreach ($this->exclusion_translation_service->get_related_term_ids($term_id) as $related_id) {
				$handled[$related_id] = true;
			}

			$items[] = array(
				'id'    => $term_id,
				'label' => sprintf('%1$s: %2$s (#%3$d)', $this->get_taxonomy_label($term->taxonomy), $term->name, $term_id),
			);
		}

		return $items;
	}

	/**
	 * AJAX search for excluded products.
	 */
	public function ajax_search_excluded_products(): void
	{
		wccr_licencia()->exigirAbiertoAjax();

		$this->assert_exclusion_search_request();

		$term     = isset($_REQUEST['term']) ? sanitize_text_field(wp_unslash($_REQUEST['term'])) : '';
		$products = wc_get_products(
			array(
				'limit'          => 20,
				'status'         => array('publish', 'private'),
				'return'         => 'objects',
				's'              => $term,
				'search_columns' => array('post_title'),
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$results  = array();

		foreach ($products as $product) {
			if (! $product instanceof WC_Product) {
				continue;
			}

			$results[] = array(
				'id'    => $product->get_id(),
				'label' => sprintf('%1$s (#%2$d)', $product->get_name(), $product->get_id()),
			);
		}

		wp_send_json_success($results);
	}

	/**
	 * AJAX search for excluded taxonomy terms.
	 */
	public function ajax_search_excluded_terms(): void
	{
		wccr_licencia()->exigirAbiertoAjax();

		$this->assert_exclusion_search_request();

		$term = isset($_REQUEST['term']) ? sanitize_text_field(wp_unslash($_REQUEST['term'])) : '';
		$terms = get_terms(
			array(
				'taxonomy'   => $this->get_supported_product_taxonomies(),
				'hide_empty' => false,
				'number'     => 20,
				'search'     => $term,
			)
		);
		$results = array();

		if (! is_wp_error($terms)) {
			foreach ($terms as $taxonomy_term) {
				if (! $taxonomy_term instanceof WP_Term) {
					continue;
				}

				$results[] = array(
					'id'    => $taxonomy_term->term_id,
					'label' => sprintf('%1$s: %2$s (#%3$d)', $this->get_taxonomy_label($taxonomy_term->taxonomy), $taxonomy_term->name, $taxonomy_term->term_id),
				);
			}
		}

		wp_send_json_success($results);
	}

	/**
	 * Validate one exclusion search request.
	 */
	private function assert_exclusion_search_request(): void
	{
		check_ajax_referer('wccr_exclusion_search'); // _ajax_nonce, sent by vfKit.ajax.

		if (! current_user_can('manage_woocommerce')) {
			wp_send_json_error(array(), 403);
		}
	}

	/**
	 * Return supported product taxonomies for term exclusions.
	 *
	 * @return array<int, string>
	 */
	private function get_supported_product_taxonomies(): array
	{
		return array_values(array_diff(get_object_taxonomies('product', 'names'), array('product_type', 'product_visibility')));
	}

	/**
	 * Return a readable taxonomy label.
	 */
	private function get_taxonomy_label(string $taxonomy): string
	{
		$taxonomy_object = get_taxonomy($taxonomy);
		return $taxonomy_object instanceof WP_Taxonomy ? $taxonomy_object->label : $taxonomy;
	}

	/**
	 * Subject and body of each email in each language: language tabs and, inside, email tabs, all
	 * switched without reloading (kit tabs with panel).
	 *
	 * @param array<string, mixed>                          $settings Plugin settings.
	 * @param array<int, array{locale:string,label:string}> $locales  Active locales.
	 */
	private function render_locale_tabs(array $settings, array $locales): void
	{
		$locales = array_values($locales);

		\VF_Admin_Kit::card_start(__('Email texts', 'woocommerce-cart-recovery'), __('Available variables: {recovery_link}, {coupon_code}, {coupon_label}, {cart_total}, {site_name}, {customer_name}', 'woocommerce-cart-recovery'));

		if (count($locales) > 1) {
			$tabs = array();
			foreach ($locales as $index => $locale) {
				$tabs[] = array(
					'label'  => (string) $locale['label'],
					'panel'  => $this->locale_panel_id((string) $locale['locale']),
					'active' => 0 === $index,
				);
			}
			\VF_Admin_Kit::tabs($tabs);
		}

		foreach ($locales as $index => $locale) {
			$this->render_locale_tab_panel($settings, (string) $locale['locale'], 0 === $index);
		}

		\VF_Admin_Kit::card_end();
	}

	private function locale_panel_id(string $locale): string
	{
		return 'wccr-locale-' . sanitize_key(str_replace('-', '_', $locale));
	}

	/**
	 * One language: email tabs and the subject and body of each email.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	private function render_locale_tab_panel(array $settings, string $locale, bool $is_active): void
	{
		$panel = $this->locale_panel_id($locale);

		\VF_Admin_Kit::group_start(array('id' => $panel, 'hidden' => ! $is_active));

		$tabs = array();
		foreach (array(1, 2, 3) as $step) {
			$tabs[] = array(
				/* translators: %d: email step number */
				'label'  => sprintf(__('Email %d', 'woocommerce-cart-recovery'), $step),
				'panel'  => $panel . '-' . $step,
				'active' => 1 === $step,
			);
		}
		\VF_Admin_Kit::tabs($tabs);

		foreach (array(1, 2, 3) as $step) {
			$this->render_locale_translation_fields($settings, $step, $locale, $panel . '-' . $step);
		}

		\VF_Admin_Kit::group_end();
	}

	/**
	 * Subject and body of one email in one language, and the button that brings back the
	 * translated texts of the plugin (into the fields: they are kept when the settings are saved).
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	private function render_locale_translation_fields(array $settings, int $step, string $locale, string $id): void
	{
		$step_settings = $this->settings_repository->get_localized_step_settings($settings, $step, $locale);
		$name          = 'steps[' . $step . '][translations][' . $locale . ']';
		$label         = __('Reset to translated defaults', 'woocommerce-cart-recovery');

		\VF_Admin_Kit::group_start(array('id' => $id, 'hidden' => 1 !== $step, 'attrs' => array('data-wccr-step-texts' => '')));

		\VF_Admin_Kit::stack_start($id . '-subject', __('Subject', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::input(array('id' => $id . '-subject', 'name' => $name . '[subject]', 'value' => (string) ($step_settings['subject'] ?? ''), 'full' => true, 'attrs' => array('data-wccr-field' => 'subject')));
		\VF_Admin_Kit::stack_end();

		\VF_Admin_Kit::stack_start($id . '-body', __('Body', 'woocommerce-cart-recovery'));
		\VF_Admin_Kit::textarea(array('id' => $id . '-body', 'name' => $name . '[body]', 'value' => (string) ($step_settings['body'] ?? ''), 'rows' => 6, 'full' => true, 'attrs' => array('data-wccr-field' => 'body')));
		\VF_Admin_Kit::stack_end();

		\VF_Admin_Kit::actions_start();
		\VF_Admin_Kit::button(
			$label,
			array(
				'attrs' => \VF_Admin_Kit::ajax_attrs('wccr_reset_step_locale', 'wccr_reset_step_locale', array('step' => $step, 'locale' => $locale))
					+ \VF_Admin_Kit::confirm_attrs(
						array(
							'confirm'       => __('Replace the subject and body of this email with the translated texts of the plugin? Your own texts are lost when you save.', 'woocommerce-cart-recovery'),
							'confirm_title' => $label,
							'confirm_ok'    => __('Reset', 'woocommerce-cart-recovery'),
						)
					),
			)
		);
		\VF_Admin_Kit::actions_end();

		\VF_Admin_Kit::group_end();
	}
}
