<?php
defined('ABSPATH') || exit;

/**
 * "Read documentation" button and side drawer, fed by the Markdown files in docs/.
 *
 * Spanish and Catalan admins read docs/; every other locale reads docs/en_US/. The Markdown
 * converter is intentionally small: headings, paragraphs, flat lists, simple pipe tables, bold,
 * inline code and links. Any other text, HTML included, is printed escaped.
 */
final class WCCR_Documentation
{
	private const FILES = array('index.md', 'instalacion.md', 'tab-carritos.md', 'tab-ajustes.md', 'preguntas.md');

	private const TAB_FILES = array(
		'carts'    => 'tab-carritos.md',
		'settings' => 'tab-ajustes.md',
	);

	public function __construct(private string $docs_dir, private string $locale) {}

	/**
	 * Print the button that opens the drawer, only when the tab has a document.
	 */
	public function render_button(string $tab): void
	{
		if (null === $this->get_tab_path($tab)) {
			return;
		}
?>
		<button type="button" class="button" data-wccr-doc-open><?php esc_html_e('Read documentation', 'vfwoo_woocommerce-cart-recovery'); ?></button>
<?php
	}

	/**
	 * Print the drawer with the tab document visible and every document ready for the links.
	 */
	public function render_drawer(string $tab): void
	{
		$path = $this->get_tab_path($tab);
		if (null === $path) {
			return;
		}

		$documents = array();
		foreach (self::FILES as $file) {
			$file_path = $this->get_path($file);
			if (null !== $file_path) {
				$documents[$file] = (string) file_get_contents($file_path);
			}
		}
		$available = array_keys($documents);
?>
		<aside class="wccr-doc-drawer" data-wccr-doc-drawer role="dialog" aria-label="<?php esc_attr_e('Documentation', 'vfwoo_woocommerce-cart-recovery'); ?>" aria-hidden="true">
			<div class="wccr-doc-drawer__header">
				<button type="button" class="button-link" data-wccr-doc-back aria-label="<?php esc_attr_e('Back', 'vfwoo_woocommerce-cart-recovery'); ?>" hidden>←</button>
				<h2 class="wccr-section-title"><?php esc_html_e('Documentation', 'vfwoo_woocommerce-cart-recovery'); ?></h2>
				<button type="button" class="button-link" data-wccr-doc-close aria-label="<?php esc_attr_e('Close documentation', 'vfwoo_woocommerce-cart-recovery'); ?>">×</button>
			</div>
			<div class="wccr-doc-drawer__content" data-wccr-doc-content><?php echo $this->markdown_to_html((string) file_get_contents($path), $available); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by markdown_to_html ?></div>
			<?php foreach ($documents as $file => $markdown) : ?>
				<template data-wccr-doc-template="<?php echo esc_attr($file); ?>"><?php echo $this->markdown_to_html($markdown, $available); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by markdown_to_html ?></template>
			<?php endforeach; ?>
		</aside>
<?php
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

	private function get_tab_path(string $tab): ?string
	{
		return isset(self::TAB_FILES[$tab]) ? $this->get_path(self::TAB_FILES[$tab]) : null;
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

		return '<div class="wccr-doc-table"><table><thead>' . $render($header, 'th') . '</thead><tbody>' . $body . '</tbody></table></div>';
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
