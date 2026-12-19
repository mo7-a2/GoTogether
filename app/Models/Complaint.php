<?php
/**
 * GoTogether — Complaint model
 * Path: app/Models/Complaint.php
 *
 * P2 scope: open-complaint counter (archived rows are excluded). Submission
 * and resolution arrive in P5.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Complaint extends Model
{
    /** Complaints still needing attention; archived ones (R52) are excluded. */
    public function openCount(): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM complaints
             WHERE is_archived = 0 AND status IN ('open','under_review')"
        );
        return (int)($row['total'] ?? 0);
    }

    public function mine(int $user): array
    {
        return $this->fetchAll('SELECT * FROM complaints WHERE complainant_id=? AND is_archived=0 ORDER BY complaint_id DESC', [$user]);
    }

    /** Own, still-open complaint only; otherwise null. */
    public function editable(int $id, int $user): ?array
    {
        return $this->fetchOne("SELECT * FROM complaints WHERE complaint_id=? AND complainant_id=? AND status='open' AND is_archived=0", [$id, $user]);
    }

    public function save(?int $id, int $user, string $category, string $subject, string $text): void
    {
        if ($id) {
            $this->execute("UPDATE complaints SET category=?, subject=?, description=? WHERE complaint_id=? AND complainant_id=? AND status='open'",
                [$category, $subject, $text, $id, $user]);
            return;
        }
        $this->insert('INSERT INTO complaints (complainant_id, category, subject, description) VALUES (?,?,?,?)',
            [$user, $category, $subject, $text]);
    }

    /** Soft delete: the row is kept for the operations history. */
    public function archive(int $id, int $user): void
    {
        $this->execute("UPDATE complaints SET is_archived=1 WHERE complaint_id=? AND complainant_id=? AND status='open'", [$id, $user]);
    }
}
