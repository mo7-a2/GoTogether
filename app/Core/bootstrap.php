<?php
/**
 * GoTogether — Bootstrap
 * Path: app/Core/bootstrap.php
 *
 * Responsibility: (1) PSR-4 style autoloader for the App\ namespace mapped to
 * app/; (2) global escaping helper e(); (3) base-aware URL helper url() so the
 * same views work under the vhost layout and the /GoTogether/ fallback layout;
 * (4) small path helper. Loaded by the front controller before anything else.
 *
 * Dependencies: none. Must not touch the database.
 */

declare(strict_types=1);

if (!defined('GT_BASE_PATH')) {
    define('GT_BASE_PATH', dirname(__DIR__, 2));
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = GT_BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (!function_exists('e')) {
    /**
     * Escape a value for safe HTML output (XSS defence).
     * Every dynamic value printed inside a view goes through this helper.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Build an application URL that works in BOTH deployment layouts.
     *   vhost:    url('/login')  → /login
     *   fallback: url('/login')  → /GoTogether/login
     * Absolute URLs (http/https) pass through unchanged.
     */
    function url(string $path = '/'): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }
        $base = App\Core\Request::detectBase();
        $path = '/' . ltrim($path, '/');
        return ($base === '' ? '' : $base) . ($path === '/' ? '/' : $path);
    }
}

if (!function_exists('asset')) {
    /** Same as url() but semantically for assets (css/js/images/uploads). */
    function asset(string $path): string
    {
        return url('/' . ltrim($path, '/'));
    }
}

if (!function_exists('app_path')) {
    /** Absolute filesystem path helper. */
    function app_path(string $relative = ''): string
    {
        return GT_BASE_PATH . ($relative !== '' ? '/' . ltrim($relative, '/') : '');
    }
}
