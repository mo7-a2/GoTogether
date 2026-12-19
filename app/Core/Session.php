<?php
/**
 * GoTogether — Session
 * Path: app/Core/Session.php
 *
 * Responsibility: start the PHP session with hardened cookie parameters and offer
 * thin get/set/regenerate/destroy helpers used from P2 onward. The session is the
 * only source of user identity and role (never request parameters).
 *
 * Dependencies: none.
 */

declare(strict_types=1);

namespace App\Core;

class Session
{
    public static function start(array $options = []): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // After destroy()+start() (logout), headers may already be sent;
        // starting a session then would emit a warning we must not turn into
        // a fatal ErrorException in our error handler.
        if (headers_sent()) {
            $_SESSION = $_SESSION ?? [];
            return;
        }

        session_name((string)($options['name'] ?? 'GOTOGETHER_SID'));
        session_set_cookie_params([
            'lifetime' => (int)($options['lifetime'] ?? 0),
            'path'     => '/',
            'domain'   => '',
            'secure'   => (bool)($options['secure'] ?? false),
            'httponly' => (bool)($options['httponly'] ?? true),
            'samesite' => (string)($options['samesite'] ?? 'Lax'),
        ]);
        @session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Store a one-shot flash message (key: success|error|info). */
    public static function flash(string $key, string $message): void
    {
        $_SESSION['_flash'][$key] = $message;
    }

    /** Read and clear all flash messages. */
    public static function pullFlash(): array
    {
        $flash = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($flash) ? $flash : [];
    }

    /** Remembered form input after a failed validation (one-shot). */
    public static function setOld(array $input): void
    {
        $_SESSION['_old'] = $input;
    }

    public static function pullOld(): array
    {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return is_array($old) ? $old : [];
    }

    /** Field errors after a failed validation (one-shot). */
    public static function setErrors(array $errors): void
    {
        $_SESSION['_errors'] = $errors;
    }

    public static function pullErrors(): array
    {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
        return is_array($errors) ? $errors : [];
    }

    /** Rotate the session id (used at login/logout to prevent fixation). */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
    }
}
