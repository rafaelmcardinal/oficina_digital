<?php
/**
 * Class DBTransaction
 *
 * Provides an abstraction for managing MySQL transactions using MySQLi.
 *
 * This class ensures atomicity for multiple SQL operations by automatically:
 *  - Beginning a transaction upon creation
 *  - Tracking failures across all queries
 *  - Committing or rolling back automatically when finalized or destroyed
 *
 * It also supports both write and read operations within the same transaction context.
 */
class DBTransaction
{
    /** 
     * @var mysqli $conn 
     * Active MySQLi connection.
     */
    private mysqli $conn;

    /** 
     * @var bool $failed 
     * Indicates whether any query in the current transaction has failed.
     * If true, the entire transaction will be rolled back upon finalization.
     */
    private bool $failed = false;

    /** 
     * @var bool $finished 
     * Tracks whether the transaction has already been committed or rolled back.
     * Prevents duplicate commits or rollbacks.
     */
    private bool $finished = false;

    /**
     * DBTransaction constructor.
     *
     * Establishes a new MySQLi connection and begins a transaction.
     *
     * @param string $host Database host address (e.g. "localhost")
     * @param string $user Database username
     * @param string $pass Database password
     * @param string $db   Database name
     *
     * @throws Exception If the connection to the database fails.
     */
    public function __construct(string $host, string $user, string $pass, string $db)
    {
        $this->conn = new mysqli($host, $user, $pass, $db);
        if ($this->conn->connect_error) {
            throw new Exception("Connection failed: " . $this->conn->connect_error);
        }

        // Ensure proper UTF-8 character handling
        $this->conn->set_charset('utf8mb4');

        // Disable auto-commit so all queries run inside a single transaction
        $this->conn->autocommit(false);
        $this->conn->begin_transaction();
    }

    /**
     * Executes a SQL write query (INSERT, UPDATE, DELETE).
     *
     * Automatically tracks query failures and marks the transaction for rollback.
     *
     * @param string $sql   SQL statement with placeholders (e.g. "UPDATE users SET name=? WHERE id=?")
     * @param string $types Optional parameter types (e.g. "si" for string, integer)
     * @param mixed  ...$params Values to bind to the query placeholders
     *
     * @return bool True on success, false on failure.
     */
    public function query(string $sql, string $types = "", ...$params): bool
    {
        if ($this->failed) return false;

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->failed = true;
            return false;
        }

        if ($types && $params) {
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            $this->failed = true;
        }

        $stmt->close();
        return !$this->failed;
    }

    /**
     * Executes a SELECT query and returns all resulting rows.
     *
     * This is used for read operations within a transaction context.
     *
     * @param string $sql   The SELECT query with optional placeholders.
     * @param string $types Optional parameter types (e.g. "ssi").
     * @param mixed  ...$params Values to bind to the placeholders.
     *
     * @return array Array of associative arrays representing each row.
     */
    public function fetchAll(string $sql, string $types = "", ...$params): array
    {
        if ($this->failed) return [];

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->failed = true;
            return [];
        }

        if ($types && $params) {
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            $this->failed = true;
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows ?: [];
    }

    /**
     * Executes a SELECT query and returns the first row only.
     *
     * @param string $sql   The SELECT query with placeholders.
     * @param string $types Optional parameter types.
     * @param mixed  ...$params Values to bind.
     *
     * @return array|null Associative array of the row or null if not found.
     */
    public function fetchOne(string $sql, string $types = "", ...$params): ?array
    {
        $rows = $this->fetchAll($sql, $types, ...$params);
        return $rows[0] ?? null;
    }

    /**
     * Executes a SELECT query and returns a single scalar value.
     *
     * Useful for queries like "SELECT COUNT(*) FROM ..." or retrieving a single column.
     *
     * @param string $sql   The SELECT query.
     * @param string $types Optional parameter types.
     * @param mixed  ...$params Values to bind.
     *
     * @return mixed|null The first column of the first row, or null if no result.
     */
    public function queryScalar(string $sql, string $types = "", ...$params): mixed
    {
        $row = $this->fetchOne($sql, $types, ...$params);
        return $row ? array_values($row)[0] : null;
    }

    /**
     * Returns the last auto-increment ID generated by the current connection.
     *
     * Typically used after an INSERT operation.
     *
     * @return int The ID of the last inserted record.
     */
    public function getLastInsertId(): int
    {
        return $this->conn->insert_id;
    }

    /**
     * Finalizes the transaction.
     *
     * Commits all operations if none failed, otherwise rolls back.
     * Safe to call multiple times; subsequent calls are no-ops.
     *
     * @return bool True if committed successfully, false if rolled back.
     */
    public function commitOrRollback(): bool
    {
        if ($this->finished) {
            return !$this->failed;
        }

        if ($this->failed) {
            $this->conn->rollback();
        } else {
            $this->conn->commit();
        }

        $this->finished = true;
        return !$this->failed;
    }

    /**
     * Returns the underlying MySQLi connection.
     *
     * This allows repositories to run direct prepared statements if needed.
     *
     * @return mysqli The active MySQLi connection.
     */
    public function getConnection(): mysqli
    {
        return $this->conn;
    }

    /**
     * Destructor.
     *
     * Automatically commits or rolls back the transaction if it hasn’t already
     * been finalized, and safely closes the connection.
     */
    public function __destruct()
    {
        // Automatically commit or rollback if not finalized
        if (!$this->finished) {
            $this->commitOrRollback();
        }

        // Close the connection safely
        if ($this->conn->ping()) {
            $this->conn->close();
        }
    }
}
?>