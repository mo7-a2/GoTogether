<?php
/**
 * GoTogether — User model
 * Path: app/Models/User.php
 *
 * Responsibility: every read/write against the `users` table. Passwords are only
 * ever stored as password_hash() output and only ever checked with
 * password_verify(). All queries are prepared statements on the singleton PDO.
 *
 * Dependencies: App\Core\Model (Database singleton).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE user_id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function phoneExists(string $phone): bool
    {
        return $this->fetchOne('SELECT user_id FROM users WHERE phone = ?', [$phone]) !== null;
    }

    /**
     * Register a passenger. Role is forced here (never taken from input).
     * Returns the new user id.
     */
    public function registerPassenger(string $fullName, string $email, string $phone, string $plainPassword): int
    {
        return $this->insert(
            'INSERT INTO users (full_name, email, phone, password_hash, role, account_status)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                trim($fullName),
                mb_strtolower(trim($email)),
                trim($phone),
                password_hash($plainPassword, PASSWORD_BCRYPT),
                'passenger',
                'active',
            ]
        );
    }

    /** Verify credentials; returns the user row on success, null otherwise. */
    public function attempt(string $email, string $plainPassword): ?array
    {
        $user = $this->findByEmail($email);
        if ($user === null || !password_verify($plainPassword, $user['password_hash'])) {
            return null;
        }
        return $user;
    }

    public function touchLogin(int $userId): void
    {
        $this->execute('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE user_id = ?', [$userId]);
    }

    /** Count per role — used by the admin dashboard in P6 and P2 landing stats. */
    public function countByRole(): array
    {
        $rows = $this->fetchAll('SELECT role, COUNT(*) AS total FROM users GROUP BY role');
        $out = ['passenger' => 0, 'driver' => 0, 'operations' => 0, 'admin' => 0];
        foreach ($rows as $r) {
            $out[$r['role']] = (int)$r['total'];
        }
        return $out;
    }
}
