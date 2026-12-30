<?php
defined('ABSPATH') || exit;

/**
 * "Documentation" button of the screen header and the documents it opens in the kit side
 * panel (vfKit.modal with side), fed by the Markdown files in docs/.
 *
 * Spanish and Catalan admins read docs/; every other locale reads docs/en_US/. The Markdown
 * converter is intentionally small: headings, paragraphs, flat lists, simple pipe tables, bold,
 * inline code and links. Hidden notes (HTML comments) are removed; any other text, HTML included,
 * is printed escaped.
 */
final class WCCR_Documentation
{
	private const FILES = array('index.md', 'instalacion.md', 'tab-carritos.md', 'tab-ajustes.md', 'tab-licencia.md', 'preguntas.md', 'novedades.md');

	private const TAB_FILES = array(
		'carts'    => 'tab-carritos.md',
		'settings' => 'tab-ajustes.md',
		'license'  => 'tab-licencia.md',
	);

	public function __construct(private string $docs_dir, private string $locale) {}

	/**
	 * Print the header button that opens the document of the tab in the kit side panel, only
	 * when there is a document to open.
	 */
	public function render_button(string $tab): void
	{
		$file = $this->get_tab_file($tab);
		if (null === $file) {
			return;
		}

		// One word, in the small size of the header.
		\VF_Admin_Kit::button(
			__('Documentation', 'woocommerce-cart-recovery'),
			array(
				'small' => true,
				'attrs' => array(
					'data-wccr-doc-open'  => $file,
					'data-wccr-doc-title' => __('Documentation', 'woocommerce-cart-recovery'),
					'data-wccr-doc-back'  => __('Back', 'woocommerce-cart-recovery'),
				),
			)
		);
	}

	/**
	 * Print every available document in a template, for the side panel and the links between them.
	 */
	public function render_templates(): void
	{
		$available = array();
		foreach (self::FILES as $file) {
			if (null !== $this->get_path($file)) {
				$available[] = $file;
			}
		}

		foreach ($available as $file) {
			echo '<template data-wccr-doc-template="' . esc_attr($file) . '">' . $this->markdown_to_html((string) file_get_contents((string) $this->get_path($file)), $available) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by markdown_to_html
		}
	}

	/**
	 * Readable path of one document in the admin language, falling back to docs/ when the
	 * English file is missing.
	 */
	public function get_path(string $file): ?string
	{
		if (! in_array($file, self::FILES, true)) {
			return null;
		}

		$folders = preg_match('/^(es|ca)(_|-|$)/i', $this->locale) ? array('') : array('en_US/', '');
		foreach ($folders as $folder) {
			$path = $this->docs_dir . $folder . $file;
			if (is_readable($path)) {
				return $path;
			}
		}

		return null;
	}

	/**
	 * @param array<int, string> $available Documents that links may point to.
	 */
	public function markdown_to_html(string $markdown, array $available = self::FILES): string
	{
		$html      = '';
		$paragraph = array();
		$items     = array();
		$list_tag  = '';
		$rows      = array();
		$blank     = false;

		// Notes for the screenshots (<!-- captura: id · alt -->) are not shown. A note on its own line
		// goes away with the line, so it does not end a list or a paragraph; then the inline ones.
		$markdown = preg_replace(array('/^[ \t]*<!--(?:(?!-->).)*-->[ \t]*(?:\R|\z)/ms', '/<!--.*?-->/s'), '', $markdown);

		$flush_paragraph = function () use (&$html, &$paragraph, $available): void {
			if ($paragraph) {
				$html     .= '<p>' . $this->inline(implode(' ', $paragraph), $available) . '</p>';
				$paragraph = array();
			}
		};
		$flush_list = function () use (&$html, &$items, &$list_tag, $available): void {
			if ($items) {
				$html .= '<' . $list_tag . '>';
				foreach ($items as $item) {
					$html .= '<li>' . $this->inline($item, $available) . '</li>';
				}
				$html    .= '</' . $list_tag . '>';
				$items    = array();
				$list_tag = '';
			}
		};
		$flush_table = function () use (&$html, &$rows, $available): void {
			if ($rows) {
				$html .= $this->table($rows, $available);
				$rows  = array();
			}
		};

		foreach (preg_split('/\r\n|\r|\n/', $markdown) as $raw) {
			$line = trim($raw);

			if ('' === $line) {
				// A list stays open across blank lines so numbered steps keep counting.
				$flush_paragraph();
				$flush_table();
				$blank = true;
				continue;
			}

			if (preg_match('/^(#{1,4})\s+(.+)$/', $line, $match)) {
				$flush_paragraph();
				$flush_list();
				$flush_table();
				$level = strlen($match[1]);
				$slug  = sanitize_title(str_replace(array('*', '`'), '', $match[2]));
				$html .= '<h' . $level . ' id="' . esc_attr('wccr-doc-' . $slug) . '">' . $this->inline($match[2], $available) . '</h' . $level . '>';
			} elseif ('|' === $line[0]) {
				$flush_paragraph();
				$flush_list();
				$rows[] = $line;
			} elseif (preg_match('/^(?:([-*])|\d+\.)\s+(.+)$/', $line, $match)) {
				$flush_paragraph();
				$flush_table();
				$tag = '' !== $match[1] ? 'ul' : 'ol';
				if ($tag !== $list_tag) {
					$flush_list();
					$list_tag = $tag;
				}
				$items[] = $match[2];
			} elseif ($items && ! $blank && preg_match('/^\s/', $raw)) {
				$items[count($items) - 1] .= ' ' . $line;
			} else {
				$flush_list();
				$flush_table();
				$paragraph[] = $line;
			}

			$blank = false;
		}

		$flush_paragraph();
		$flush_list();
		$flush_table();

		return wp_kses_post($html);
	}

