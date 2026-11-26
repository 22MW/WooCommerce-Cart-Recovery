<?php
defined('ABSPATH') || exit;

/**
 * Decide what a later purchase means for an open recovery case.
 *
 * - full:    every line of the case was bought (same product/variation, quantity >= case quantity)
 * - partial: some lines or some units were bought; `remaining` holds what is still pending
 * - none:    nothing of the case was bought (different products) → the sequence continues
 *
 * Pure PHP so it can be unit tested without WordPress.
 */
final class WCCR_Partial_Purchase_Rule
{
	public const FULL    = 'full';
	public const PARTIAL = 'partial';
	public const NONE    = 'none';

	/**
	 * Compare case lines against purchased lines.
	 *
	 * @param array<int, array<string, mixed>> $case_lines   v2 snapshot lines of the case.
	 * @param array<int, array<string, mixed>> $bought_lines Lines of later paid orders (product_id, variation_id, quantity).
	 * @return array{outcome:string, remaining:array<int, array<string, mixed>>, remaining_total:float}
	 */
	public static function evaluate(array $case_lines, array $bought_lines): array
	{
		$available = self::bought_quantities($bought_lines);
		$remaining = array();
		$matched   = false;

		foreach ($case_lines as $line) {
			$key      = self::key($line);
			$quantity = max(1, (int) ($line['quantity'] ?? 1));
			$bought   = min($quantity, $available[$key] ?? 0);

			if ($bought > 0) {
				$matched          = true;
				$available[$key] -= $bought;
			}

			$left = $quantity - $bought;
			if ($left > 0) {
				$remaining[] = self::with_quantity($line, $left, $quantity);
			}
		}

		if (! $matched) {
			return array('outcome' => self::NONE, 'remaining' => $case_lines, 'remaining_total' => WCCR_Line_Snapshot::total($case_lines));
		}

		if (empty($remaining)) {
			return array('outcome' => self::FULL, 'remaining' => array(), 'remaining_total' => 0.0);
		}

		return array('outcome' => self::PARTIAL, 'remaining' => $remaining, 'remaining_total' => WCCR_Line_Snapshot::total($remaining));
	}

	/**
	 * Sum bought quantities per product/variation.
	 *
	 * @param array<int, array<string, mixed>> $bought_lines Purchased lines.
	 * @return array<string, int>
	 */
	private static function bought_quantities(array $bought_lines): array
	{
		$quantities = array();
		foreach ($bought_lines as $line) {
			$key              = self::key($line);
			$quantities[$key] = ($quantities[$key] ?? 0) + max(0, (int) ($line['quantity'] ?? 0));
		}

		return $quantities;
	}

	/**
	 * Matching key: product + variation (attributes of "any" variations are not reliable across cart/order).
	 *
	 * @param array<string, mixed> $line Line.
	 */
	private static function key(array $line): string
	{
		return max(0, (int) ($line['product_id'] ?? 0)) . ':' . max(0, (int) ($line['variation_id'] ?? 0));
	}

	/**
	 * Copy a line with a reduced quantity and a proportional reference value.
	 *
	 * @param array<string, mixed> $line Line.
	 * @return array<string, mixed>
	 */
	private static function with_quantity(array $line, int $left, int $original): array
	{
		$line['line_total'] = round((float) ($line['line_total'] ?? 0) * $left / max(1, $original), 4);
		$line['quantity']   = $left;

		return $line;
	}
}
