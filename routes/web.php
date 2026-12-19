<?php
/**
 * GoTogether — Route table (web pages)
 * Path: routes/web.php
 *
 * P2 registers R1–R8 + R16 + R24 + R30 + R7. Each route declares its middleware:
 *   - public pages: none
 *   - guest-only pages (login/register): GuestMiddleware
 *   - protected pages: AuthMiddleware + RoleMiddleware(role list)
 * Role checks are server-side; hiding navigation is only cosmetic.
 *
 * Later phases register their routes when their handlers exist (unregistered
 * URLs → 404, never fatal errors).
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\RoleMiddleware;

// --- Public ------------------------------------------------------------------
$router->get('/', 'HomeController@index');                 // R1 landing
$router->get('/health', 'HomeController@health');          // dev/test aid (not a planned route)
// R2 /alternative-transport registers in P5 when HomeController@alternatives exists.

// --- Authentication (guest only) ----------------------------------------------
$router->get('/login', 'AuthController@showLogin', [GuestMiddleware::class]);    // R3
$router->post('/login', 'AuthController@login', [GuestMiddleware::class]);       // R4
$router->get('/register', 'AuthController@showRegister', [GuestMiddleware::class]); // R5
$router->post('/register', 'AuthController@register', [GuestMiddleware::class]);    // R6

// --- Logout (authenticated, POST only) -----------------------------------------
$router->post('/logout', 'AuthController@logout', [AuthMiddleware::class]);      // R7

// --- Role dashboards -------------------------------------------------------------
$router->get('/passenger/dashboard', 'PassengerController@dashboard',
    [AuthMiddleware::class, [RoleMiddleware::class, 'passenger']]);               // R8
$router->get('/driver/dashboard', 'DriverController@dashboard',
    [AuthMiddleware::class, [RoleMiddleware::class, 'driver']]);                  // R16
$router->get('/operations/dashboard', 'OperationsController@dashboard',
    [AuthMiddleware::class, [RoleMiddleware::class, 'operations']]);              // R24
$router->get('/admin/dashboard', 'AdminController@dashboard',
    [AuthMiddleware::class, [RoleMiddleware::class, 'admin']]);                   // R30

// --- Passenger rides: CRUD + AJAX ---------------------------------------------
$passenger = [AuthMiddleware::class, [RoleMiddleware::class, 'passenger']];
$router->get('/passenger/book', 'RideController@create', $passenger);
$router->post('/passenger/book', 'RideController@store', $passenger);
$router->get('/passenger/rides', 'RideController@index', $passenger);
$router->get('/passenger/rides/{id}', 'RideController@show', $passenger);
$router->get('/passenger/rides/{id}/edit', 'RideController@edit', $passenger);
$router->post('/passenger/rides/{id}/edit', 'RideController@update', $passenger);
$router->post('/passenger/rides/{id}/cancel', 'RideController@cancel', $passenger);
$router->post('/api/fare/estimate', 'RideController@estimate', $passenger);
$router->get('/api/passenger/rides/{id}/status', 'RideController@status', $passenger);

// --- Complaints (passenger and driver) ----------------------------------------
$members = [AuthMiddleware::class, [RoleMiddleware::class, 'passenger', 'driver']];
$router->get('/complaints', 'ComplaintController@index', $members);
$router->post('/complaints', 'ComplaintController@store', $members);
$router->get('/complaints/{id}/edit', 'ComplaintController@index', $members);
$router->post('/complaints/{id}/edit', 'ComplaintController@store', $members);
$router->post('/complaints/{id}/delete', 'ComplaintController@delete', $members);

// --- Profile photo upload (any signed-in user) --------------------------------
$router->get('/profile', 'ProfileController@show', [AuthMiddleware::class]);
$router->post('/profile/photo', 'ProfileController@upload', [AuthMiddleware::class]);

// --- Driver trips -------------------------------------------------------------
$driverOnly = [AuthMiddleware::class, [RoleMiddleware::class, 'driver']];
$router->get('/driver/trips', 'TripController@index', $driverOnly);
$router->post('/driver/trips/advance', 'TripController@advance', $driverOnly);
$router->post('/driver/trips/{id}/accept', 'TripController@accept', $driverOnly);
$router->post('/api/driver/availability', 'TripController@availability', $driverOnly);
$router->get('/api/driver/waiting', 'TripController@waiting', $driverOnly);

// --- Staff screens, ratings, alternatives -------------------------------------
$admin = [AuthMiddleware::class, [RoleMiddleware::class, 'admin']];
$staff = [AuthMiddleware::class, [RoleMiddleware::class, 'operations', 'admin']];
$members = [AuthMiddleware::class, [RoleMiddleware::class, 'passenger', 'driver']];
$router->get('/admin/users', 'ManageController@users', $admin);
$router->post('/admin/users/{id}', 'ManageController@updateUser', $admin);
$router->get('/admin/fare-settings', 'ManageController@fare', $admin);
$router->post('/admin/fare-settings', 'ManageController@saveFare', $admin);
$router->get('/operations/rides', 'ManageController@rides', $staff);
$router->get('/operations/complaints', 'ManageController@complaints', $staff);
$router->post('/operations/complaints/{id}', 'ManageController@review', $staff);
$router->get('/ratings', 'ManageController@ratings', $members);
$router->post('/ratings/{id}', 'ManageController@rate', $members);
$router->get('/alternative-transport', 'ManageController@alternatives', [AuthMiddleware::class]);
