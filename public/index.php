<?php
/**
 * GoTogether — Front Controller
 * Path: public/index.php
 *
 * Responsibility: the single HTTP entry point. Loads configuration, registers the
 * autoloader, installs error handling, and hands the request to the App class,
 * which dispatches through the Router. No business logic lives here.
 *
 * Dependencies: app/Core/bootstrap.php (autoloader + helpers), config/app.php,
 *               App\Core\App, routes/web.php, routes/api.php
 */

declare(strict_types=1);

define('GT_BASE_PATH', dirname(__DIR__));

require GT_BASE_PATH . '/app/Core/bootstrap.php';

use App\Core\App;

$config = require GT_BASE_PATH . '/config/app.php';

$app = new App($config);
$app->run();
