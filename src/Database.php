<?php

declare(strict_types=1);

/**
 * Lightweight MySQLi database wrapper with strict error reporting, UTF-8 support,
 * transaction management, and safe stored-procedure result draining.
 */
final class Database
{
    private mysqli $conn;
    private bool $inTransaction = false;

    public function __construct(array $dbConfig)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->conn = new mysqli(
            $dbConfig['host'],
            $dbConfig['user'],
            $dbConfig['pass'],
            $dbConfig['name'],
            (int) $dbConfig['port']
        );

        $this->conn->set_charset('utf8mb4');
    }

    /**
     * Calls a stored procedure that returns a result set and drains any trailing
     * MySQL stored-routine metadata packets to prevent "Commands out of sync".
     *
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    public function callProcedure(string $procedureName, string $types = '', array $params = []): array
    {
        $placeholders = $params === [] ? '' : implode(', ', array_fill(0, count($params), '?'));
        $sql = "CALL `{$procedureName}`({$placeholders})";

        $stmt = $this->conn->prepare($sql);
        try {
            if ($types !== '' && $params !== []) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();

            $rows = [];
            $result = $stmt->get_result();
            if ($result instanceof mysqli_result) {
                $rows = $result->fetch_all(MYSQLI_ASSOC);
                $result->free();
            }

            return $rows;
        } finally {
            $stmt->close();
            $this->drainResults();
        }
    }

    /**
     * Executes a write stored procedure (INSERT / UPDATE / DELETE).
     *
     * @param list<mixed> $params
     */
    public function executeProcedure(string $procedureName, string $types = '', array $params = []): void
    {
        $placeholders = $params === [] ? '' : implode(', ', array_fill(0, count($params), '?'));
        $sql = "CALL `{$procedureName}`({$placeholders})";

        $stmt = $this->conn->prepare($sql);
        try {
            if ($types !== '' && $params !== []) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
        } finally {
            $stmt->close();
            $this->drainResults();
        }
    }

    /**
     * Executes a parameterized SQL statement and returns the generated insert ID.
     *
     * @param list<mixed> $params
     */
    public function executeInsert(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->conn->prepare($sql);
        try {
            if ($types !== '' && $params !== []) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            return (int) $this->conn->insert_id;
        } finally {
            $stmt->close();
        }
    }

    /**
     * Executes a parameterized UPDATE or DELETE SQL statement.
     *
     * @param list<mixed> $params
     */
    public function executeStatement(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->conn->prepare($sql);
        try {
            if ($types !== '' && $params !== []) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            return $stmt->affected_rows;
        } finally {
            $stmt->close();
        }
    }

    public function beginTransaction(): void
    {
        $this->conn->begin_transaction();
        $this->inTransaction = true;
    }

    public function commit(): void
    {
        if ($this->inTransaction) {
            $this->conn->commit();
            $this->inTransaction = false;
        }
    }

    public function rollback(): void
    {
        if ($this->inTransaction) {
            $this->conn->rollback();
            $this->inTransaction = false;
        }
    }

    public function close(): void
    {
        $this->conn->close();
    }

    private function drainResults(): void
    {
        while ($this->conn->more_results()) {
            $this->conn->next_result();
            $extra = $this->conn->store_result();
            if ($extra instanceof mysqli_result) {
                $extra->free();
            }
        }
    }
}
