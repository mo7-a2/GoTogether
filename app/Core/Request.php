<?php
/**
 * GoTogether — Request
 * Path: app/Core/Request.php
 *
 * Responsibility: read-only access to the current HTTP request: method, clean
 * path, query/body/JSON inputs, and headers.
 *
 * LAYOUT-AWARE PATH (P2 fix): the application must behave identically under
 *   1) the recommended vhost layout  → URL /passenger/dashboard
 *   2) the fallback htdocs layout    → URL /GoTogether/passenger/dashboard
 * The sub-folder prefix is derived from SCRIPT_NAME (…/GoTogether/public/index.php
 * → base "/GoTogether") and stripped from REQUEST_URI. Both layouts therefore
 * match the same route table, and /api/* detection works in both.
 *
 * Dependencies: none.
 */

declare(strict_types=1);

namespace App\Core;

class Request
{
    private ?array $json = null;

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function path(): string
    {
        return self::detectPath();
    }

    /**
     * Normalised request path WITHOUT the deployment base folder and without
     * the query string. Static so ErrorHandler can use the same logic.
     */
    public static function detectPath(): string
    {
        $uri  = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        $base = self::detectBase();
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }

        $path = rtrim($path, '/');
        return $path === '' ? '/' : $path;
    }

    /**
     * Deployment base folder derived from SCRIPT_NAME:
     *   vhost:    /index.php                  → ''            (no prefix)
     *   fallback: /GoTogether/public/index.php → /GoTogether
     */
    public static function detectBase(): string
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script === '') {
            return '';
        }
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');

        // The front controller lives in public/; the visible base folder is its parent.
        if ($base === '/public') {
            $base = '';
        } elseif (str_ends_with($base, '/public')) {
            $base = substr($base, 0, -strlen('/public'));
        }
        if ($base === '/' || $base === '.') {
            $base = '';
        }
        return $base;
    }

    /** A GET/POST field with a default (scalar only; arrays via raw()). */
    public function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_array($value) ? $default : $value;
    }

    /** Raw array input (e.g. multi-select). */
    public function raw(string $key): array
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? [];
        return is_array($value) ? $value : [];
    }

    /** Decoded JSON request body (for AJAX endpoints). */
    public function json(): array
    {
        if ($this->json === null) {
            $raw = file_get_contents('php://input');
            $decoded = $raw !== '' ? json_decode($raw, true) : null;
            $this->json = is_array($decoded) ? $decoded : [];
        }
        return $this->json;
    }

    /** Field lookup across JSON body first, then form/query. */
    public function any(string $key, mixed $default = null): mixed
    {
        $json = $this->json();
        if (array_key_exists($key, $json) && !is_array($json[$key])) {
            return $json[$key];
        }
        return $this->input($key, $default);
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$key]) ? (string)$_SERVER[$key] : null;
    }

    public function ip(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** True for JSON endpoints — uses the same base-aware path in both layouts. */
    public function isApi(): bool
    {
        return str_starts_with(self::detectPath(), '/api/');
    }
}
