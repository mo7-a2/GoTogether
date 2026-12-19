<?php
/**
 * GoTogether — Guest middleware
 * Path: app/Middleware/GuestMiddleware.php
 *
 * Responsibility: login/register pages are for guests only. Authenticated users
 * are redirected to the dashboard of their own role (session role — never input).
 *
 * Dependencies: Session, Response.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class GuestMiddleware
{
    public static function handle(Request $request): void
    {
        $role = Session::get('role');
        if ($role === null) {
            return;
        }
        Response::redirect(url(match ($role) {
            'passenger'  => '/passenger/dashboard',
            'driver'     => '/driver/dashboard',
            'operations' => '/operations/dashboard',
            'admin'      => '/admin/dashboard',
            default      => '/',
        }));
    }
}
