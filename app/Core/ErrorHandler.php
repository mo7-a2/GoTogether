<?php
/**
 * GoTogether — Error handling
 * Path: app/Core/ErrorHandler.php
 *
 * Responsibility: convert warnings into exceptions, and render uncaught exceptions
 * as (a) a generic 500 page or JSON envelope and (b) an entry in storage/logs/app.log.
 * Internal details (paths, SQL, credentials) are logged, never echoed to users.
 *
 * Dependencies: Response, View (loaded lazily so this class can be used before
 * the autoloader finishes).
 */

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

class ErrorHandler
{
    private static bool $debug = false;
    private static string $logFile = '';

    public static function register(bool $debug, string $logFile): void
    {
        self::$debug = $debug;
        self::$logFile = $logFile;

        error_reporting(E_ALL);
        ini_set('display_errors', '0'); // never print PHP errors to the page
        ini_set('log_errors', '0');     // we do our own structured logging

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
    }

    public static function log(string $message): void
    {
        $line = sprintf('[%s] %s%s', date('Y-m-d H:i:s'), $message, PHP_EOL);
        $dir = dirname(self::$logFile !== '' ? self::$logFile : app_path('storage/logs/app.log'));
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(self::$logFile !== '' ? self::$logFile : app_path('storage/logs/app.log'), $line, FILE_APPEND);
    }

    /**
     * Render an uncaught exception.
     *
     * Design decision: response bodies NEVER contain exception details, even
     * in debug mode — during a live examination an error must not leak paths or
     * SQL fragments onto the projector. Debug mode therefore only affects how
     * much is written to storage/logs/app.log. Users always receive the generic
     * message + a log reference.
     */
    public static function handle(Throwable $e): void
    {
        self::log(sprintf(
            '%s: %s in %s:%d',
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));

        // Base-aware: works under both the vhost (/api/...) and fallback
        // (/GoTogether/api/...) layouts — same logic as routing.
        $isApi = str_starts_with(Request::detectPath(), '/api/');
        if ($isApi) {
            Response::json([
                'success' => false,
                'data'    => null,
                'message' => 'Server error.',
                'errors'  => null,
            ], 500);
            return;
        }

        http_response_code(500);
        try {
            View::renderError('500', [
                'title'  => 'Server error',
                'detail' => null, // never echoed — see docblock
            ]);
        } catch (Throwable) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html><body><h1>Server error</h1>'
                . '<p>An unexpected error occurred. Details were written to storage/logs/app.log.</p>'
                . '</body></html>';
        }
    }
}
