<?php
/**
 * GoTogether — Home controller
 * Path: app/Controllers/HomeController.php
 *
 * Responsibility: R1 public landing page (city label from settings, live
 * demonstration counters), the P1 status view for boot verification, and the
 * /health JSON endpoint used by automated tests.
 *
 * Dependencies: Core\Controller, Core\Response, Core\Database, Models\User, Models\Setting.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Models\Setting;
use App\Models\User;

class HomeController extends Controller
{
    /** R1 — public landing page. */
    public function index(): void
    {
        // Landing must work even before/without a DB; degrade gracefully.
        $isDbUp = true;
        $city = 'Badr City';
        $region = 'Cairo, Egypt';
        $counts = ['passenger' => 0, 'driver' => 0, 'operations' => 0, 'admin' => 0];

        try {
            $settings = new Setting();
            $city = $settings->get('city_name', $city);
            $region = $settings->get('city_region', $region);
            $counts = (new User())->countByRole();
        } catch (\Throwable $e) {
            $isDbUp = false;
            \App\Core\ErrorHandler::log('Landing page degraded (no DB): ' . $e->getMessage());
        }

        $this->view('public/home', [
            'title'  => 'GoTogether — Ride booking in ' . $city,
            'city'   => $city,
            'region' => $region,
            'counts' => $counts,
            'isDbUp' => $isDbUp,
        ]);
    }

    /** GET /health — JSON sanity endpoint for tests (not a user-facing route). */
    public function health(): void
    {
        $db = ['ok' => false, 'driver' => null, 'error' => null];
        try {
            $instance = Database::getInstance();
            $instance->pdo()->query('SELECT 1');
            $db = ['ok' => true, 'driver' => $instance->driver(), 'error' => null];
        } catch (\Throwable) {
            $db['error'] = 'Connection failed (see app log)';
        }

        Response::ok([
            'app'   => 'GoTogether',
            'phase' => 'P2',
            'php'   => PHP_VERSION,
            'db'    => $db,
            'base'  => \App\Core\Request::detectBase(),
        ]);
    }
}
