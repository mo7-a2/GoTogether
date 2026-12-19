<?php
/**
 * GoTogether — Shared test bootstrap
 * Path: tests/bootstrap_test.php
 *
 * Responsibility: boot the framework for CLI tests. Error handling is registered
 * but exceptions are NOT caught here so assertions fail loudly.
 * Loads config/database.php if present; otherwise falls back to the local SQLite
 * test configuration (config/database.test.sqlite.php) created by tests/test_env.php.
 */

declare(strict_types=1);

if (!defined('GT_BASE_PATH')) {
    define('GT_BASE_PATH', dirname(__DIR__));
}

require GT_BASE_PATH . '/app/Core/bootstrap.php';

$GLOBALS['gt_config'] = require GT_BASE_PATH . '/config/app.php';

date_default_timezone_set($GLOBALS['gt_config']['timezone']);

App\Core\ErrorHandler::register(false, app_path('storage/logs/app.log'));
