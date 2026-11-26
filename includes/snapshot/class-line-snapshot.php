<?php
defined('ABSPATH') || exit;

/**
 * Portable snapshot of one cart line ("copia borrador").
 *
 * Shape (v2):
 * - product_id   int
 * - variation_id int
 * - quantity     int
 * - variation    array<string,string>  attribute_* => value (size, colour…)
 * - extra        array                 cart_item_data needed to rebuild the line (bookings, add-ons…)
 * - line_total   float                 reference value incl. tax, used for partial-purchase math
 *
 * Pure PHP on purpose: no WordPress or WooCommerce calls, so it can be unit tested.
 */
final class WCCR_Line_Snapshot
{
	/**
	 * Keys WooCommerce adds to a cart item that must never be stored or passed back as cart_item_data.
	 */
	private const RESERVED_KEYS = array(
		'key',
		'product_id',
		'variation_id',
		'variation',
		'quantity',
		'data',
		'data_hash',
		'line_tax_data',
		'line_subtotal',
		'line_subtotal_tax',
		'line_total',
		'line_tax',
	);

	/**
	 * Keys inside extra data that are ephemeral and must be dropped (e.g. stale in-cart booking IDs).
	 */
	private const EPHEMERAL_KEYS = array('_booking_id');

	private const MAX_DEPTH = 6;

	/**
	 * Build a v2 line from a live WooCommerce cart item array.
	 *
	 * @param array<string, mixed> $cart_item WC()->cart->get_cart() entry.
	 * @return array<string, mixed>
	 */
	public static function from_cart_item(array $cart_item): array
	{
		$line_total = (float) ($cart_item['line_total'] ?? 0) + (float) ($cart_item['line_tax'] ?? 0);

		return array(
			'product_id'   => self::to_int($cart_item['product_id'] ?? 0),
			'variation_id' => self::to_int($cart_item['variation_id'] ?? 0),
			'quantity'     => max(1, self::to_int($cart_item['quantity'] ?? 1)),
			'variation'    => self::clean_variation($cart_item['variation'] ?? array()),
			'extra'        => self::filter_extra($cart_item),
			'line_total'   => round($line_total, 4),
		);
	}

	/**
	 * Normalize any stored line (v2 or legacy v0.1.x with `cart_item`) into the v2 shape.
	 *
	 * @param array<string, mixed> $raw Stored payload line.
	 * @return array<string, mixed>
	 */
	public static function normalize(array $raw): array
	{
		if (isset($raw['cart_item']) && is_array($raw['cart_item']) && ! isset($raw['extra'])) {
			$legacy = $raw['cart_item'];
			$legacy['product_id']   = $raw['product_id'] ?? ($legacy['product_id'] ?? 0);
			$legacy['variation_id'] = $raw['variation_id'] ?? ($legacy['variation_id'] ?? 0);
			$legacy['quantity']     = $raw['quantity'] ?? ($legacy['quantity'] ?? 1);

			return self::from_cart_item($legacy);
		}

		return array(
			'product_id'   => self::to_int($raw['product_id'] ?? 0),
			'variation_id' => self::to_int($raw['variation_id'] ?? 0),
			'quantity'     => max(1, self::to_int($raw['quantity'] ?? 1)),
			'variation'    => self::clean_variation($raw['variation'] ?? array()),
			'extra'        => is_array($raw['extra'] ?? null) ? self::filter_extra($raw['extra']) : array(),
			'line_total'   => (float) ($raw['line_total'] ?? 0),
		);
	}

	/**
	 * Normalize a whole stored payload.
	 *
	 * @param mixed $payload Decoded payload.
	 * @return array<int, array<string, mixed>>
	 */
	public static function normalize_all($payload): array
	{
		if (! is_array($payload)) {
			return array();
		}

		$lines = array();
		foreach ($payload as $raw) {
			if (! is_array($raw)) {
				continue;
			}

			$line = self::normalize($raw);
			if ($line['product_id'] > 0) {
				$lines[] = $line;
			}
		}

		return $lines;
	}

	/**
	 * Keep only safe, serializable cart_item_data (drops WooCommerce internals, objects and ephemeral IDs).
	 *
	 * @param array<string, mixed> $data Cart item or extra data.
	 * @return array<string, mixed>
	 */
	public static function filter_extra(array $data, int $depth = 0): array
	{
		$clean = array();

		foreach ($data as $key => $value) {
			if (0 === $depth && in_array((string) $key, self::RESERVED_KEYS, true)) {
				continue;
			}

			if (in_array((string) $key, self::EPHEMERAL_KEYS, true)) {
				continue;
			}

			if (is_array($value)) {
				if ($depth < self::MAX_DEPTH) {
					$clean[$key] = self::filter_extra($value, $depth + 1);
				}
				continue;
			}

			if (is_scalar($value) || null === $value) {
				$clean[$key] = $value;
			}
		}

		return $clean;
	}

	/**
	 * Identity of a line for comparisons: product + variation + chosen attributes.
	 *
	 * @param array<string, mixed> $line v2 line.
	 */
	public static function identity(array $line): string
	{
		$variation = is_array($line['variation'] ?? null) ? $line['variation'] : array();
		ksort($variation);

		return self::to_int($line['product_id'] ?? 0) . ':' . self::to_int($line['variation_id'] ?? 0) . ':' . md5((string) json_encode($variation));
	}

	/**
	 * Sum the reference value of the given lines.
	 *
	 * @param array<int, array<string, mixed>> $lines v2 lines.
	 */
	public static function total(array $lines): float
	{
		$total = 0.0;
		foreach ($lines as $line) {
			$total += (float) ($line['line_total'] ?? 0);
		}

		return round($total, 4);
	}

	/**
	 * Keep attribute_* => string pairs only.
	 *
	 * @param mixed $variation Raw variation data.
	 * @return array<string, string>
	 */
	private static function clean_variation($variation): array
	{
		if (! is_array($variation)) {
			return array();
		}

		$clean = array();
		foreach ($variation as $key => $value) {
			if (is_scalar($value)) {
				$clean[(string) $key] = (string) $value;
			}
		}

		return $clean;
	}

	/**
	 * Cast to a non-negative integer.
	 *
	 * @param mixed $value Raw value.
	 */
	private static function to_int($value): int
	{
		return max(0, (int) $value);
	}
}
