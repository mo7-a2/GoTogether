<?php
/**
 * GoTogether — Administrator controller (P2: dashboard only)
 * Path: app/Controllers/AdminController.php
 *
 * Responsibility: R30 admin dashboard: users by role, rides by status, simulated
 * revenue, pending driver approvals, open complaints, city setting. Full
 * management routes (R31–R52) arrive in P6.
 *
 * Dependencies: User/Driver/Ride/Payment/Complaint/Setting models.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Complaint;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Ride;
use App\Models\Setting;
use App\Models\User;

class AdminController extends Controller
{
    public function dashboard(Request $request): void
    {
        $roles = ['passenger' => 0, 'driver' => 0, 'operations' => 0, 'admin' => 0];
        $rideStats = [
            'pending' => 0, 'accepted' => 0, 'driver_arriving' => 0,
            'in_progress' => 0, 'completed' => 0, 'cancelled' => 0,
        ];
        $revenue = '0.00';
        $openComplaints = 0;
        $pendingDrivers = 0;
        $city = 'Badr City';
        $currency = 'EGP';

        try {
            $roles = (new User())->countByRole();
            $rideStats = (new Ride())->countsByStatus();
            $revenue = (new Payment())->simulatedRevenue();
            $openComplaints = (new Complaint())->openCount();
            $pendingDrivers = (new Driver())->pendingApprovalCount();
            $settings = new Setting();
            $city = $settings->get('city_name', $city);
            $currency = $settings->get('currency_display', $currency);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log('Admin dashboard data unavailable: ' . $e->getMessage());
        }

        $this->view('admin/dashboard', [
            'title'           => 'Admin dashboard — GoTogether',
            'section'         => 'dashboard',
            'roles'           => $roles,
            'rideStats'       => $rideStats,
            'revenue'         => $revenue,
            'currency'        => $currency,
            'openComplaints'  => $openComplaints,
            'pendingDrivers'  => $pendingDrivers,
            'city'            => $city,
        ], 'dashboard');
    }
}
