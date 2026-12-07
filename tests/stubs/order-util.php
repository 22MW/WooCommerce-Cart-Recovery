<?php
/**
 * Stand-in for WooCommerce's OrderUtil: tests switch the order storage with $GLOBALS['wccr_test']['hpos'].
 */

namespace Automattic\WooCommerce\Utilities;

final class OrderUtil
{
	public static function custom_orders_table_usage_is_enabled(): bool
	{
		return $GLOBALS['wccr_test']['hpos'];
	}
}
