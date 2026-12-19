<?php
/**
 * GoTogether — Role (authorization) middleware
 * Path: app/Middleware/RoleMiddleware.php
 *
 * Responsibility: restrict a route to one or more roles. The role comes ONLY
 * from the session (set at login); request parameters are never trusted.
 * Failure: HTML → 403 page; API → JSON 403 envelope.
 *
 * Routes declare roles like:  $router->get('/admin/users', 'AdminController@users',
 *                              ['App\Middleware\AuthMiddleware', ['App\Middleware\RoleMiddleware', 'admin']]);
 *
 * The Router passes the role list from the route definition.
 *
 * Dependencies: Session, Request, Response, View.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

class RoleMiddleware
{
    /**
     * @param string|array<int,string> ...$roles allowed roles for the route.
     * Routes may pass one role ('admin') or several ('operations', 'admin').
     */
    public static function handle(Request $request, string|array ...$roles): void
    {
        $allowed = [];
        foreach ($roles as $entry) {
            $allowed = array_merge($allowed, is_array($entry) ? $entry : [$entry]);
        }
        $role = Session::get('role');

        if ($role !== null && in_array($role, $allowed, true)) {
            return;
        }

        if ($request->isApi()) {
            Response::error('You are not allowed to perform this action.', 403);
        }

        http_response_code(403);
        View::renderError('403', ['title' => 'Access denied']);
    }
}
