<?php
/** GoTogether — driver side of a ride: availability, accept, status steps. */
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

class Trip extends Model
{
    public const NEXT = ['accepted' => 'driver_arriving', 'driver_arriving' => 'in_progress', 'in_progress' => 'completed'];

    public function pending(): array
    {
        return $this->fetchAll("SELECT * FROM rides WHERE status='pending' ORDER BY ride_id DESC");
    }

    public function current(int $driver): ?array
    {
        return $this->fetchOne("SELECT * FROM rides WHERE driver_id=? AND status IN ('accepted','driver_arriving','in_progress')", [$driver]);
    }

    public function setAvailability(int $driver, string $value): void
    {
        $this->execute("UPDATE drivers SET availability=? WHERE driver_id=? AND approval_status='approved' AND availability<>'on_trip'",
            [$value, $driver]);
    }

    public function accept(int $ride, int $driver, int $user): void
    {
        $this->transaction(function () use ($ride, $driver, $user): void {
            $car = $this->fetchOne("SELECT v.vehicle_id FROM drivers d JOIN vehicles v ON v.driver_id=d.driver_id
                WHERE d.driver_id=? AND d.approval_status='approved' AND d.availability='available' AND v.status='active'", [$driver]);
            if (!$car || $this->current($driver)) {
                throw new \DomainException('Set yourself available first. You need an active vehicle and no open trip.');
            }
            // The status condition means only ONE driver can win the same ride.
            $rows = $this->execute("UPDATE rides SET status='accepted', driver_id=?, vehicle_id=?, accepted_at=CURRENT_TIMESTAMP
                WHERE ride_id=? AND status='pending'", [$driver, $car['vehicle_id'], $ride]);
            if ($rows !== 1) {
                throw new \DomainException('This ride is no longer waiting for a driver.');
            }
            $this->execute("UPDATE drivers SET availability='on_trip' WHERE driver_id=?", [$driver]);
            $this->history($ride, 'pending', 'accepted', $user);
        });
    }

    public function advance(int $driver, int $user): void
    {
        $this->transaction(function () use ($driver, $user): void {
            $ride = $this->current($driver);
            if (!$ride) {
                throw new \DomainException('You have no open trip.');
            }
            $from = $ride['status'];
            $to = self::NEXT[$from];
            $stamp = ['in_progress' => ', started_at=CURRENT_TIMESTAMP', 'completed' => ', completed_at=CURRENT_TIMESTAMP'][$to] ?? '';
            if ($this->execute("UPDATE rides SET status=?$stamp WHERE ride_id=? AND status=?", [$to, $ride['ride_id'], $from]) !== 1) {
                throw new \DomainException('The ride changed. Refresh the page.');
            }
            if ($to === 'completed') {
                $this->execute("UPDATE payments SET status='simulated_paid' WHERE ride_id=?", [$ride['ride_id']]);
                $this->execute("UPDATE drivers SET availability='available', total_trips=total_trips+1 WHERE driver_id=?", [$driver]);
            }
            $this->history((int)$ride['ride_id'], $from, $to, $user);
        });
    }

    private function history(int $ride, string $from, string $to, int $user): void
    {
        $this->execute('INSERT INTO ride_status_history (ride_id, from_status, to_status, changed_by, note) VALUES (?,?,?,?,?)',
            [$ride, $from, $to, $user, 'Updated by driver']);
    }
}
