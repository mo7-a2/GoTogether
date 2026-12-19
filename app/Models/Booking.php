<?php
/** GoTogether — booking: fare estimate and passenger ride CRUD. */
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class Booking extends Model
{
    public const CANCELLABLE = ['pending', 'accepted', 'driver_arriving'];

    public function landmarks(): array
    {
        return $this->fetchAll('SELECT * FROM landmarks WHERE is_active = 1 ORDER BY name');
    }

    public function methods(): array
    {
        return $this->fetchAll('SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY sort_order');
    }

    /** Simulated distance (straight line x 1.3). Returns null for an invalid pair. */
    public function estimate(int $from, int $to): ?array
    {
        $find = 'SELECT * FROM landmarks WHERE landmark_id = ? AND is_active = 1';
        $a = $this->fetchOne($find, [$from]);
        $b = $this->fetchOne($find, [$to]);
        $f = $this->fetchOne('SELECT * FROM fare_settings WHERE is_active = 1');
        if (!$a || !$b || !$f || $from === $to) {
            return null;
        }
        $lat = deg2rad($b['latitude'] - $a['latitude']);
        $lon = deg2rad($b['longitude'] - $a['longitude']);
        $h = sin($lat / 2) ** 2 + cos(deg2rad((float)$a['latitude'])) * cos(deg2rad((float)$b['latitude'])) * sin($lon / 2) ** 2;
        $km = round(max(0.5, 12742 * asin(sqrt($h)) * 1.3), 2);
        $min = (int)max(5, ceil($km / max(1, $f['avg_speed_kmh']) * 60) + $f['pickup_buffer_minutes']);
        $distance = round($km * $f['price_per_km'], 2);
        $time = round($min * $f['price_per_minute'], 2);
        $sub = $f['base_fare'] + $distance + $time + $f['booking_fee'];
        $fees = round($f['booking_fee'] + $sub * $f['service_fee_percent'] / 100, 2);
        $total = round(max($f['base_fare'] + $distance + $time + $fees, $f['min_fare']), 2);

        return ['pickup' => $a['name'], 'destination' => $b['name'], 'km' => $km, 'minutes' => $min,
            'setting' => (int)$f['fare_setting_id'], 'base' => (float)$f['base_fare'], 'distance' => $distance,
            'time' => $time, 'fees' => $fees, 'total' => $total, 'currency' => $f['currency']];
    }

    private function values(int $from, int $to, array $q): array
    {
        return [$q['pickup'], $from, $q['destination'], $to, $q['km'], $q['minutes'], $q['setting'],
            $q['base'], $q['distance'], $q['time'], $q['fees'], $q['total'], $q['currency']];
    }

    public function create(int $user, int $from, int $to, int $method, array $q): int
    {
        return $this->transaction(function () use ($user, $from, $to, $method, $q): int {
            if ((new Ride())->activeForPassenger($user)) {
                throw new \DomainException('You already have an active ride. Finish or cancel it first.');
            }
            $id = $this->insert('INSERT INTO rides (passenger_id, pickup_location, pickup_landmark_id,
                destination_location, destination_landmark_id, estimated_distance_km, estimated_duration_min,
                fare_setting_id, base_fare_snapshot, distance_fare_snapshot, duration_fare_snapshot,
                fees_snapshot, total_fare, currency, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'pending\')',
                array_merge([$user], $this->values($from, $to, $q)));
            $this->execute('INSERT INTO payments (ride_id, payment_method_id, amount, status, transaction_reference)
                VALUES (?,?,?,\'pending\',?)', [$id, $method, $q['total'], sprintf('SIM-%s-R%05d', date('Y'), $id)]);
            $this->log($id, null, 'pending', $user, 'Ride requested');
            return $id;
        });
    }

    public function update(int $id, int $user, int $from, int $to, int $method, array $q): void
    {
        $this->transaction(function () use ($id, $user, $from, $to, $method, $q): void {
            $this->lock($id, $user, ['pending']);
            $this->execute('UPDATE rides SET pickup_location=?, pickup_landmark_id=?, destination_location=?,
                destination_landmark_id=?, estimated_distance_km=?, estimated_duration_min=?, fare_setting_id=?,
                base_fare_snapshot=?, distance_fare_snapshot=?, duration_fare_snapshot=?, fees_snapshot=?,
                total_fare=?, currency=? WHERE ride_id=?', array_merge($this->values($from, $to, $q), [$id]));
            $this->execute('UPDATE payments SET payment_method_id=?, amount=? WHERE ride_id=?', [$method, $q['total'], $id]);
            $this->log($id, 'pending', 'pending', $user, 'Ride details edited');
        });
    }

    public function cancel(int $id, int $user, string $reason): void
    {
        $this->transaction(function () use ($id, $user, $reason): void {
            $ride = $this->lock($id, $user, self::CANCELLABLE);
            $this->execute('UPDATE rides SET status=\'cancelled\', cancellation_reason=?, cancelled_by=?,
                cancelled_at=CURRENT_TIMESTAMP WHERE ride_id=?', [$reason, $user, $id]);
            $this->execute('UPDATE payments SET status=\'cancelled\' WHERE ride_id=? AND status=\'pending\'', [$id]);
            if ($ride['driver_id']) {
                $this->execute("UPDATE drivers SET availability='available' WHERE driver_id=?", [$ride['driver_id']]);
            }
            $this->log($id, $ride['status'], 'cancelled', $user, $reason);
        });
    }

    /** Locks the passenger's OWN ride and checks its status allows the action. */
    private function lock(int $id, int $user, array $allowed): array
    {
        $suffix = Database::getInstance()->driver() === 'mysql' ? ' FOR UPDATE' : '';
        $ride = $this->fetchOne('SELECT * FROM rides WHERE ride_id=? AND passenger_id=?' . $suffix, [$id, $user]);
        if (!$ride || !in_array($ride['status'], $allowed, true)) {
            throw new \DomainException('This ride can no longer be changed.');
        }
        return $ride;
    }

    private function log(int $id, ?string $from, string $to, int $user, string $note): void
    {
        $this->execute('INSERT INTO ride_status_history (ride_id, from_status, to_status, changed_by, note)
            VALUES (?,?,?,?,?)', [$id, $from, $to, $user, $note]);
    }

    public function find(int $id, int $user): ?array
    {
        return $this->fetchOne('SELECT r.*, p.payment_method_id, p.status AS payment_status,
            u.full_name AS driver_name, v.make, v.model, v.color, v.plate_number FROM rides r
            LEFT JOIN payments p ON p.ride_id=r.ride_id
            LEFT JOIN drivers d ON d.driver_id=r.driver_id LEFT JOIN users u ON u.user_id=d.user_id
            LEFT JOIN vehicles v ON v.vehicle_id=r.vehicle_id WHERE r.ride_id=? AND r.passenger_id=?', [$id, $user]);
    }

    public function all(int $user): array
    {
        return $this->fetchAll('SELECT * FROM rides WHERE passenger_id=? ORDER BY ride_id DESC', [$user]);
    }
}
