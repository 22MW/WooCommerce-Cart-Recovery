<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Documentation in the kit side panel: header button, templates, language folder, missing files
 * and safe Markdown conversion.
 */
final class DocumentationTest extends TestCase
{
	private string $dir;

	protected function setUp(): void
	{
		wccr_test_reset();
		$this->dir = sys_get_temp_dir() . '/wccr-docs-' . uniqid() . '/';
		mkdir($this->dir . 'en_US', 0777, true);
	}

	protected function tearDown(): void
	{
		array_map('unlink', array_merge(glob($this->dir . 'en_US/*.md'), glob($this->dir . '*.md')));
		rmdir($this->dir . 'en_US');
		rmdir($this->dir);
	}

	private function write(string $file, string $markdown = '# Title'): void
	{
		file_put_contents($this->dir . $file, $markdown);
	}

	private function drawer(string $tab, string $locale = 'es_ES'): string
	{
		$documentation = new WCCR_Documentation($this->dir, $locale);
		ob_start();
		$documentation->render_button($tab);
		$documentation->render_templates();
		return (string) ob_get_clean();
	}

	private function convert(string $markdown): string
	{
		return (new WCCR_Documentation($this->dir, 'es_ES'))->markdown_to_html($markdown);
	}

	/** @return array<string, array{string, string}> */
	public static function locales(): array
	{
		return array(
			'Spanish'          => array('es_ES', ''),
			'Mexican Spanish'  => array('es_MX', ''),
			'Catalan'          => array('ca', ''),
			'Catalan ca_ES'    => array('ca_ES', ''),
			'English'          => array('en_US', 'en_US/'),
			'German'           => array('de_DE', 'en_US/'),
			'Estonian is not es' => array('et', 'en_US/'),
		);
	}

	#[DataProvider('locales')]
	public function test_language_folder(string $locale, string $folder): void
	{
		$this->write('index.md');
		$this->write('en_US/index.md');

		$this->assertSame($this->dir . $folder . 'index.md', (new WCCR_Documentation($this->dir, $locale))->get_path('index.md'));
	}

	public function test_missing_files_and_unknown_names(): void
	{
		$documentation = new WCCR_Documentation($this->dir, 'de_DE');
		$this->assertNull($documentation->get_path('index.md'));
		$this->assertSame('', $this->drawer('carts'));

		$this->write('index.md');
		$this->assertSame($this->dir . 'index.md', $documentation->get_path('index.md'), 'Falls back to docs/.');
		$this->assertNull($documentation->get_path('../index.md'));
	}

	public function test_each_tab_opens_its_document_and_loads_every_available_one(): void
	{
		$names = array('index', 'instalacion', 'tab-carritos', 'tab-ajustes', 'tab-licencia', 'preguntas', 'novedades');
		foreach ($names as $name) {
			$this->write($name . '.md', '# Doc ' . $name);
		}

		foreach (array('carts' => 'tab-carritos', 'settings' => 'tab-ajustes', 'license' => 'tab-licencia') as $tab => $name) {
			$html = $this->drawer($tab);
			$this->assertStringContainsString('class="vf-button vf-button--small" data-wccr-doc-open="' . $name . '.md"', $html);
			$this->assertStringContainsString('<template data-wccr-doc-template="' . $name . '.md"><h1 id="wccr-doc-doc-' . $name . '">', $html);
			$this->assertSame(7, substr_count($html, '<template data-wccr-doc-template='));
		}
	}

	public function test_license_tab_opens_the_index_without_its_guide(): void
	{
		$this->write('index.md');

		$this->assertStringContainsString('data-wccr-doc-open="index.md"', $this->drawer('license'));
		$this->assertStringNotContainsString('data-wccr-doc-open=', $this->drawer('carts'));
	}

	public function test_hidden_notes_are_removed_without_splitting_blocks(): void
	{
		$this->assertSame(
			'<h1 id="wccr-doc-title">Title</h1><ol><li>a sigue</li><li>b</li></ol><p>Uno dos.</p><p>Tres  cuatro.</p>',
			$this->convert("# Title\n\n<!-- captura: uno · Texto alternativo -->\n\n1. a\n   <!-- captura: dos · Otro -->\n   sigue\n<!-- captura: tres · Varias\nlíneas -->\n2. b\n\nUno\n<!-- captura: cuatro -->\ndos.\n\nTres <!-- captura: cinco --> cuatro.\n\n<!-- captura: seis -->")
		);
	}

	public function test_links_to_missing_documents_are_plain_text(): void
	{
		$this->write('tab-carritos.md', '[Ajustes](tab-ajustes.md) y [Inicio](index.md)');
		$this->write('index.md');

		$html = $this->drawer('carts');

		$this->assertStringContainsString('<p>Ajustes y <a href="#" data-wccr-doc-link="index.md">Inicio</a></p>', $html);
	}

	public function test_blocks(): void
	{
		$this->assertSame(
			'<h2 id="wccr-doc-que-hace">Qué hace</h2><p>Una línea y otra.</p><ul><li>uno que sigue</li><li>dos</li></ul><ol><li>a</li><li>b</li></ol>',
			$this->convert("## Qué hace\nUna línea\ny otra.\n\n- uno\n  que sigue\n- dos\n\n1. a\n\n2. b")
		);
	}

	public function test_simple_table(): void
	{
		$this->assertSame(
			'<table><thead><tr><th>Campo</th><th>Uso</th></tr></thead><tbody><tr><td><strong>Uno</strong></td><td><code>a|b</code></td></tr><tr><td>Dos</td><td></td></tr></tbody></table>',
			$this->convert("| Campo | Uso |\n|---|:--:|\n| **Uno** | `a\\|b` |\n| Dos |")
		);
		$this->assertSame('<p>| suelta |</p>', $this->convert('| suelta |'));
	}

	public function test_inline_marks_and_links(): void
	{
		$this->assertSame(
			'<p><strong>Ver <a href="#" data-wccr-doc-link="tab-ajustes.md" data-wccr-doc-anchor="exclusiones"><code>x</code></a></strong> <a href="#" data-wccr-doc-anchor="abajo">aquí</a> <a href="https://example.com/?a=1&amp;b=2" target="_blank" rel="noopener noreferrer">web</a> <code>**no** [x](index.md)</code></p>',
			$this->convert('**Ver [`x`](tab-ajustes.md#Exclusiones)** [aquí](#abajo) [web](https://example.com/?a=1&b=2) `**no** [x](index.md)`')
		);
	}

	public function test_html_and_unsafe_links_are_escaped(): void
	{
		$html = $this->convert(
			"# <img src=x onerror=alert(1)>\n\n<script>alert(1)</script> **<b>** `<i>`\n\n"
			. "[a](javascript:alert) [b](data:text/html,x) [c](../secret.md) [<u>](https://example.com/\"onmouseover=\"x)\n\n"
			. "| <svg> |\n|---|\n| <iframe> |"
		);

		foreach (array('<img', '<script', '<b>', '<i>', '<u>', '<svg', '<iframe', 'javascript:', 'data:text', 'secret.md', '"onmouseover') as $forbidden) {
			$this->assertStringNotContainsString($forbidden, $html);
		}
		$this->assertStringContainsString('&lt;script&gt;', $html);
	}
}
