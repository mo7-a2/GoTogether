<?php
/**
 * GoTogether — Operations controller (P2: dashboard only)
 * Path: app/Controllers/OperationsController.php
 *
 * Responsibility: R24 operations dashboard: live ride counts by status, open
 * complaints, available drivers. Monitoring pages (R25–R29) arrive in P5/P6.
 *
 * Dependencies: Ride model stats, Complaint model counts, Driver model counts.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

class OperationsController extends Controller
{
    public function dashboard(Request $request): void
    {
        $stats = [
            'pending' => 0, 'accepted' => 0, 'driver_arriving' => 0,
            'in_progress' => 0, 'completed' => 0, 'cancelled' => 0,
        ];
        $openComplaints = 0;
        $availableDrivers = 0;

        try {
            $stats = (new \App\Models\Ride())->countsByStatus();
            $openComplaints = (new \App\Models\Complaint())->openCount();
            $availableDrivers = (new \App\Models\Driver())->availableCount();
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log('Operations dashboard data unavailable: ' . $e->getMessage());
        }

        $this->view('operations/dashboard', [
            'title'           => 'Operations dashboard — GoTogether',
            'section'         => 'dashboard',
            'stats'           => $stats,
            'openComplaints'  => $openComplaints,
            'availableDrivers' => $availableDrivers,
        ], 'dashboard');
    }
}
