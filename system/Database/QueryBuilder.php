<?php
/**
 * QueryBuilder - بناء استعلامات SQL بطلاقة مع Prepared Statements
 *
 * مُحسّن:
 * - لا يفتح اتصال قاعدة البيانات إلا عند تنفيذ الاستعلام فعلياً.
 * - يدعم Prepared Statements حقيقية (لا emulate).
 * - خفيف جداً، بدون Reflection أو تحليل schema.
 *
 * الاستخدام:
 *   QB::table('users')->where('active', 1)->limit(10)->get();
 *
 * @package ZFast\System\Database
 */

namespace ZFast\System\Database;

use PDO;
use PDOStatement;

final class QueryBuilder
{
    private string $table;
    private array  $wheres = [];
    private array  $select = ['*'];
    private array  $orders = [];
    private ?int   $limit  = null;
    private ?int   $offset = null;
    private array  $bindings = [];
    private array  $joins = [];
    private ?string $groupBy = null;
    private array  $having = [];

    public function __construct(string $table)
    {
        $this->table = $table;
    }

    /**
     * مُنشئ ثابت (Fluent entry point)
     */
    public static function table(string $table): self
    {
        return new self($table);
    }

    /**
     * Alias مختصر
     */
    public static function from(string $table): self
    {
        return new self($table);
    }

    /**
     * تحديد الأعمدة
     */
    public function select(string ...$columns): self
    {
        $this->select = $columns;
        return $this;
    }

    public function selectRaw(string $expression): self
    {
        $this->select[] = $expression;
        return $this;
    }

    /**
     * شروط WHERE - تدعم =, !=, <, >, <=, >=, LIKE, IN, NOT IN, IS NULL, IS NOT NULL
     */
    public function where(string $column, mixed $operator = null, mixed $value = null): self
    {
        // where('column', value) - الـ operator الافتراضي =
        if ($value === null && $operator !== null) {
            $value    = $operator;
            $operator = '=';
        }

        $this->wheres[] = ['type' => 'basic', 'column' => $column, 'operator' => $operator, 'value' => $value, 'boolean' => 'AND'];
        $this->bindings[] = $value;
        return $this;
    }

    public function orWhere(string $column, mixed $operator = null, mixed $value = null): self
    {
        if ($value === null && $operator !== null) {
            $value    = $operator;
            $operator = '=';
        }

        $this->wheres[] = ['type' => 'basic', 'column' => $column, 'operator' => $operator, 'value' => $value, 'boolean' => 'OR'];
        $this->bindings[] = $value;
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            // whereIn مع مصفوفة فارغة = لا شيء
            $this->wheres[] = ['type' => 'raw', 'sql' => '1 = 0', 'boolean' => 'AND'];
            return $this;
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['type' => 'in', 'column' => $column, 'sql' => "{$column} IN ({$placeholders})", 'boolean' => 'AND'];
        foreach ($values as $v) $this->bindings[] = $v;
        return $this;
    }

