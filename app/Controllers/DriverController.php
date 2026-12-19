<?php
/**
 * GoTogether — Driver controller (P2: dashboard only)
 * Path: app/Controllers/DriverController.php
 *
 * Responsibility: R16 driver dashboard with live profile data (approval status,
 * availability, rating, trip count) and pending-queue size. Matching, queue,
 * status updates and uploads arrive in P4.
 *
 * Dependencies: Driver model, Ride model counts.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;

class DriverController extends Controller
{
    public function dashboard(Request $request): void
    {
        $userId = (int)Session::get('user_id');

        $driver = null;
        $queueSize = 0;
        $counts = ['completed' => 0, 'active' => 0];

        try {
            $driver = (new \App\Models\Driver())->findByUserId($userId);
            if ($driver !== null) {
                $rides = new \App\Models\Ride();
                $queueSize = $driver['approval_status'] === 'approved' && $driver['availability'] === 'available'
                    ? $rides->pendingQueueSize((int)$driver['driver_id'])
                    : 0;
                $counts = $rides->countsForDriver((int)$driver['driver_id']);
            }
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log('Driver dashboard data unavailable: ' . $e->getMessage());
        }

        $this->view('driver/dashboard', [
            'title'     => 'Driver dashboard — GoTogether',
            'section'   => 'dashboard',
            'driver'    => $driver,
            'queueSize' => $queueSize,
            'counts'    => $counts,
        ], 'dashboard');
    }
}
