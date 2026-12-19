<?php
/** GoTogether — staff screens, ratings and alternative transport. */
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

class Backoffice extends Model
{
    public const FARE = ['base_fare', 'price_per_km', 'price_per_minute', 'booking_fee', 'service_fee_percent', 'min_fare'];

    public function users(): array
    {
        return $this->fetchAll('SELECT user_id, full_name, email, role, account_status FROM users ORDER BY user_id');
    }

    /** Driver accounts keep their role: they depend on licence and vehicle rows. */
    public function updateUser(int $id, string $role, string $status): void
    {
        $this->execute("UPDATE users SET role = CASE WHEN role='driver' THEN role ELSE ? END, account_status=? WHERE user_id=?",
            [$role, $status, $id]);
    }

    public function fare(): array
    {
        return $this->fetchOne('SELECT * FROM fare_settings WHERE is_active=1') ?? [];
    }

    /** New tariff version; old rides keep their stored prices. */
    public function saveFare(array $values, int $admin): void
    {
        $this->transaction(function () use ($values, $admin): void {
            $new = array_merge($this->fare(), $values, ['is_active' => 1, 'updated_by' => $admin]);
            $columns = array_merge(self::FARE, ['currency', 'avg_speed_kmh', 'pickup_buffer_minutes', 'default_distance_km', 'is_active', 'updated_by']);
            $this->execute('UPDATE fare_settings SET is_active=0');
            $this->insert('INSERT INTO fare_settings (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')',
                array_map(fn ($c) => $new[$c], $columns));
        });
    }

    public function rides(): array
    {
        return $this->fetchAll('SELECT r.*, u.full_name FROM rides r JOIN users u ON u.user_id=r.passenger_id ORDER BY r.ride_id DESC');
    }

    public function complaints(): array
    {
        return $this->fetchAll('SELECT c.*, u.full_name FROM complaints c JOIN users u ON u.user_id=c.complainant_id
            WHERE c.is_archived=0 ORDER BY c.complaint_id DESC');
    }

    public function review(int $id, string $status, string $note, int $staff): void
    {
        $resolved = in_array($status, ['resolved', 'rejected', 'closed'], true) ? 'CURRENT_TIMESTAMP' : 'NULL';
        $this->execute("UPDATE complaints SET status=?, resolution_notes=?, handled_by=?, resolved_at=$resolved WHERE complaint_id=?",
            [$status, $note, $staff, $id]);
    }

    /** Completed rides this user took part in and has not rated yet. */
    public function toRate(int $user): array
    {
        return $this->fetchAll("SELECT r.ride_id, r.pickup_location, r.destination_location, r.passenger_id, d.user_id AS driver_user, d.driver_id
            FROM rides r JOIN drivers d ON d.driver_id=r.driver_id
            WHERE r.status='completed' AND (r.passenger_id=? OR d.user_id=?)
            AND NOT EXISTS (SELECT 1 FROM ratings g WHERE g.ride_id=r.ride_id AND g.rater_id=?)
            ORDER BY r.ride_id DESC", [$user, $user, $user]);
    }

    public function rate(int $ride, int $user, int $stars, string $comment): void
    {
        $this->transaction(function () use ($ride, $user, $stars, $comment): void {
            foreach ($this->toRate($user) as $r) {
                if ((int)$r['ride_id'] !== $ride) {
                    continue;
                }
                $passenger = (int)$r['passenger_id'] === $user;
                $this->insert('INSERT INTO ratings (ride_id, rater_id, ratee_id, rater_role, stars, comment) VALUES (?,?,?,?,?,?)',
                    [$ride, $user, $passenger ? $r['driver_user'] : $r['passenger_id'], $passenger ? 'passenger' : 'driver', $stars, $comment]);
                if ($passenger) {
                    $this->execute('UPDATE drivers SET rating_avg=(rating_avg*rating_count+?)/(rating_count+1), rating_count=rating_count+1 WHERE driver_id=?',
                        [$stars, $r['driver_id']]);
                }
                return;
            }
            throw new \DomainException('You cannot rate this ride.');
        });
    }

    public function alternatives(string $q): array
    {
        $like = "%$q%";
        return $this->fetchAll('SELECT * FROM alternative_transport WHERE is_active=1
            AND (start_location LIKE ? OR end_location LIKE ? OR provider_name LIKE ?) ORDER BY estimated_cost', [$like, $like, $like]);
    }
}
