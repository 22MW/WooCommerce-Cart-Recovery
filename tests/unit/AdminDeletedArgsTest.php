<?php

use PHPUnit\Framework\TestCase;

/**
 * The "deleted" parameters leave the browser address, so a reload does not show the notice again.
 */
final class AdminDeletedArgsTest extends TestCase
{
	public function test_adds_the_deleted_parameters_and_keeps_the_others(): void
	{
		$menu = (new ReflectionClass(WCCR_Admin_Menu::class))->newInstanceWithoutConstructor();

		$this->assertSame(
			array('message', 'wccr_deleted', 'wccr_deleted_count'),
			$menu->add_removable_query_args(array('message'))
		);
	}
}
