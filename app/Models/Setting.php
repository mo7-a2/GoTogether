<?php
/**
 * GoTogether — Setting model
 * Path: app/Models/Setting.php
 *
 * Responsibility: read the platform settings (demonstration city, currency label,
 * demo notice). NO city string is hardcoded in any view — pages call get().
 *
 * Dependencies: App\Core\Model.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Setting extends Model
{
    /** @var array<string,string>|null request-local cache */
    private static ?array $cache = null;

    public function get(string $key, string $default = ''): string
    {
        $all = $this->all();
        return $all[$key] ?? $default;
    }

    /** @return array<string,string> */
    public function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach ($this->fetchAll('SELECT setting_key, setting_value FROM settings') as $row) {
                self::$cache[$row['setting_key']] = (string)$row['setting_value'];
            }
        }
        return self::$cache;
    }

    /** Update one setting (used by R50 in P6). */
    public function set(string $key, string $value, int $userId): void
    {
        $this->execute(
            'UPDATE settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?',
            [$value, $userId, $key]
        );
        self::$cache = null;
    }
}
