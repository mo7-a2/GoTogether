<?php
/**
 * GoTogether — Driver model
 * Path: app/Models/Driver.php
 *
 * P2 scope: profile lookup and dashboard counters. Matching, availability
 * updates and uploads arrive in P4.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Driver extends Model
{
    public function findByUserId(int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM drivers WHERE user_id = ?', [$userId]);
    }

    public function findById(int $driverId): ?array
    {
        return $this->fetchOne('SELECT * FROM drivers WHERE driver_id = ?', [$driverId]);
    }

    /** Drivers eligible for the backend matching pool (approved + available). */
    public function availableCount(): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM drivers WHERE approval_status = 'approved' AND availability = 'available'"
        );
        return (int)($row['total'] ?? 0);
    }

    public function pendingApprovalCount(): int
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM drivers WHERE approval_status = 'pending'");
        return (int)($row['total'] ?? 0);
    }
}
