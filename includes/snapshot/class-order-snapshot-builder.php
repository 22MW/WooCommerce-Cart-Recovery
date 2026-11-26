<?php
defined('ABSPATH') || exit;

/**
 * Build v2 snapshot lines from a WooCommerce order (pending/failed imports and linked orders).
 *
 * Restores chosen attributes of "any" variations from the order item meta, so size/colour survive.
 */
final class WCCR_Order_Snapshot_Builder
{
	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function from_order(WC_Order $order): array
	{
		$lines = array();

		foreach ($order->get_items() as $item) {
			if (! $item instanceof WC_Order_Item_Product) {
				continue;
			}

			$lines[] = array(
				'product_id'   => absint($item->get_product_id()),
				'variation_id' => absint($item->get_variation_id()),
				'quantity'     => max(1, absint($item->get_quantity())),
				'variation'    => self::variation_attributes($item),
				'extra'        => array(),
				'line_total'   => round((float) $item->get_total() + (float) $item->get_total_tax(), 4),
			);
		}

		return $lines;
	}

	/**
	 * Resolve attribute_* => value for a variation order item.
	 *
	 * @return array<string, string>
	 */
	private static function variation_attributes(WC_Order_Item_Product $item): array
	{
		$variation_id = absint($item->get_variation_id());
		$variation    = $variation_id ? wc_get_product($variation_id) : null;
		if (! $variation instanceof WC_Product_Variation) {
			return array();
		}

		$attributes = array();
		foreach ($variation->get_variation_attributes() as $key => $value) {
			if ('' === (string) $value) {
				$value = (string) $item->get_meta(substr((string) $key, strlen('attribute_')), true);
			}

			$attributes[(string) $key] = (string) $value;
		}

		return $attributes;
	}
}
