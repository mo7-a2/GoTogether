<?php
/**
 * GoTogether — Response
 * Path: app/Core/Response.php
 *
 * Responsibility: send JSON (standard envelope) and redirects, and print the
 * front controller's P1 status page. Views are rendered through View.
 *
 * Envelope: { success: bool, data: mixed, message: string, errors: object|null }
 * Codes: 200 ok, 201 created, 400 malformed, 401 unauthenticated, 403 forbidden,
 *        404 not found, 409 conflict, 419 CSRF, 422 validation, 500 server error.
 *
 * Dependencies: none.
 */

declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function ok(mixed $data = null, string $message = 'OK', int $status = 200): void
    {
        self::json(['success' => true, 'data' => $data, 'message' => $message, 'errors' => null], $status);
    }

    public static function error(string $message, int $status = 400, ?array $errors = null): void
    {
        self::json(['success' => false, 'data' => null, 'message' => $message, 'errors' => $errors], $status);
    }

    public static function redirect(string $url): void
    {
        header('Location: ' . $url, true, 302);
        exit;
    }
}
