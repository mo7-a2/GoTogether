<?php
/**
 * GoTogether — Base Model
 * Path: app/Core/Model.php
 *
 * Responsibility: obtain the shared PDO from the Database singleton and offer the
 * only query helpers models may use. Every model in app/Models/ extends this class,
 * so every SQL statement in the application runs on the singleton connection and
 * uses prepared statements exclusively.
 *
 * Dependencies: Database singleton.
 */

declare(strict_types=1);

namespace App\Core;

use PDO;

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        // ★ Proof the singleton is real: every model asks getInstance() for the
        //   same PDO, no model ever creates its own connection.
        $this->db = Database::getInstance()->pdo();
    }

    /** Run a prepared statement; returns the statement for fetching. */
    protected function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Fetch a single row or null. */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /** Fetch all rows. */
    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Insert helper; returns the new primary key. */
    protected function insert(string $sql, array $params = []): int
    {
        $this->query($sql, $params);
        return (int)$this->db->lastInsertId();
    }

    /** Execute an UPDATE/DELETE; returns affected row count. */
    protected function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /** Run a callable inside a database transaction (used from P3 onward). */
    protected function transaction(callable $callback): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $callback();
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
