<?php
/** GoTogether — driver trips page and its AJAX endpoints. */
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Driver;
use App\Models\Trip;

class TripController extends Controller
{
    private function driver(): array
    {
        return (new Driver())->findByUserId((int)Session::get('user_id'))
            ?? ['driver_id' => 0, 'availability' => 'offline', 'approval_status' => 'pending'];
    }

    public function index(Request $r): void
    {
        $driver = $this->driver();
        $trip = new Trip();
        $this->view('driver/trips', [
            'title' => 'My trips — GoTogether', 'section' => 'trips', 'driver' => $driver,
            'current' => $trip->current((int)$driver['driver_id']),
            'pending' => $driver['availability'] === 'available' ? $trip->pending() : [],
        ], 'dashboard');
    }

    /** AJAX: go online or offline. */
    public function availability(Request $r): void
    {
        $value = (string)$r->input('availability');
        $driver = $this->driver();
        if (!in_array($value, ['available', 'offline'], true) || $driver['approval_status'] !== 'approved' || $driver['availability'] === 'on_trip') {
            Response::error('You cannot change availability now.', 422);
        }
        (new Trip())->setAvailability((int)$driver['driver_id'], $value);
        Response::ok(['availability' => $value]);
    }

    /** AJAX: how many rides are waiting. */
    public function waiting(Request $r): void
    {
        $count = $this->driver()['availability'] === 'available' ? count((new Trip())->pending()) : 0;
        Response::ok(['count' => $count]);
    }

    public function accept(Request $r, int $id): void
    {
        $this->attempt(fn (Trip $t, int $driver, int $user) => $t->accept($id, $driver, $user), 'Ride accepted.');
    }

    public function advance(Request $r): void
    {
        $this->attempt(fn (Trip $t, int $driver, int $user) => $t->advance($driver, $user), 'Trip updated.');
    }

    private function attempt(callable $action, string $message): void
    {
        try {
            $action(new Trip(), (int)$this->driver()['driver_id'], (int)Session::get('user_id'));
            Session::flash('success', $message);
        } catch (\DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('/driver/trips');
    }
}