	/**
	 * Document the header button of the tab opens. The license guide falls back to the index.
	 */
	private function get_tab_file(string $tab): ?string
	{
		$file = self::TAB_FILES[$tab] ?? null;
		if (null === $file || null !== $this->get_path($file)) {
			return $file;
		}

		return 'license' === $tab && null !== $this->get_path('index.md') ? 'index.md' : null;
	}

	/**
	 * A pipe table needs a header row and a |---| row; otherwise the lines are plain text.
	 *
	 * @param array<int, string> $rows      Consecutive lines starting with a pipe.
	 * @param array<int, string> $available Documents that links may point to.
	 */
	private function table(array $rows, array $available): string
	{
		if (count($rows) < 2 || ! preg_match('/^\|(\s*:?-+:?\s*\|)+$/', $rows[1])) {
			return '<p>' . $this->inline(implode(' ', $rows), $available) . '</p>';
		}

		$cells = static function (string $row): array {
			$row = preg_replace('/^\||(?<!\\\\)\|$/', '', $row);
			return array_map(
				static fn(string $cell): string => trim(str_replace('\\|', '|', $cell)),
				preg_split('/(?<!\\\\)\|/', $row)
			);
		};
		$render = function (array $row, string $tag) use ($available): string {
			$html = '';
			foreach ($row as $cell) {
				$html .= '<' . $tag . '>' . $this->inline($cell, $available) . '</' . $tag . '>';
			}
			return '<tr>' . $html . '</tr>';
		};

		$header = $cells($rows[0]);
		$body   = '';
		foreach (array_slice($rows, 2) as $row) {
			$body .= $render(array_slice(array_pad($cells($row), count($header), ''), 0, count($header)), 'td');
		}

		return '<table><thead>' . $render($header, 'th') . '</thead><tbody>' . $body . '</tbody></table>';
	}

	/**
	 * Escape one piece of text and apply inline code, links and bold. Code and links are set
	 * aside first so their content is never read as Markdown twice.
	 *
	 * @param array<int, string> $available Documents that links may point to.
	 */
	private function inline(string $text, array $available): string
	{
		$tokens = array();
		$keep   = static function (string $html) use (&$tokens): string {
			$key          = "\x02" . count($tokens) . "\x02";
			$tokens[$key] = $html;
			return $key;
		};

		$text = str_replace("\x02", '', $text);
		$text = preg_replace_callback('/`([^`]+)`/', static fn(array $m): string => $keep('<code>' . esc_html($m[1]) . '</code>'), $text);
		$text = preg_replace_callback('/\[([^\[\]]+)\]\(([^()\s]+)\)/', fn(array $m): string => $keep($this->link($m[1], $m[2], $available)), $text);
		$text = $this->bold(esc_html($text));

		// Newest first: a link label may hold a code token.
		foreach (array_reverse($tokens, true) as $key => $html) {
			$text = str_replace($key, $html, $text);
		}

		return $text;
	}

	/**
	 * Only web addresses, available documents and headings become links; anything else is text.
	 *
	 * @param array<int, string> $available Documents that links may point to.
	 */
	private function link(string $label, string $target, array $available): string
	{
		$label = $this->bold(esc_html($label));

		if (preg_match('#^https?://#i', $target)) {
			return '<a href="' . esc_url($target) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
		}

		if (! preg_match('/^(?:\.\/)?([a-z0-9_-]+\.md)?(?:#(.+))?$/i', $target, $match)) {
			return $label;
		}

		$file   = $match[1] ?? '';
		$anchor = isset($match[2]) ? sanitize_title($match[2]) : '';
		if (('' !== $file && ! in_array($file, $available, true)) || ('' === $file && '' === $anchor)) {
			return $label;
		}

		$attributes = '' !== $file ? ' data-wccr-doc-link="' . esc_attr($file) . '"' : '';
		if ('' !== $anchor) {
			$attributes .= ' data-wccr-doc-anchor="' . esc_attr($anchor) . '"';
		}

		return '<a href="#"' . $attributes . '>' . $label . '</a>';
	}

	private function bold(string $text): string
	{
		return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
	}
}
