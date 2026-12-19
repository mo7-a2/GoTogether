<?php
/**
 * GoTogether — Passenger controller (P2: dashboard only)
 * Path: app/Controllers/PassengerController.php
 *
 * Responsibility: R8 passenger dashboard with the passenger's real ride summary
 * (counts by status from the DB) and active ride card. Booking (R9–R13) arrives
 * in P3.
 *
 * Dependencies: Ride model (counts), Session identity via middleware.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;

class PassengerController extends Controller
{
    public function dashboard(Request $request): void
    {
        $userId = (int)Session::get('user_id');

        $counts = ['total' => 0, 'active' => 0, 'completed' => 0, 'cancelled' => 0];
        $activeRide = null;

        try {
            $ride = new \App\Models\Ride();
            $counts = $ride->countsForPassenger($userId);
            $activeRide = $ride->activeForPassenger($userId);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log('Passenger dashboard data unavailable: ' . $e->getMessage());
        }

        $this->view('passenger/dashboard', [
            'title'      => 'Passenger dashboard — GoTogether',
            'section'    => 'dashboard',
            'counts'     => $counts,
            'activeRide' => $activeRide,
        ], 'dashboard');
    }
}
