<?php
/**
 * GoTogether — Payment model
 * Path: app/Models/Payment.php
 *
 * P2 scope: simulated-revenue aggregate for the admin dashboard. Payment
 * creation/settlement arrive in P3/P4.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Payment extends Model
{
    /**
     * Total of SIMULATED settled payments (status = simulated_paid).
     * The UI labels this as simulated revenue — no real money is involved.
     */
    public function simulatedRevenue(): string
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE status = 'simulated_paid'"
        );
        return number_format((float)($row['total'] ?? 0), 2, '.', '');
    }
}
