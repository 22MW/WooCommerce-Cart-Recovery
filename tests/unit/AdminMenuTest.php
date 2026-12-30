<?php

use PHPUnit\Framework\TestCase;

/**
 * Shell of the screen: side menu folded to icons with the plugin admin open; only the license, with
 * no menu, when it is locked.
 */
final class AdminMenuTest extends TestCase
{
	private const ROOT = __DIR__ . '/../..';

	protected function setUp(): void
	{
		wccr_test_reset();
		$_GET = array('page' => WCCR_Admin_Menu::PAGE, 'tab' => WCCR_License_Page::TAB);
	}

	protected function tearDown(): void
	{
		$_GET = array();
	}

	private function render(): string
	{
		$menu = (new ReflectionClass(WCCR_Admin_Menu::class))->newInstanceWithoutConstructor();
		foreach (array('license' => wccr_licencia(), 'license_page' => new WCCR_License_Page(wccr_licencia())) as $name => $value) {
			(new ReflectionProperty(WCCR_Admin_Menu::class, $name))->setValue($menu, $value);
		}

		$menu->kit_setup();
		ob_start();
		$menu->render_page();
		return (string) ob_get_clean();
	}

	/**
	 * The entries of the side menu, as "icon found" by link.
	 *
	 * @return array<string, bool>
	 */
	private static function entries(string $html): array
	{
		preg_match_all('/<a class="vf-app__nav-item[^>]*tab=([a-z]+)"[^>]*>(.*?)<\/a>/s', $html, $m);
		return array_combine($m[1], array_map(static fn(string $inner): bool => str_contains($inner, '<svg'), $m[2]));
	}

	public function test_the_minimum_kit_is_the_copy_the_plugin_brings(): void
	{
		$version = (string) file_get_contents(self::ROOT . '/22mw-admin-kit/KIT-VERSION');
		$this->assertStringContainsString(WCCR_Admin_Menu::KIT_MIN, $version);
		$this->assertSame(WCCR_Admin_Menu::KIT_MIN, VF_Admin_Kit::VERSION);
	}

	public function test_the_screen_script_loads_in_the_head_so_the_first_click_is_heard(): void
	{
		(new ReflectionClass(WCCR_Admin_Menu::class))->newInstanceWithoutConstructor()->enqueue_assets('woocommerce_page_' . WCCR_Admin_Menu::PAGE);

		$this->assertFalse($GLOBALS['wccr_test']['scripts']['wccr-admin-screens']['in_footer']);
	}

	public function test_open_admin_has_the_folded_side_menu_with_an_icon_in_every_section(): void
	{
		$html = $this->render();

		$this->assertStringContainsString('vf-app--collapsible is-nav-collapsed', $html);
		$this->assertStringContainsString('vf-app--nav-hover', $html);
		$this->assertStringContainsString('data-vf-nav-remember="wccr-cart-recovery"', $html);
		$this->assertStringNotContainsString('vf-app--header', $html);
		$this->assertSame(array('carts' => true, 'settings' => true, 'license' => true), self::entries($html));
		$this->assertStringContainsString('data-wccr-doc-open', $html, 'Documentation stays in the header.');
	}

	public function test_locked_admin_shows_only_the_license_without_menu_whatever_the_url_asks_for(): void
	{
		foreach (array('carts', 'settings', WCCR_License_Page::TAB) as $tab) {
			wccr_test_set_license(false);
			$_GET['tab'] = $tab;
			$html        = $this->render();

			$this->assertStringContainsString('vf-app--focus', $html, $tab);
			$this->assertStringNotContainsString('vf-app__nav', $html, $tab);
			$this->assertStringNotContainsString('vf-app__menu-btn', $html, $tab);
			$this->assertStringContainsString('data-wccr-license', $html, $tab);
		}
	}
}
