<?php
/**
 * GoTogether — CSRF middleware (route-level)
 * Path: app/Middleware/CsrfMiddleware.php
 *
 * Responsibility: reuse the central Csrf::guard() for routes that declare it
 * explicitly. The Router already guards every POST; this class exists so a route
 * can be explicit and so the middleware chain is uniform.
 *
 * Dependencies: Csrf, Request.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Request;

class CsrfMiddleware
{
    public static function handle(Request $request): void
    {
        Csrf::guard($request);
    }
}
