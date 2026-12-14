<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * The three retention periods of the WooCommerce order cleanup are edited from the plugin settings.
 * They read and write the same WooCommerce options (no copy), in WooCommerce's format, cleaned
 * with wc_parse_relative_date_option(), and are saved only by the button of their own card, never with the general settings (P35).
 */
final class OrderCleanupSettingsTest extends TestCase
{
	private const PENDING   = 'woocommerce_trash_pending_orders';
	private const FAILED    = 'woocommerce_trash_failed_orders';
	private const CANCELLED = 'woocommerce_trash_cancelled_orders';

	protected function setUp(): void
	{
		wccr_test_reset();
	}

	/** @return array<string, mixed> Stored cleanup options only. */
	private function stored(): array
	{
		return array_intersect_key($GLOBALS['wccr_test']['options'], array_flip(array(self::PENDING, self::FAILED, self::CANCELLED)));
	}

	private function fields(): string
	{
		ob_start();
		WCCR_Order_Cleanup_Settings::render_fields();
		return (string) ob_get_clean();
	}

	public function test_each_period_is_saved_on_its_own_woocommerce_option(): void
	{
		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => array(
			'pending'   => array('number' => '7', 'unit' => 'days'),
			'failed'    => array('number' => '2', 'unit' => 'weeks'),
			'cancelled' => array('number' => '1', 'unit' => 'years'),
		)));

		$this->assertSame(array('number' => 7, 'unit' => 'days'), $this->stored()[self::PENDING]);
		$this->assertSame(array('number' => 2, 'unit' => 'weeks'), $this->stored()[self::FAILED]);
		$this->assertSame(array('number' => 1, 'unit' => 'years'), $this->stored()[self::CANCELLED]);
	}

	public function test_they_are_independent_and_never_touch_the_plugin_settings(): void
	{
		$GLOBALS['wccr_test']['options'][self::FAILED]    = array('number' => 30, 'unit' => 'days');
		$GLOBALS['wccr_test']['options']['wccr_settings'] = array('cleanup_days' => 90);

		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => array('pending' => array('number' => '5', 'unit' => 'months'))));

		$this->assertSame(array('number' => 5, 'unit' => 'months'), $this->stored()[self::PENDING]);
		$this->assertSame(array('number' => 30, 'unit' => 'days'), $this->stored()[self::FAILED], 'A status not sent is left alone.');
		$this->assertArrayNotHasKey(self::CANCELLED, $this->stored());
		$this->assertSame(array('cleanup_days' => 90), $GLOBALS['wccr_test']['options']['wccr_settings']);
		$this->assertCount(5, $GLOBALS['wccr_test']['options'], 'Nothing else is written (sync cutoff, license state of the test site, plugin settings, two periods).');
	}

	public static function bad_periods(): array
	{
		return array(
			'empty turns it off'      => array(array('number' => '', 'unit' => 'weeks'), array('number' => '', 'unit' => 'weeks')),
			'zero turns it off'       => array(array('number' => '0', 'unit' => 'days'), array('number' => '', 'unit' => 'days')),
			'text turns it off'       => array(array('number' => 'abc', 'unit' => 'days'), array('number' => '', 'unit' => 'days')),
			'negative is made positive' => array(array('number' => '-5', 'unit' => 'days'), array('number' => 5, 'unit' => 'days')),
			'decimal is cut'          => array(array('number' => '3.9', 'unit' => 'days'), array('number' => 3, 'unit' => 'days')),
			'bad unit becomes days'   => array(array('number' => '4', 'unit' => 'fortnights'), array('number' => 4, 'unit' => 'days')),
			'tags are stripped'       => array(array('number' => '<b>6</b>', 'unit' => '<i>months</i>'), array('number' => 6, 'unit' => 'months')),
			'missing unit is days'    => array(array('number' => '9'), array('number' => 9, 'unit' => 'days')),
		);
	}

	#[DataProvider('bad_periods')]
	public function test_values_are_cleaned_like_woocommerce_does(array $sent, array $expected): void
	{
		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => array('cancelled' => $sent)));

		$this->assertSame($expected, $this->stored()[self::CANCELLED]);
	}

	public function test_a_request_without_the_fields_changes_nothing(): void
	{
		$GLOBALS['wccr_test']['options'][self::PENDING] = array('number' => 30, 'unit' => 'days');

		WCCR_Order_Cleanup_Settings::save_from_post(array('abandon_after_minutes' => '60'));
		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => 'junk'));
		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => array('pending' => 'junk')));

		$this->assertSame(array(self::PENDING => array('number' => 30, 'unit' => 'days')), $this->stored());
	}

	public function test_without_permission_nothing_is_written(): void
	{
		$GLOBALS['wccr_test']['can'] = false;

		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => array('pending' => array('number' => '1', 'unit' => 'days'))));

		$this->assertSame(array(), $this->stored());
		$this->assertSame('', $this->fields());
	}

	public function test_slashes_added_by_wordpress_are_removed(): void
	{
		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => array('pending' => array('number' => '8', 'unit' => 'we\\eks'))));

		$this->assertSame(array('number' => 8, 'unit' => 'weeks'), $this->stored()[self::PENDING]);
	}

	public function test_the_fields_show_the_stored_numbers_and_units(): void
	{
		$GLOBALS['wccr_test']['options'][self::PENDING] = array('number' => 1, 'unit' => 'weeks');
		$GLOBALS['wccr_test']['options'][self::FAILED]  = array('number' => 6, 'unit' => 'months');

		$html = $this->fields();

		$this->assertMatchesRegularExpression('/name="wccr_trash\[pending\]\[number\]"[^>]* value="1"/', $html);
		$this->assertMatchesRegularExpression('/name="wccr_trash\[failed\]\[number\]"[^>]* value="6"/', $html);
		$this->assertMatchesRegularExpression('/name="wccr_trash\[cancelled\]\[number\]"[^>]*>/', $html);
		$this->assertDoesNotMatchRegularExpression('/name="wccr_trash\[cancelled\]\[number\]"[^>]* value=/', $html, 'An empty period shows an empty field.');
		$this->assertMatchesRegularExpression('/<option value="weeks"\s+selected/', $html);
		$this->assertMatchesRegularExpression('/<option value="months"\s+selected/', $html);
		$this->assertSame(6, substr_count($html, 'name="wccr_trash['), 'Number and unit for each of the three statuses.');
		$this->assertCount(4, $GLOBALS['wccr_test']['options'], 'Rendering must not write (sync cutoff, license state of the test site, two periods).');
	}

	public function test_each_period_puts_number_and_unit_on_one_line_of_its_row(): void
	{
		$html = $this->fields();

		$this->assertSame(3, substr_count($html, '<div class="vf-row">'));
		$this->assertSame(3, preg_match_all('/<div class="vf-row__field"><div class="vf-actions"><input type="number" class="vf-input"[^>]*><select class="vf-select"/', $html));
		$this->assertStringContainsString('<label for="wccr_trash_pending_number">Pending orders</label>', $html);
		$this->assertSame(3, substr_count($html, 'aria-label="Unit of the period for: '), 'Each unit select keeps its aria-label.');
	}

	public function test_the_fields_use_the_kit_pieces_without_own_classes_or_inline_styles(): void
	{
		$html = $this->fields();

		$this->assertStringNotContainsString('wccr-', preg_replace('/(id|for)="wccr[^"]*"|name="wccr[^"]*"|value="nonce-wccr[^"]*"/', '', $html), 'Only kit classes.');
		$this->assertStringNotContainsString('style=', $html);
		$this->assertStringNotContainsString('<style', $html);
	}

	public function test_the_card_says_the_changes_are_shared_with_woocommerce_and_that_the_trash_empties(): void
	{
		$html = $this->fields();

		$this->assertStringContainsString('same periods as in WooCommerce', $html);
		$this->assertStringContainsString('The trash is emptied automatically', $html);
		$this->assertStringNotContainsString('EMPTY_TRASH_DAYS', $html);
	}

	#[RunInSeparateProcess]
	public function test_with_the_trash_disabled_it_only_warns_and_the_fields_stay_editable(): void
	{
		define('EMPTY_TRASH_DAYS', 0);

		$html = $this->fields();
		$this->assertStringContainsString('EMPTY_TRASH_DAYS is 0', $html);
		$this->assertDoesNotMatchRegularExpression('/<(input|select)[^>]*disabled/', $html);
		$this->assertStringNotContainsString('confirm', $html);

		WCCR_Order_Cleanup_Settings::save_from_post(array('wccr_trash' => array('pending' => array('number' => '3', 'unit' => 'days'))));
		$this->assertSame(array('number' => 3, 'unit' => 'days'), $this->stored()[self::PENDING], 'Changing a period needs no confirmation.');
	}

	public function test_the_general_save_routes_never_write_the_periods_and_only_the_card_button_does(): void
	{
		$page = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/admin/class-settings-page.php');

		foreach (array('public function maybe_save', 'public function ajax_save_settings') as $method) {
			$start = strpos($page, $method);
			$body  = substr($page, $start, (int) strpos($page, "\n\t}\n", $start) - $start);
			$this->assertStringNotContainsString('WCCR_Order_Cleanup_Settings', $body, $method);
		}

		$this->assertStringContainsString("array('WCCR_Order_Cleanup_Settings', 'maybe_save_periods')", $page);
		$this->assertStringNotContainsString('render_summary', $page);

		// The kit sends the general form whole (FormData of that form only); no script touches the periods.
		foreach (array('assets/js/admin.js', 'assets/js/admin-screens.js') as $file) {
			$this->assertStringNotContainsString('wccr_trash', (string) file_get_contents(dirname(__DIR__, 2) . '/' . $file), $file . ' must not filter or rename the fields.');
		}
	}

	public function test_the_periods_have_their_own_form_button_and_nonce_after_the_general_form(): void
	{
		$html = $this->fields();

		$this->assertSame(1, substr_count($html, '<form'));
		$this->assertStringStartsWith('<form method="post" class="vf-form" id="wccr-order-periods-form">', $html, 'A normal form, without the save bar and without AJAX.');
		$this->assertStringNotContainsString('data-vf-', $html);
		$this->assertStringContainsString('<input type="hidden" name="wccr_order_periods_nonce" value="nonce-wccr_save_order_periods">', $html);
		$this->assertStringContainsString('<button type="submit" class="vf-button vf-button--primary">Save periods</button>', $html);
		$this->assertStringEndsWith('</form>', trim($html));

		// Printed after the general form closes: a form nested in another would be dropped by the browser.
		$page  = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/admin/class-settings-page.php');
		$close = strpos($page, '\\VF_Admin_Kit::ajax_form_end();');
		$this->assertNotFalse($close);
		$this->assertGreaterThan($close, strpos($page, 'WCCR_Order_Cleanup_Settings::render_fields();'));
		$this->assertGreaterThan($close, strpos($page, 'WCCR_Order_Cleanup_Notice::render();'));
	}

	private function post_periods(string $nonce = 'nonce-wccr_save_order_periods'): void
	{
		$_SERVER['REQUEST_METHOD']         = 'POST';
		$_POST['wccr_order_periods_nonce'] = $nonce;
		$_POST['wccr_trash']               = array('pending' => array('number' => '9', 'unit' => 'days'));
	}

	public function test_the_button_saves_the_periods_and_says_so(): void
	{
		$this->post_periods();

		WCCR_Order_Cleanup_Settings::maybe_save_periods();

		$this->assertSame(array('number' => 9, 'unit' => 'days'), $this->stored()[self::PENDING]);
		$this->assertSame('wccr_periods_saved', $GLOBALS['wccr_test']['settings_errors'][0][0] ?? null);
	}

	public function test_a_bad_nonce_or_a_user_without_permission_saves_nothing(): void
	{
		$this->post_periods('wrong');
		WCCR_Order_Cleanup_Settings::maybe_save_periods();
		$this->assertSame(array(), $this->stored(), 'Bad nonce.');

		$this->post_periods();
		$GLOBALS['wccr_test']['can'] = false;
		WCCR_Order_Cleanup_Settings::maybe_save_periods();
		$this->assertSame(array(), $this->stored(), 'No manage_woocommerce.');
	}

	public function test_a_post_of_the_general_form_does_not_touch_the_periods(): void
	{
		$GLOBALS['wccr_test']['options'][self::PENDING] = array('number' => 30, 'unit' => 'days');
		$_SERVER['REQUEST_METHOD']                      = 'POST';
		$_POST                                          = array('wccr_settings_nonce' => 'nonce-wccr_save_settings', 'abandon_after_minutes' => '60');

		WCCR_Order_Cleanup_Settings::maybe_save_periods();

		$this->assertSame(array('number' => 30, 'unit' => 'days'), $this->stored()[self::PENDING]);
	}

	protected function tearDown(): void
	{
		$_POST = array();
		unset($_SERVER['REQUEST_METHOD']);
	}
}
