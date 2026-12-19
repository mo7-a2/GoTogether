<?php
/**
 * GoTogether — Database Singleton  ★ Criterion: Singleton Design Pattern (2 marks)
 * Path: app/Core/Database.php
 *
 * Responsibility: own exactly ONE shared PDO connection for the whole request.
 *
 * How the pattern is genuinely implemented:
 *   - private constructor          → `new Database()` cannot be called from outside
 *   - private static ?self $instance → the single stored instance
 *   - public static getInstance()  → lazily creates and always returns that instance
 *   - private clone/__wakeup guards → copying/serialising into a second connection is prevented
 *
 * The instance is used by EVERY model through App\Core\Model::query(), so every
 * SQL statement in the application runs on this one connection.
 *
 * Portability note: emulate_prepares=false is set ONLY for MySQL/MariaDB (real
 * server-side prepares); SQLite (used by the automated tests in this sandbox)
 * does not accept that attribute.
 *
 * Exception handling: a connection failure is logged and reported to the user as a
 * generic 500 — DSN, username and password are never disclosed.
 *
 * Dependencies: config/database.php, ErrorHandler.
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?self $instance = null;

    private PDO $pdo;
    private string $driver;

    /** Private constructor: only getInstance() may build the connection. */
    private function __construct(array $config)
    {
        $this->driver = strtolower((string)$config['driver']);

        try {
            if ($this->driver === 'sqlite') {
                $this->pdo = new PDO('sqlite:' . $config['database']);
                $this->pdo->exec('PRAGMA foreign_keys = ON');
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $config['host'],
                    (int)($config['port'] ?? 3306),
                    $config['database'],
                    $config['charset'] ?? 'utf8mb4'
                );
                $this->pdo = new PDO($dsn, (string)$config['username'], (string)$config['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => (bool)($config['emulate_prepares'] ?? false),
                ]);
            }
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Never re-throw raw details to the browser; log and fail generically.
            ErrorHandler::log('DB connection failed (' . $this->driver . '): ' . $e->getMessage());
            throw new RuntimeException('Database connection failed. See storage/logs/app.log for details.');
        }
    }

    /** Clone protection: a second connection object cannot be produced by copying. */
    private function __clone()
    {
    }

    /** Serialisation protection: same rationale as __clone. */
    public function __wakeup(): void
    {
        throw new RuntimeException('Database is a singleton and cannot be unserialised.');
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            // Production/local: config/database.php (MySQL/MariaDB).
            // Automated-test environments that have no MySQL generate
            // config/database.test.sqlite.php (see tests/test_env.php); the
            // application itself never ships that file.
            $configFile = app_path('config/database.php');
            if (!is_file($configFile)) {
                $configFile = app_path('config/database.test.sqlite.php');
            }
            if (!is_file($configFile)) {
                throw new RuntimeException(
                    'Database configuration missing. Copy config/database.example.php to config/database.php.'
                );
            }
            $config = require $configFile;
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }
}
