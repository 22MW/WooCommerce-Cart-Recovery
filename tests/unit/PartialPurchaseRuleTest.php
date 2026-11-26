<?php

use PHPUnit\Framework\TestCase;

/**
 * Decisions after a later purchase: full, partial (with remaining lines) or none.
 */
final class PartialPurchaseRuleTest extends TestCase
{
	private function case_lines(): array
	{
		return array(
			array('product_id' => 1, 'variation_id' => 0, 'quantity' => 1, 'variation' => array(), 'extra' => array(), 'line_total' => 30.0),
			array('product_id' => 2, 'variation_id' => 21, 'quantity' => 2, 'variation' => array('attribute_pa_size' => 'l'), 'extra' => array(), 'line_total' => 40.0),
		);
	}

	public function test_full_purchase(): void
	{
		$result = WCCR_Partial_Purchase_Rule::evaluate($this->case_lines(), array(
			array('product_id' => 1, 'variation_id' => 0, 'quantity' => 1),
			array('product_id' => 2, 'variation_id' => 21, 'quantity' => 2),
		));

		$this->assertSame(WCCR_Partial_Purchase_Rule::FULL, $result['outcome']);
		$this->assertSame(array(), $result['remaining']);
	}

	public function test_buying_more_units_still_counts_as_full(): void
	{
		$result = WCCR_Partial_Purchase_Rule::evaluate($this->case_lines(), array(
			array('product_id' => 1, 'variation_id' => 0, 'quantity' => 3),
			array('product_id' => 2, 'variation_id' => 21, 'quantity' => 5),
		));

		$this->assertSame(WCCR_Partial_Purchase_Rule::FULL, $result['outcome']);
	}

	public function test_partial_purchase_keeps_remaining_lines(): void
	{
		$result = WCCR_Partial_Purchase_Rule::evaluate($this->case_lines(), array(
			array('product_id' => 1, 'variation_id' => 0, 'quantity' => 1),
		));

		$this->assertSame(WCCR_Partial_Purchase_Rule::PARTIAL, $result['outcome']);
		$this->assertCount(1, $result['remaining']);
		$this->assertSame(2, $result['remaining'][0]['product_id']);
		$this->assertEqualsWithDelta(40.0, $result['remaining_total'], 0.0001);
	}

	public function test_partial_quantity_reduces_units_and_value(): void
	{
		$result = WCCR_Partial_Purchase_Rule::evaluate($this->case_lines(), array(
			array('product_id' => 1, 'variation_id' => 0, 'quantity' => 1),
			array('product_id' => 2, 'variation_id' => 21, 'quantity' => 1),
		));

		$this->assertSame(WCCR_Partial_Purchase_Rule::PARTIAL, $result['outcome']);
		$this->assertSame(1, $result['remaining'][0]['quantity']);
		$this->assertEqualsWithDelta(20.0, $result['remaining_total'], 0.0001);
	}

	public function test_different_products_do_not_count(): void
	{
		$result = WCCR_Partial_Purchase_Rule::evaluate($this->case_lines(), array(
			array('product_id' => 99, 'variation_id' => 0, 'quantity' => 1),
		));

		$this->assertSame(WCCR_Partial_Purchase_Rule::NONE, $result['outcome']);
		$this->assertCount(2, $result['remaining']);
	}

	public function test_other_variation_of_same_product_does_not_count(): void
	{
		$result = WCCR_Partial_Purchase_Rule::evaluate($this->case_lines(), array(
			array('product_id' => 2, 'variation_id' => 22, 'quantity' => 2),
		));

		$this->assertSame(WCCR_Partial_Purchase_Rule::NONE, $result['outcome']);
	}
}
