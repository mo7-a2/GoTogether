<?php
/**
 * GoTogether — CSRF guard
 * Path: app/Core/Csrf.php
 *
 * Responsibility: one token per session, exposed to forms/JS by P2, and a guard()
 * invoked by the Router for every POST before the controller runs. P1 installs the
 * guard in permissive mode (no tokens exist yet); P2 switches enforcement on by
 * issuing tokens, adding hidden fields and the X-CSRF-Token header for AJAX.
 *
 * Dependencies: Session, Request, Response.
 */

declare(strict_types=1);

namespace App\Core;

class Csrf
{
    private const KEY = '_csrf_token';

    /** Whether enforcement is active (enabled in P2 when tokens are issued). */
    private static bool $enforced = false;

    public static function enable(): void
    {
        self::$enforced = true;
    }

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }
        return $token;
    }

    public static function rotate(): string
    {
        Session::forget(self::KEY);
        return self::token();
    }

    /** Called by the Router on every POST route. */
    public static function guard(Request $request): void
    {
        if (!self::$enforced) {
            return; // P1: permissive (no forms with tokens exist yet)
        }

        $sent = $request->input('_token') ?? $request->header('X-CSRF-Token');
        $expected = Session::get(self::KEY);

        if (!is_string($expected) || !is_string($sent) || !hash_equals($expected, $sent)) {
            if ($request->isApi()) { // base-aware via Request::isApi()
                Response::error('CSRF token missing or invalid.', 419);
            }
            http_response_code(419);
            View::renderError('419');
        }
    }
}
