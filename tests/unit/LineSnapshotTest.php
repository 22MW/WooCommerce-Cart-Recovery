<?php

use PHPUnit\Framework\TestCase;

/**
 * The saved copy of each cart line must keep variation attributes and extra data, and drop WooCommerce internals.
 */
final class LineSnapshotTest extends TestCase
{
	private function cart_item(): array
	{
		return array(
			'key'          => 'abc123',
			'product_id'   => 10,
			'variation_id' => 11,
			'quantity'     => 2,
			'variation'    => array('attribute_pa_size' => 'm', 'attribute_color' => 'Red'),
			'data'         => new stdClass(),
			'data_hash'    => 'xyz',
			'line_total'   => 20.0,
			'line_tax'     => 4.2,
			'booking'      => array('_date' => '2026-12-01', '_booking_id' => 999, '_resource_id' => 3),
			'addon_text'   => 'Happy birthday',
		);
	}

	public function test_keeps_variation_attributes(): void
	{
		$line = WCCR_Line_Snapshot::from_cart_item($this->cart_item());
		$this->assertSame(array('attribute_pa_size' => 'm', 'attribute_color' => 'Red'), $line['variation']);
	}

	public function test_keeps_extra_data_but_drops_internals_and_stale_booking_id(): void
	{
		$line = WCCR_Line_Snapshot::from_cart_item($this->cart_item());
		$this->assertSame('Happy birthday', $line['extra']['addon_text']);
		$this->assertSame('2026-12-01', $line['extra']['booking']['_date']);
		$this->assertArrayNotHasKey('_booking_id', $line['extra']['booking']);
		foreach (array('key', 'data', 'data_hash', 'line_total', 'variation', 'quantity') as $internal) {
			$this->assertArrayNotHasKey($internal, $line['extra']);
		}
	}

	public function test_line_total_includes_tax(): void
	{
		$line = WCCR_Line_Snapshot::from_cart_item($this->cart_item());
		$this->assertEqualsWithDelta(24.2, $line['line_total'], 0.0001);
	}

	public function test_legacy_v1_payload_is_upgraded(): void
	{
		$legacy = array(
			'product_id'   => 10,
			'variation_id' => 11,
			'quantity'     => 2,
			'cart_item'    => $this->cart_item(),
		);

		$line = WCCR_Line_Snapshot::normalize($legacy);
		$this->assertSame('m', $line['variation']['attribute_pa_size']);
		$this->assertSame('Happy birthday', $line['extra']['addon_text']);
	}

	public function test_normalize_all_skips_invalid_lines(): void
	{
		$lines = WCCR_Line_Snapshot::normalize_all(array(array('product_id' => 0), 'junk', array('product_id' => 5, 'quantity' => 1)));
		$this->assertCount(1, $lines);
		$this->assertSame(5, $lines[0]['product_id']);
	}

	public function test_objects_are_never_stored(): void
	{
		$extra = WCCR_Line_Snapshot::filter_extra(array('custom' => array('obj' => new stdClass(), 'ok' => 'yes')), 1);
		$this->assertSame(array('custom' => array('ok' => 'yes')), $extra);
	}
}
