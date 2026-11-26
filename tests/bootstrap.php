<?php
/**
 * Bootstrap for unit tests: pure-PHP rules, no WordPress loaded.
 */

define('ABSPATH', __DIR__ . '/');

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/includes/class-installer.php';
require_once dirname(__DIR__) . '/includes/snapshot/class-line-snapshot.php';
require_once dirname(__DIR__) . '/includes/purchase/class-partial-purchase-rule.php';
