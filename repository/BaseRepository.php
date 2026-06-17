<?php
require_once __DIR__ . '/../database/DatabaseFactory.php';
require_once __DIR__ . '/../entity/BaseEntity.php';

/**
 * Class BaseRepository
 *
 * Abstract base repository providing CRUD operations, filtering, and dynamic query building
 * for models extending BaseEntity.
 *
 * Uses DBTransaction internally for consistent transaction handling.
 * 
 *  * Should have this structure
 *   // --- Properties ---
 *   // --- Fetch ---
 *   // --- Create ---
 *   // --- Update ---
 *   // --- Delete ---
 */

abstract class BaseRepository
{
    /** @var DBTransaction $transaction Active database transaction */
    protected DBTransaction $transaction;

    /** @var mysqli $db Active mysqli connection (from transaction) */
    protected mysqli $db;

    /** @var string $table Database table name */
    protected string $table;

    /** @var string $modelClass Fully qualified model class name */
    protected string $modelClass;

    /**
     * BaseRepository constructor.
     *
     * @param DBTransaction|null $transaction Optional transaction instance.
     *        If not provided, a new DBTransaction will be created automatically.
     */
    public function __construct(?DBTransaction $transaction = null)
    {
        $this->transaction = $transaction ?? DatabaseFactory::getTransaction();
    }

    /**
     * Get the active transaction object.
     *
     * @return DBTransaction
     */
    public function getTransaction(): DBTransaction
    {
        return $this->transaction;
    }

    /**
     * Get table column names from database
     * Caches the result to avoid repeated queries
     *
     * @return array Column names
     */
    private array $columnCache = [];
    
    protected function getTableColumns(): array
    {
        if (isset($this->columnCache[$this->table])) {
            return $this->columnCache[$this->table];
        }

        $sql = "SHOW COLUMNS FROM {$this->table}";
        $stmt = $this->transaction->getConnection()->prepare($sql);
        if (!$stmt) {
            return [];
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $columns = [];
        
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        
        $stmt->close();
        $this->columnCache[$this->table] = $columns;
        return $columns;
    }

    /**
     * Filter properties to only include actual table columns
     *
     * @param array $props Properties from toArray()
     * @return array Filtered properties
     */
    protected function filterToTableColumns(array $props): array
    {
        $columns = $this->getTableColumns();
        $filtered = [];
        
        foreach ($columns as $col) {
            if (isset($props[$col])) {
                $filtered[$col] = $props[$col];
            }
        }
        
        return $filtered;
    }

    /**
     * Commit or rollback the current transaction.
     *
     * @return bool True if committed, false if rolled back
     */
    public function finishTransaction(): bool
    {
        return $this->transaction->commitOrRollback();
    }

    /**
     * Retrieve all records from the table.
     *
     * @return array List of model objects
     */
    public function getAll(): array
    {
        return $this->get();
    }

    /**
     * Retrieve a single record by its primary ID.
     *
     * @param int $id Record ID
     * @return object|null Model instance or null if not found
     * @throws Exception If query preparation fails
     */
    public function getById(int $id): ?object
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        $rows = $this->transaction->fetchAll($sql, 'i', $id);
        return !empty($rows) ? $this->mapRowToModel($rows[0]) : null;
    }

    /**
     * Retrieve a single record based on filters and ordering.
     *
     * @param array $filters Associative array of conditions
     * @param array $order Sorting options
     * @return BaseEntity|null Single model instance or null
     */
    public function getOne(array $filters = [], array $order = []): ?BaseEntity
    {
        $results = $this->get($filters, $order, 1);
        return $results[0] ?? null;
    }

