<?php
/**
 * GoTogether — Authentication middleware
 * Path: app/Middleware/AuthMiddleware.php
 *
 * Responsibility: refuse access to protected routes for guests. Redirects HTML
 * requests to the login page (remembering the intended URL for AUTH-07) and
 * returns a JSON 401 for API requests.
 *
 * Dependencies: Session, Request, Response. Ran by Router for protected routes.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware
{
    public static function handle(Request $request): void
    {
        if (Session::get('user_id') !== null) {
            return;
        }

        if ($request->isApi()) {
            Response::error('Authentication required.', 401);
        }

        Session::set('intended_url', $request->path());
        Session::flash('error', 'Please log in to continue.');
        Response::redirect(url('/login'));
    }
}
