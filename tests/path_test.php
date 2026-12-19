<?php
/**
 * GoTogether — Deployment-layout path tests (P2 fix verification)
 * Path: tests/path_test.php
 * Run:  php tests/path_test.php
 *
 * Proves that Request::detectPath()/detectBase() behave identically under:
 *   - the recommended vhost layout   (SCRIPT_NAME=/index.php)
 *   - the fallback htdocs layout     (SCRIPT_NAME=/GoTogether/public/index.php)
 * and that /api/* detection is base-aware (used by ErrorHandler and Csrf).
 */

declare(strict_types=1);

if (!defined('GT_BASE_PATH')) {
    define('GT_BASE_PATH', dirname(__DIR__));
}
require GT_BASE_PATH . '/app/Core/bootstrap.php';

use App\Core\Request;

$passes = 0;
$fails  = 0;

function scenario(string $label, array $server, string $expectedPath, string $expectedBase): void
{
    global $passes, $fails;
    $_SERVER['SCRIPT_NAME'] = $server['SCRIPT_NAME'];
    $_SERVER['REQUEST_URI'] = $server['REQUEST_URI'];

    $path = Request::detectPath();
    $base = Request::detectBase();
    $ok = ($path === $expectedPath && $base === $expectedBase);
    if ($ok) {
        $passes++;
        echo "  PASS  {$label}  [path={$path}, base='" . $base . "']" . PHP_EOL;
    } else {
        $fails++;
        echo "  FAIL  {$label}  expected [path={$expectedPath}, base='{$expectedBase}'] got [path={$path}, base='{$base}']" . PHP_EOL;
    }
}

echo "== Deployment-layout path tests ==\n\n";

// --- Recommended vhost layout: nothing to strip -------------------------------
scenario('vhost home',        ['SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/'], '/', '');
scenario('vhost route',       ['SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/passenger/dashboard'], '/passenger/dashboard', '');
scenario('vhost api route',   ['SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/api/rides/5/track?x=1'], '/api/rides/5/track', '');
scenario('vhost trailing /',  ['SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/login/'], '/login', '');

// --- Fallback htdocs layout: /GoTogether prefix is stripped -------------------
scenario('fallback home',     ['SCRIPT_NAME' => '/GoTogether/public/index.php', 'REQUEST_URI' => '/GoTogether/'], '/', '/GoTogether');
scenario('fallback route',    ['SCRIPT_NAME' => '/GoTogether/public/index.php', 'REQUEST_URI' => '/GoTogether/passenger/dashboard'], '/passenger/dashboard', '/GoTogether');
scenario('fallback api route',['SCRIPT_NAME' => '/GoTogether/public/index.php', 'REQUEST_URI' => '/GoTogether/api/rides/5/track'], '/api/rides/5/track', '/GoTogether');
scenario('fallback no slash', ['SCRIPT_NAME' => '/GoTogether/public/index.php', 'REQUEST_URI' => '/GoTogether'], '/', '/GoTogether');

// --- /api detection is base-aware ---------------------------------------------
$_SERVER['SCRIPT_NAME'] = '/GoTogether/public/index.php';
$_SERVER['REQUEST_URI'] = '/GoTogether/api/rides';
$isApi = (new Request())->isApi();
if ($isApi) { $passes++; echo "  PASS  fallback /api detected as API" . PHP_EOL; }
else { $fails++; echo "  FAIL  fallback /api NOT detected" . PHP_EOL; }

$_SERVER['SCRIPT_NAME'] = '/GoTogether/public/index.php';
$_SERVER['REQUEST_URI'] = '/GoTogether/passenger/dashboard';
$isApi = (new Request())->isApi();
if (!$isApi) { $passes++; echo "  PASS  fallback page not detected as API" . PHP_EOL; }
else { $fails++; echo "  FAIL  fallback page wrongly detected as API" . PHP_EOL; }

echo PHP_EOL . "Result: {$passes} passed, {$fails} failed." . PHP_EOL;
exit($fails === 0 ? 0 : 1);