    /**
     * Retrieve records with advanced filtering and ordering.
     * Example usage: 
     * $results = $repo->get(
     *   filters: ['users.active' => 1],
     *   order: ['users.id' => 'DESC'],
     *   joins: [
     *       ['type' => 'LEFT', 'table' => 'profiles', 'on' => 'users.id = profiles.user_id']
     *   ]
     *   );
     *
     * @param array $filters Array of filter conditions
     * @param array $order Sorting rules ['column' => 'ASC'|'DESC']
     * @param int|null $limit Maximum number of results
     * @param int|null $offset Starting offset for pagination
     * @return array Array of model instances
     * @throws Exception If SQL preparation fails
     */
    public function get(array $filters = [], array $order = [], ?int $limit = null, ?int $offset = null, array $joins = []): array
    {
        [$whereSql, $params, $types] = $this->buildWhere($filters);

        $sql = "SELECT {$this->table}.* FROM {$this->table}";
        // Add JOINs
        foreach ($joins as $join) {
            // $join must include type, table, and condition
            $sql .= " {$join['type']} JOIN {$join['table']} ON {$join['on']}";
        }
        if ($whereSql) {
            $sql .= " WHERE {$whereSql}";
        }

        if (!empty($order)) {
            $orderClauses = [];
            foreach ($order as $col => $dir) {
                $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
                $orderClauses[] = "{$col} {$dir}";
            }
            $sql .= ' ORDER BY ' . implode(', ', $orderClauses);
        }

        if ($limit !== null) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset !== null) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }

        $rows = $this->transaction->fetchAll($sql, $types, ...$params);
        return array_map(fn($row) => $this->mapRowToModel($row), $rows);
    }

    /**
     * Build a recursive WHERE clause from nested filters.
     *
     * @param array $filters Nested array of filters, supports AND/OR logic
     * @return array Array containing SQL string, parameter values, and parameter types
     * @throws InvalidArgumentException If a filter or operator is invalid
     */
    protected function buildWhere(array $filters): array
    {
        $sqlParts = [];
        $params = [];
        $types = '';

        foreach ($filters as $key => $filter) {
            if (is_string($key) && in_array(strtoupper($key), ['AND', 'OR'])) {
                [$groupSql, $groupParams, $groupTypes] = $this->buildWhere($filter);
                if ($groupSql) {
                    $sqlParts[] = '(' . $groupSql . ')';
                    $params = array_merge($params, $groupParams);
                    $types .= $groupTypes;
                }
            } elseif (is_array($filter) && count($filter) >= 3) {
                [$column, $operator, $value] = $filter;
                $operator = strtoupper(trim($operator));

                $allowedOperators = ['=', '!=', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'BETWEEN'];
                if (!in_array($operator, $allowedOperators, true)) {
                    throw new InvalidArgumentException("Invalid operator: $operator");
                }

                if (in_array($operator, ['IN', 'NOT IN'], true)) {
                    if (!is_array($value) || empty($value)) {
                        throw new InvalidArgumentException("Operator $operator requires a non-empty array of values");
                    }
                    $placeholders = implode(', ', array_fill(0, count($value), '?'));
                    $sqlParts[] = "{$column} {$operator} ({$placeholders})";
                    foreach ($value as $v) {
                        $params[] = $v;
                        $types .= $this->getParamType($v);
                    }
                } elseif ($operator === 'BETWEEN') {
                    if (!is_array($value) || count($value) !== 2) {
                        throw new InvalidArgumentException("BETWEEN requires exactly two values");
                    }
                    $sqlParts[] = "{$column} BETWEEN ? AND ?";
                    foreach ($value as $v) {
                        $params[] = $v;
                        $types .= $this->getParamType($v);
                    }
                } else {
                    $sqlParts[] = "{$column} {$operator} ?";
                    $params[] = $value;
                    $types .= $this->getParamType($value);
                }
            } else {
                throw new InvalidArgumentException('Each filter must be [column, operator, value] or nested under AND/OR.');
            }
        }

        $logic = (isset($filters['OR']) ? 'OR' : 'AND');
        $sql = implode(" {$logic} ", $sqlParts);

        return [$sql, $params, $types];
    }

    /**
     * Insert a new record into the database.
     *
     * @param object $model Model object
     * @return int|null Inserted record ID
     * @throws Exception If preparation or execution fails
     */
    public function add(object $model): ?int
    {
        $props = method_exists($model, 'toArray') ? $model->toArray() : get_object_vars($model);
        
        // Filter to only table columns
        $props = $this->filterToTableColumns($props);
        unset($props['id']);

        $props['created_at'] = date('Y-m-d H:i:s');
        $props['updated_at'] = date('Y-m-d H:i:s');

        if (isset($_SESSION['u_uid'])) {
            $props['created_by'] = $_SESSION['u_uid'];
            $props['updated_by'] = $_SESSION['u_uid'];
        }

        $columns = array_keys($props);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $columnList = implode(',', $columns);

        $sql = "INSERT INTO {$this->table} ({$columnList}) VALUES ({$placeholders})";

        $types = '';
        $values = [];
        foreach ($columns as $col) {
            $values[] = $props[$col];
            $types .= $this->getParamType($props[$col]);
        }

        if (!$this->transaction->query($sql, $types, ...$values)) {
            throw new Exception("Insert failed");
        }

        return $this->transaction->getLastInsertId();
    }

    /**
     * Update an existing record.
     *
     * @param BaseEntity $model Model instance
     * @return bool True on success
     * @throws InvalidArgumentException|Exception
     */
    public function edit(BaseEntity $model): bool
    {
        if (empty($model->getId())) {
            throw new InvalidArgumentException("Cannot update model without ID");
        }

        if (!method_exists($model, 'toArray')) {
            throw new Exception(get_class($model) . " must implement toArray()");
        }

        $props = $model->toArray();
        
        // Filter to only table columns
        $props = $this->filterToTableColumns($props);
        
        $id = $props['id'] ?? null;
        unset($props['id'], $props['created_at'], $props['created_by']);

        $props['updated_at'] = date('Y-m-d H:i:s');

        if (isset($_SESSION['u_uid'])) {
            $props['updated_by'] = $_SESSION['u_uid'];
        }

        $columns = array_keys($props);
        $set = implode(', ', array_map(fn($col) => "$col = ?", $columns));
        $sql = "UPDATE {$this->table} SET {$set} WHERE id = ?";

        $types = '';
        $values = [];
        foreach ($columns as $col) {
            $values[] = $props[$col];
            $types .= $this->getParamType($props[$col]);
        }
        $types .= 'i';
        $values[] = $id;

        return $this->transaction->query($sql, $types, ...$values);
    }

    /**
     * Delete a record by ID.
     *
     * @param int $id Record ID
     * @return bool True if deletion succeeded
     */
    public function delete(int $id): bool
    {
        return $this->transaction->query("DELETE FROM {$this->table} WHERE id = ?", 'i', $id);
    }

    /**
     * Determine MySQLi parameter type.
     *
     * @param mixed $value
     * @return string
     */
    protected function getParamType(mixed $value): string
    {
        return match (true) {
            is_int($value) => 'i',
            is_float($value) => 'd',
            default => 's',
        };
    }

    /**
     * Map database row to model instance.
     *
     * @param array $row
     * @return object
     */
    protected function mapRowToModel(array $row): object
    {
        $class = $this->modelClass;
        return new $class($row);
    }
}
