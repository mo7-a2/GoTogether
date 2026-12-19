<?php
/**
 * GoTogether — Ride model
 * Path: app/Models/Ride.php
 *
 * P2 scope: aggregate queries for the role dashboards. Booking, matching and
 * the workflow arrive in P3/P4 (methods will be added, not renamed).
 *
 * Dependencies: App\Core\Model.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Ride extends Model
{
    /** Deterministic status order used by dashboards. */
    public const STATUSES = ['pending', 'accepted', 'driver_arriving', 'in_progress', 'completed', 'cancelled'];

    /** @return array<string,int> every status → count (0-filled) */
    public function countsByStatus(): array
    {
        $out = array_fill_keys(self::STATUSES, 0);
        foreach ($this->fetchAll('SELECT status, COUNT(*) AS total FROM rides GROUP BY status') as $row) {
            $out[$row['status']] = (int)$row['total'];
        }
        return $out;
    }

    public function countsForPassenger(int $passengerId): array
    {
        $byStatus = array_fill_keys(self::STATUSES, 0);
        foreach ($this->fetchAll(
            'SELECT status, COUNT(*) AS total FROM rides WHERE passenger_id = ? GROUP BY status',
            [$passengerId]
        ) as $row) {
            $byStatus[$row['status']] = (int)$row['total'];
        }

        return [
            'total'     => array_sum($byStatus),
            'active'    => $byStatus['pending'] + $byStatus['accepted'] + $byStatus['driver_arriving'] + $byStatus['in_progress'],
            'completed' => $byStatus['completed'],
            'cancelled' => $byStatus['cancelled'],
            'by_status' => $byStatus,
        ];
    }

    public function countsForDriver(int $driverId): array
    {
        $byStatus = array_fill_keys(self::STATUSES, 0);
        foreach ($this->fetchAll(
            'SELECT status, COUNT(*) AS total FROM rides WHERE driver_id = ? GROUP BY status',
            [$driverId]
        ) as $row) {
            $byStatus[$row['status']] = (int)$row['total'];
        }

        return [
            'completed' => $byStatus['completed'],
            'active'    => $byStatus['accepted'] + $byStatus['driver_arriving'] + $byStatus['in_progress'],
        ];
    }

    /** The passenger's current non-terminal ride, or null. */
    public function activeForPassenger(int $passengerId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM rides
             WHERE passenger_id = ? AND status IN ('pending','accepted','driver_arriving','in_progress')
             ORDER BY requested_at DESC LIMIT 1",
            [$passengerId]
        );
    }

    /**
     * Number of pending rides visible to this driver's queue
     * (excluding rides the driver already declined). Full matching in P4.
     */
    public function pendingQueueSize(int $driverId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM rides r
             WHERE r.status = \'pending\'
               AND NOT EXISTS (SELECT 1 FROM ride_declines d
                               WHERE d.ride_id = r.ride_id AND d.driver_id = ?)',
            [$driverId]
        );
        return (int)($row['total'] ?? 0);
    }
}
