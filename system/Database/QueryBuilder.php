<?php
/**
 * QueryBuilder - بناء استعلامات SQL بطلاقة مع Prepared Statements
 *
 * مُحسّن:
 * - لا يفتح اتصال قاعدة البيانات إلا عند تنفيذ الاستعلام فعلياً.
 * - يدعم Prepared Statements حقيقية (لا emulate).
 * - خفيف جداً، بدون Reflection أو تحليل schema.
 * - تأمين أسماء الجداول والأعمدة (identifier quoting) لتفادي SQL injection.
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
    private bool   $distinct = false;
    private ?int   $lock = null;  // FOR UPDATE / FOR SHARE

    /**
     * أنواع القفل
     */
    public const LOCK_NONE  = 0;
    public const LOCK_UPDATE = 1;  // FOR UPDATE
    public const LOCK_SHARE  = 2;  // FOR SHARE

    public function __construct(string $table)
    {
        $this->table = $this->quoteIdentifier($table);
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
     * تأمين identifier (column/table name) بـ backticks
     *
     * هذا يحمي من SQL injection في أسماء الجداول/الأعمدة.
     * الأسماء مع نقطة (table.column) تُعالَج بشكل صحيح.
     * الأسماء مع alias (col AS alias) تُعالَج بشكل صحيح.
     * التعابير الخام (مع space أو function calls) تُرجع كما هي.
     */
    private function quoteIdentifier(string $name): string
    {
        $name = trim($name);

        // إذا كان تعبير خام (يحتوي على space، function call، *، أو operators)، نتركه كما هو
        if ($name === '*' || preg_match('/[\s(]/', $name) || str_starts_with($name, "'")) {
            return $name;
        }

        // التعامل مع alias (AS)
        if (stripos($name, ' AS ') !== false) {
            $parts = preg_split('/\s+AS\s+/i', $name);
            $result = [];
            foreach ($parts as $p) {
                $result[] = $this->quoteIdentifier($p);
            }
            return implode(' AS ', $result);
        }

        // التعامل مع table.column
        if (strpos($name, '.') !== false) {
            $parts = explode('.', $name);
            $result = [];
            foreach ($parts as $p) {
                if ($p === '*') {
                    $result[] = '*';
                } else {
                    $result[] = '`' . str_replace('`', '``', $p) . '`';
                }
            }
            return implode('.', $result);
        }

        // اسم بسيط
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * تحديد الأعمدة
     */
    public function select(string ...$columns): self
    {
        $this->select = array_map([$this, 'quoteIdentifier'], $columns);
        return $this;
    }

    public function selectRaw(string $expression): self
    {
        $this->select[] = $expression;
        return $this;
    }

    /**
     * SELECT DISTINCT
     */
    public function distinct(): self
    {
        $this->distinct = true;
        return $this;
    }

    /**
     * شروط WHERE - تدعم =, !=, <, >, <=, >=, LIKE, IN, NOT IN, IS NULL, IS NOT NULL
     *
     * أنماط الاستخدام:
     *   where('column', value)             // column = value
     *   where('column', '>', value)        // column > value
     *   where('column', '!=', value)       // column != value
     */
    public function where(string $column, mixed $operator = null, mixed $value = null): self
    {
        // where('column', value) - الـ operator الافتراضي =
        if ($value === null && $operator !== null) {
            $value    = $operator;
            $operator = '=';
        }

        // التحقق من الـ operator (لتفادي SQL injection)
        $operator = $this->validateOperator((string)$operator);

        $this->wheres[] = [
            'type'     => 'basic',
            'column'   => $this->quoteIdentifier($column),
            'operator' => $operator,
            'value'    => $value,
            'boolean'  => 'AND',
        ];
        $this->bindings[] = $value;
        return $this;
    }

    public function orWhere(string $column, mixed $operator = null, mixed $value = null): self
    {
        if ($value === null && $operator !== null) {
            $value    = $operator;
            $operator = '=';
        }

        $operator = $this->validateOperator((string)$operator);

        $this->wheres[] = [
            'type'     => 'basic',
            'column'   => $this->quoteIdentifier($column),
            'operator' => $operator,
            'value'    => $value,
            'boolean'  => 'OR',
        ];
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * where في مجموعة (مع quotes)
     *
     *   whereGroup(function($q) {
     *       $q->where('a', 1)->orWhere('b', 2);
     *   })
     */
    public function whereGroup(callable $callback, string $boolean = 'AND'): self
    {
        $group = new self(str_replace('`', '', $this->table));
        $callback($group);

        $this->wheres[] = [
            'type'       => 'group',
            'wheres'     => $group->wheres,
            'bindings'   => $group->bindings,
            'boolean'    => $boolean,
        ];

        foreach ($group->bindings as $b) {
            $this->bindings[] = $b;
        }

        return $this;
    }

    public function orWhereGroup(callable $callback): self
    {
        return $this->whereGroup($callback, 'OR');
    }

    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            // whereIn مع مصفوفة فارغة = لا شيء
            $this->wheres[] = ['type' => 'raw', 'sql' => '1 = 0', 'boolean' => 'AND'];
            return $this;
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = ['type' => 'in', 'sql' => "{$col} IN ({$placeholders})", 'boolean' => 'AND'];
        foreach ($values as $v) $this->bindings[] = $v;
        return $this;
    }

    public function whereNotIn(string $column, array $values): self
    {
        if (empty($values)) {
            return $this; // لا قيد
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = ['type' => 'in', 'sql' => "{$col} NOT IN ({$placeholders})", 'boolean' => 'AND'];
        foreach ($values as $v) $this->bindings[] = $v;
        return $this;
    }

    public function whereNull(string $column): self
    {
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = ['type' => 'null', 'sql' => "{$col} IS NULL", 'boolean' => 'AND'];
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = ['type' => 'null', 'sql' => "{$col} IS NOT NULL", 'boolean' => 'AND'];
        return $this;
    }

    public function whereLike(string $column, string $value): self
    {
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = [
            'type'     => 'raw',
            'sql'      => "{$col} LIKE ?",
            'boolean'  => 'AND',
        ];
        $this->bindings[] = $value;
        return $this;
    }

    public function whereNotLike(string $column, string $value): self
    {
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = [
            'type'     => 'raw',
            'sql'      => "{$col} NOT LIKE ?",
            'boolean'  => 'AND',
        ];
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * whereBetween - column BETWEEN ? AND ?
     */
    public function whereBetween(string $column, mixed $min, mixed $max): self
    {
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = [
            'type'     => 'raw',
            'sql'      => "{$col} BETWEEN ? AND ?",
            'boolean'  => 'AND',
        ];
        $this->bindings[] = $min;
        $this->bindings[] = $max;
        return $this;
    }

    public function whereNotBetween(string $column, mixed $min, mixed $max): self
    {
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = [
            'type'     => 'raw',
            'sql'      => "{$col} NOT BETWEEN ? AND ?",
            'boolean'  => 'AND',
        ];
        $this->bindings[] = $min;
        $this->bindings[] = $max;
        return $this;
    }

    public function whereDate(string $column, string $date): self
    {
        $col = $this->quoteIdentifier($column);
        $this->wheres[] = [
            'type'     => 'raw',
            'sql'      => "DATE({$col}) = ?",
            'boolean'  => 'AND',
        ];
        $this->bindings[] = $date;
        return $this;
    }

    public function whereColumn(string $first, string $operator, string $second): self
    {
        $operator = $this->validateOperator($operator);
        $first  = $this->quoteIdentifier($first);
        $second = $this->quoteIdentifier($second);
        $this->wheres[] = [
            'type'     => 'raw',
            'sql'      => "{$first} {$operator} {$second}",
            'boolean'  => 'AND',
        ];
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

    public function orWhereRaw(string $sql, array $bindings = []): self
    {
        $this->wheres[] = ['type' => 'raw', 'sql' => $sql, 'boolean' => 'OR'];
        foreach ($bindings as $b) $this->bindings[] = $b;
        return $this;
    }

    /**
     * التحقق من أن الـ operator مسموح به (لتفادي SQL injection)
     */
    private function validateOperator(string $operator): string
    {
        $allowed = ['=', '!=', '<>', '<', '>', '<=', '>=', '<=>', 'LIKE', 'NOT LIKE', 'REGEXP', 'NOT REGEXP'];
        $upper = strtoupper($operator);
        foreach ($allowed as $a) {
            if (strtoupper($a) === $upper) {
                return $a;
            }
        }
        return '=';  // fallback آمن
    }

    /**
     * JOIN
     */
    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $type = strtoupper($type);
        $allowedTypes = ['INNER', 'LEFT', 'RIGHT', 'FULL', 'CROSS'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'INNER';
        }

        $table = $this->quoteIdentifier($table);
        $first = $this->quoteIdentifier($first);
        $operator = $this->validateOperator($operator);
        $second = $this->quoteIdentifier($second);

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

    public function rightJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'RIGHT');
    }

    public function crossJoin(string $table): self
    {
        $table = $this->quoteIdentifier($table);
        $this->joins[] = [
            'type'  => 'CROSS',
            'table' => $table,
            'sql'   => $table,
        ];
        return $this;
    }

    /**
     * ترتيب
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $col = $this->quoteIdentifier($column);
        $this->orders[] = "{$col} {$direction}";
        return $this;
    }

    public function orderByRaw(string $sql): self
    {
        $this->orders[] = $sql;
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
     * Reorder - إزالة كل الـ orders
     */
    public function reorder(): self
    {
        $this->orders = [];
        return $this;
    }

    /**
     * حدود وإزاحة
     */
    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    public function forPage(int $page, int $perPage = 15): self
    {
        $page = max(1, $page);
        return $this->limit($perPage)->offset(($page - 1) * $perPage);
    }

    /**
     * GROUP BY / HAVING
     */
    public function groupBy(string ...$columns): self
    {
        $this->groupBy = implode(', ', array_map([$this, 'quoteIdentifier'], $columns));
        return $this;
    }

    public function groupByRaw(string $sql): self
    {
        $this->groupBy = $sql;
        return $this;
    }

    public function having(string $column, string $operator, mixed $value): self
    {
        $col = $this->quoteIdentifier($column);
        $operator = $this->validateOperator($operator);
        $this->having[] = "{$col} {$operator} ?";
        $this->bindings[] = $value;
        return $this;
    }

    public function havingRaw(string $sql, array $bindings = []): self
    {
        $this->having[] = $sql;
        foreach ($bindings as $b) $this->bindings[] = $b;
        return $this;
    }

    /**
     * Locking (FOR UPDATE / FOR SHARE)
     */
    public function lockForUpdate(): self
    {
        $this->lock = self::LOCK_UPDATE;
        return $this;
    }

    public function sharedLock(): self
    {
        $this->lock = self::LOCK_SHARE;
        return $this;
    }

    /**
     * بناء جملة SELECT النهائية
     *
     * @return array{0: string, 1: array}  [sql, bindings]
     */
    private function buildSelectQuery(): array
    {
        $sql = 'SELECT ';

        if ($this->distinct) {
            $sql .= 'DISTINCT ';
        }

        $sql .= implode(', ', $this->select) . ' FROM ' . $this->table;

        // JOINs
        foreach ($this->joins as $join) {
            $sql .= ' ' . $join['type'] . ' JOIN ' . $join['sql'];
        }

        // WHERE
        $whereSql = $this->buildWhereClause();
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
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

        // Locking
        if ($this->lock === self::LOCK_UPDATE) {
            $sql .= ' FOR UPDATE';
        } elseif ($this->lock === self::LOCK_SHARE) {
            $sql .= ' FOR SHARE';
        }

        return [$sql, $this->bindings];
    }

    /**
     * بناء جملة WHERE (مشترك بين SELECT/UPDATE/DELETE)
     */
    private function buildWhereClause(): string
    {
        if (empty($this->wheres)) {
            return '';
        }

        $whereParts = [];
        foreach ($this->wheres as $i => $w) {
            $prefix = $i === 0 ? '' : ' ' . $w['boolean'] . ' ';

            if ($w['type'] === 'basic') {
                $whereParts[] = $prefix . $w['column'] . ' ' . $w['operator'] . ' ?';
            } elseif ($w['type'] === 'group') {
                // مجموعة شروط بين قوسين
                $groupSql = $this->buildGroupWhere($w['wheres']);
                $whereParts[] = $prefix . '(' . $groupSql . ')';
            } else {
                // raw / in / null
                $whereParts[] = $prefix . $w['sql'];
            }
        }

        return implode('', $whereParts);
    }

    /**
     * بناء جملة WHERE لمجموعة (group)
     */
    private function buildGroupWhere(array $wheres): string
    {
        $parts = [];
        foreach ($wheres as $i => $w) {
            $prefix = $i === 0 ? '' : ' ' . $w['boolean'] . ' ';

            if ($w['type'] === 'basic') {
                $parts[] = $prefix . $w['column'] . ' ' . $w['operator'] . ' ?';
            } elseif ($w['type'] === 'group') {
                $parts[] = $prefix . '(' . $this->buildGroupWhere($w['wheres']) . ')';
            } else {
                $parts[] = $prefix . $w['sql'];
            }
        }
        return implode('', $parts);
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
        $this->select = [$this->quoteIdentifier($column)];
        $this->limit = 1;
        [$sql, $bindings] = $this->buildSelectQuery();
        $stmt = $this->execute($sql, $bindings);
        $row = $stmt->fetch(PDO::FETCH_NUM);
        return $row !== false ? $row[0] : null;
    }

    /**
     * الحصول على عمود واحد كـ array (قيم العمود لكل الصفوف)
     *
     * @return array<int, mixed>
     */
    public function pluck(string $column): array
    {
        $this->select = [$this->quoteIdentifier($column)];
        [$sql, $bindings] = $this->buildSelectQuery();
        $stmt = $this->execute($sql, $bindings);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * عدد الصفوف
     */
    public function count(string $column = '*'): int
    {
        return (int) $this->aggregate('COUNT', $column);
    }

    public function sum(string $column): int|float
    {
        return $this->aggregate('SUM', $column) ?: 0;
    }

    public function avg(string $column): int|float
    {
        return $this->aggregate('AVG', $column) ?: 0;
    }

    public function min(string $column): int|float|string|null
    {
        return $this->aggregate('MIN', $column);
    }

    public function max(string $column): int|float|string|null
    {
        return $this->aggregate('MAX', $column);
    }

    /**
     * تنفيذ دالة تجميعية
     */
    private function aggregate(string $function, string $column = '*'): int|float|string|null
    {
        // حفظ الحالة الأصلية
        $originalSelect = $this->select;
        $originalLimit  = $this->limit;
        $originalOrders = $this->orders;
        $originalOffset = $this->offset;

        // بناء عمود الـ aggregate
        if ($column === '*') {
            $aggColumn = "{$function}(*)";
        } else {
            $aggColumn = "{$function}({$this->quoteIdentifier($column)})";
        }

        $this->select = ["{$aggColumn} AS aggregate"];
        $this->limit  = 1;
        $this->orders = [];
        $this->offset = null;

        [$sql, $bindings] = $this->buildSelectQuery();
        $stmt = $this->execute($sql, $bindings);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $result = $row !== false ? ($row['aggregate'] ?? null) : null;

        // استعادة الحالة
        $this->select = $originalSelect;
        $this->limit  = $originalLimit;
        $this->orders = $originalOrders;
        $this->offset = $originalOffset;

        return $result;
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function doesntExist(): bool
    {
        return !$this->exists();
    }

    /**
     * تنفيذ INSERT
     */
    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $bindings = array_values($data);

        $quotedColumns = array_map([$this, 'quoteIdentifier'], $columns);
        $sql = 'INSERT INTO ' . $this->table . ' (' . implode(', ', $quotedColumns) . ') VALUES (' . implode(', ', $placeholders) . ')';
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
        $quotedColumns = array_map([$this, 'quoteIdentifier'], $columns);
        $placeholders = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        $allPlaceholders = implode(', ', array_fill(0, count($rows), $placeholders));
        $bindings = [];

        foreach ($rows as $row) {
            foreach ($columns as $col) {
                $bindings[] = $row[$col];
            }
        }

        $sql = 'INSERT INTO ' . $this->table . ' (' . implode(', ', $quotedColumns) . ') VALUES ' . $allPlaceholders;
        $stmt = $this->execute($sql, $bindings);

        return $stmt->rowCount();
    }

    /**
     * INSERT IGNORE (تجاهل التكرارات)
     */
    public function insertOrIgnore(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $bindings = array_values($data);

        $quotedColumns = array_map([$this, 'quoteIdentifier'], $columns);
        $sql = 'INSERT IGNORE INTO ' . $this->table . ' (' . implode(', ', $quotedColumns) . ') VALUES (' . implode(', ', $placeholders) . ')';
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
            $col = $this->quoteIdentifier($column);
            $setParts[] = "{$col} = ?";
            $bindings[] = $value;
        }

        $sql = 'UPDATE ' . $this->table . ' SET ' . implode(', ', $setParts);

        // إضافة WHERE
        $whereSql = $this->buildWhereClause();
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
            $bindings = array_merge($bindings, $this->bindings);
        }

        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * زيادة قيمة عمود
     */
    public function increment(string $column, int $by = 1, array $extra = []): int
    {
        $col = $this->quoteIdentifier($column);
        $setParts = ["{$col} = {$col} + ?"];
        $bindings = [$by];

        foreach ($extra as $k => $v) {
            $c = $this->quoteIdentifier($k);
            $setParts[] = "{$c} = ?";
            $bindings[] = $v;
        }

        $sql = 'UPDATE ' . $this->table . ' SET ' . implode(', ', $setParts);
        $whereSql = $this->buildWhereClause();
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
            $bindings = array_merge($bindings, $this->bindings);
        }

        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * إنقاص قيمة عمود
     */
    public function decrement(string $column, int $by = 1, array $extra = []): int
    {
        return $this->increment($column, -$by, $extra);
    }

    /**
     * تنفيذ DELETE
     */
    public function delete(): int
    {
        $sql = 'DELETE FROM ' . $this->table;
        $bindings = [];

        $whereSql = $this->buildWhereClause();
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
            $bindings = $this->bindings;
        }

        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * Upsert (INSERT ... ON DUPLICATE KEY UPDATE)
     *
     * @param array $insert  البيانات للإدخال
     * @param array $update  الأعمدة للتحديث (إن تكرر) - يمكن أن تكون:
     *                       ['col1' => value, 'col2' => value]  (قيم جديدة)
     *                       ['col1', 'col2']  (استخدام VALUES())
     */
    public function upsert(array $insert, array $update): int
    {
        $columns = array_keys($insert);
        $quotedColumns = array_map([$this, 'quoteIdentifier'], $columns);
        $placeholders = array_fill(0, count($columns), '?');
        $bindings = array_values($insert);

        $updateParts = [];
        foreach ($update as $col => $val) {
            if (is_int($col)) {
                // $val هو اسم عمود - استخدم VALUES(val)
                $c = $this->quoteIdentifier($val);
                $updateParts[] = "{$c} = VALUES({$c})";
            } else {
                $c = $this->quoteIdentifier($col);
                $updateParts[] = "{$c} = ?";
                $bindings[] = $val;
            }
        }

        $sql = 'INSERT INTO ' . $this->table . ' (' . implode(', ', $quotedColumns) . ') VALUES (' . implode(', ', $placeholders) . ')'
             . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updateParts);

        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * TRUNCATE (تفريغ الجدول)
     */
    public function truncate(): void
    {
        $sql = 'TRUNCATE TABLE ' . $this->table;
        Connection::getPdo()->exec($sql);
        Connection::incrementQueryCount();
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
            } elseif (is_float($value)) {
                $stmt->bindValue($param, (string)$value, PDO::PARAM_STR);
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

        foreach ($bindings as $i => $value) {
            $param = is_int($i) ? $i + 1 : $i;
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
     * الحصول على SQL النهائي (لأغراض الـ debugging)
     *
     * @return array{sql: string, bindings: array}
     */
    public function toSql(): array
    {
        [$sql, $bindings] = $this->buildSelectQuery();
        return ['sql' => $sql, 'bindings' => $bindings];
    }

    /**
     * استنساخ الـ builder (للتفرعات)
     */
    public function clone(): self
    {
        return clone $this;
    }

    /**
     * Magic clone - نسخة عميقة
     */
    public function __clone()
    {
        // الكائنات الداخلية array تُنسخ تلقائياً
    }
}