    public function whereNotIn(string $column, array $values): self
    {
        if (empty($values)) {
            return $this; // لا قيد
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['type' => 'in', 'column' => $column, 'sql' => "{$column} NOT IN ({$placeholders})", 'boolean' => 'AND'];
        foreach ($values as $v) $this->bindings[] = $v;
        return $this;
    }

    public function whereNull(string $column): self
    {
        $this->wheres[] = ['type' => 'null', 'sql' => "{$column} IS NULL", 'boolean' => 'AND'];
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $this->wheres[] = ['type' => 'null', 'sql' => "{$column} IS NOT NULL", 'boolean' => 'AND'];
        return $this;
    }

    public function whereLike(string $column, string $value): self
    {
        $this->wheres[] = ['type' => 'basic', 'column' => $column, 'operator' => 'LIKE', 'value' => $value, 'boolean' => 'AND'];
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * شروط خام (Raw)
     */
    public function whereRaw(string $sql, array $bindings = []): self
    {
        $this->wheres[] = ['type' => 'raw', 'sql' => $sql, 'boolean' => 'AND'];
        foreach ($bindings as $b) $this->bindings[] = $b;
        return $this;
    }

    /**
     * JOIN
     */
    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $this->joins[] = [
            'type'  => $type,
            'table' => $table,
            'sql'   => "{$table} ON {$first} {$operator} {$second}",
        ];
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    /**
     * ترتيب
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = "{$column} {$direction}";
        return $this;
    }

    public function latest(string $column = 'created_at'): self
    {
        return $this->orderBy($column, 'DESC');
    }

    public function oldest(string $column = 'created_at'): self
    {
        return $this->orderBy($column, 'ASC');
    }

    /**
     * حدود وإزاحة
     */
    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    public function forPage(int $page, int $perPage = 15): self
    {
        return $this->limit($perPage)->offset(($page - 1) * $perPage);
    }

    /**
     * GROUP BY / HAVING
     */
    public function groupBy(string ...$columns): self
    {
        $this->groupBy = implode(', ', $columns);
        return $this;
    }

    public function having(string $column, string $operator, mixed $value): self
    {
        $this->having[] = "{$column} {$operator} ?";
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * بناء جملة SELECT النهائية
     */
    private function buildSelectQuery(): array
    {
        $sql = 'SELECT ' . implode(', ', $this->select) . ' FROM ' . $this->table;

        // JOINs
        foreach ($this->joins as $join) {
            $sql .= ' ' . $join['type'] . ' JOIN ' . $join['sql'];
        }

        // WHERE
        if (!empty($this->wheres)) {
            $whereParts = [];
            foreach ($this->wheres as $i => $w) {
                $prefix = $i === 0 ? '' : ' ' . $w['boolean'] . ' ';
                if ($w['type'] === 'basic') {
                    $whereParts[] = $prefix . $w['column'] . ' ' . $w['operator'] . ' ?';
                } else {
                    $whereParts[] = $prefix . $w['sql'];
                }
            }
            $sql .= ' WHERE ' . implode('', $whereParts);
        }

        // GROUP BY
        if ($this->groupBy) {
            $sql .= ' GROUP BY ' . $this->groupBy;
        }

        // HAVING
        if (!empty($this->having)) {
            $sql .= ' HAVING ' . implode(' AND ', $this->having);
        }

        // ORDER BY
        if (!empty($this->orders)) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        // LIMIT / OFFSET
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . (int)$this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . (int)$this->offset;
        }

        return [$sql, $this->bindings];
    }

    /**
     * تنفيذ SELECT والحصول على جميع الصفوف
     */
    public function get(): array
    {
        [$sql, $bindings] = $this->buildSelectQuery();
        $stmt = $this->execute($sql, $bindings);
        return $stmt->fetchAll();
    }

    /**
     * تنفيذ SELECT والحصول على صف واحد فقط
     */
    public function first(): ?array
    {
        $this->limit = 1;
        [$sql, $bindings] = $this->buildSelectQuery();
        $stmt = $this->execute($sql, $bindings);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * تنفيذ SELECT والحصول على عمود واحد
     */
    public function value(string $column): mixed
    {
        // ملاحظة: لا نعيد تعيين select لأن count() قد حددته بالفعل
        // نأخذ أول عمود فقط من النتيجة
        $this->limit = 1;
        [$sql, $bindings] = $this->buildSelectQuery();
        $stmt = $this->execute($sql, $bindings);
        $row = $stmt->fetch(PDO::FETCH_NUM);
        return $row !== false ? $row[0] : null;
    }

    /**
     * عدد الصفوف
     */
    public function count(string $column = '*'): int
    {
        // حفظ select الأصلي
        $originalSelect = $this->select;
        $originalLimit  = $this->limit;
        $originalOrders = $this->orders;
        $originalOffset = $this->offset;

        // تعيين COUNT فقط
        $this->select = ["COUNT({$column}) AS aggregate"];
        $this->limit  = 1;
        $this->orders = [];
        $this->offset = null;

        [$sql, $bindings] = $this->buildSelectQuery();
        $stmt = $this->execute($sql, $bindings);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = $row !== false ? (int)($row['aggregate'] ?? 0) : 0;

        // استعادة الحالة الأصلية (للسماح بـ chaining)
        $this->select = $originalSelect;
        $this->limit  = $originalLimit;
        $this->orders = $originalOrders;
        $this->offset = $originalOffset;

        return $count;
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    /**
     * تنفيذ INSERT
     */
    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $bindings = array_values($data);

        $sql = 'INSERT INTO ' . $this->table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $this->execute($sql, $bindings);

        return (int)Connection::getPdo()->lastInsertId();
    }

    /**
     * تنفيذ INSERT متعدد
     */
    public function insertMany(array $rows): int
    {
        if (empty($rows)) return 0;

        $columns = array_keys($rows[0]);
        $placeholders = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        $allPlaceholders = implode(', ', array_fill(0, count($rows), $placeholders));
        $bindings = [];

        foreach ($rows as $row) {
            foreach ($columns as $col) {
                $bindings[] = $row[$col];
            }
        }

        $sql = 'INSERT INTO ' . $this->table . ' (' . implode(', ', $columns) . ') VALUES ' . $allPlaceholders;
        $stmt = $this->execute($sql, $bindings);

        return $stmt->rowCount();
    }

    /**
     * تنفيذ UPDATE
     */
    public function update(array $data): int
    {
        $setParts = [];
        $bindings = [];

        foreach ($data as $column => $value) {
            $setParts[] = "{$column} = ?";
            $bindings[] = $value;
        }

        $sql = 'UPDATE ' . $this->table . ' SET ' . implode(', ', $setParts);

        // إضافة WHERE
        if (!empty($this->wheres)) {
            $whereParts = [];
            foreach ($this->wheres as $i => $w) {
                $prefix = $i === 0 ? '' : ' ' . $w['boolean'] . ' ';
                if ($w['type'] === 'basic') {
                    $whereParts[] = $prefix . $w['column'] . ' ' . $w['operator'] . ' ?';
                    $bindings[] = $w['value'];
                } else {
                    $whereParts[] = $prefix . $w['sql'];
                }
            }
            $sql .= ' WHERE ' . implode('', $whereParts);
        }

        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * تنفيذ DELETE
     */
    public function delete(): int
    {
        $sql = 'DELETE FROM ' . $this->table;
        $bindings = [];

        if (!empty($this->wheres)) {
            $whereParts = [];
            foreach ($this->wheres as $i => $w) {
                $prefix = $i === 0 ? '' : ' ' . $w['boolean'] . ' ';
                if ($w['type'] === 'basic') {
                    $whereParts[] = $prefix . $w['column'] . ' ' . $w['operator'] . ' ?';
                    $bindings[] = $w['value'];
                } else {
                    $whereParts[] = $prefix . $w['sql'];
                }
            }
            $sql .= ' WHERE ' . implode('', $whereParts);
        }

        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * Upsert (INSERT ... ON DUPLICATE KEY UPDATE)
     */
    public function upsert(array $insert, array $update): int
    {
        $columns = array_keys($insert);
        $placeholders = array_fill(0, count($columns), '?');
        $bindings = array_values($insert);

        $updateParts = [];
        foreach ($update as $col => $val) {
            if (is_int($col)) {
                // $val هو اسم عمود
                $updateParts[] = "{$val} = VALUES({$val})";
            } else {
                $updateParts[] = "{$col} = ?";
                $bindings[] = $val;
            }
        }

        $sql = 'INSERT INTO ' . $this->table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')'
             . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updateParts);

        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * تنفيذ استعلام خام
     *
     * @param string $sql
     * @param array  $bindings
     * @return PDOStatement
     */
    private function execute(string $sql, array $bindings): PDOStatement
    {
        $pdo  = Connection::getPdo();
        $stmt = $pdo->prepare($sql);

        // ربط القيم بالأنواع الصحيحة
        foreach ($bindings as $i => $value) {
            $param = $i + 1;
            if (is_int($value)) {
                $stmt->bindValue($param, $value, PDO::PARAM_INT);
            } elseif (is_bool($value)) {
                $stmt->bindValue($param, $value ? 1 : 0, PDO::PARAM_INT);
            } elseif (is_null($value)) {
                $stmt->bindValue($param, null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue($param, (string)$value, PDO::PARAM_STR);
            }
        }

        $stmt->execute();
        Connection::incrementQueryCount();

        return $stmt;
    }

    /**
     * تنفيذ استعلام خام (raw SQL)
     */
    public static function raw(string $sql, array $bindings = []): PDOStatement
    {
        $pdo  = Connection::getPdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($bindings);
        Connection::incrementQueryCount();
        return $stmt;
    }
}
