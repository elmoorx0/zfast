<?php
/**
 * Model - النموذج الأساسي (Base Model) - اختياري
 *
 * يوفر طبقة رفيعة فوق Query Builder لتبسيط العمليات الشائعة.
 * لا يُحمّل إلا إذا استخدمته نماذجك، فلا يؤثر على الأداء.
 *
 * الميزات:
 * - ActiveRecord خفيف (find, create, update, delete, save)
 * - Mass assignment protection (fillable)
 * - Hidden attributes (للتحويل لـ array/JSON)
 * - Casts (تحويل أنواع تلقائي)
 * - Timestamps تلقائية (created_at, updated_at)
 * - Soft deletes (deleted_at)
 * - Accessors/Mutators (getFooAttribute/setFooAttribute)
 *
 * @package ZFast\System\Database
 */

namespace ZFast\System\Database;

use Exception;

abstract class Model
{
    /**
     * اسم الجدول المرتبط بالنموذج
     */
    protected string $table;

    /**
     * المفتاح الأساسي
     */
    protected string $primaryKey = 'id';

    /**
     * الحقول القابلة للتعبئة (mass assignable)
     * @var array<int, string>
     */
    protected array $fillable = [];

    /**
     * الحقول المخفية عند التحويل لـ array/JSON
     * @var array<int, string>
     */
    protected array $hidden = [];

    /**
     * تحويل أنواع تلقائي
     * @var array<string, string>
     */
    protected array $casts = [];

    /**
     * هل نستخدم timestamps تلقائية؟
     */
    protected bool $timestamps = true;

    /**
     * هل نستخدم soft deletes؟
     */
    protected bool $softDeletes = false;

    /**
     * اسم حقل created_at
     */
    protected string $createdAtColumn = 'created_at';

    /**
     * اسم حقل updated_at
     */
    protected string $updatedAtColumn = 'updated_at';

    /**
     * اسم حقل deleted_at (للـ soft deletes)
     */
    protected string $deletedAtColumn = 'deleted_at';

    /**
     * العلاقات المُحمّلة (lazy)
     * @var array<string, mixed>
     */
    private array $loadedRelations = [];

    /**
     * البيانات الفعلية للسجل
     * @var array<string, mixed>
     */
    protected array $attributes = [];

    /**
     * البيانات الأصلية (قبل التعديل)
     * @var array<string, mixed>
     */
    protected array $original = [];

    /**
     * هل السجل موجود في DB؟
     */
    protected bool $exists = false;

    /**
     * الحصول على اسم الجدول
     */
    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * بدء Query Builder للجدول
     */
    public static function query(): QueryBuilder
    {
        $instance = new static();
        $qb = QueryBuilder::table($instance->getTable());

        // إضافة soft deletes filter تلقائياً
        if ($instance->softDeletes) {
            $qb->whereNull($instance->deletedAtColumn);
        }

        return $qb;
    }

    /**
     * بدء Query Builder شامل المحذوفات (soft deletes)
     */
    public static function withTrashed(): QueryBuilder
    {
        $instance = new static();
        return QueryBuilder::table($instance->getTable());
    }

    /**
     * بدء Query Builder للمحذوفات فقط
     */
    public static function onlyTrashed(): QueryBuilder
    {
        $instance = new static();
        return QueryBuilder::table($instance->getTable())
            ->whereNotNull($instance->deletedAtColumn);
    }

    /**
     * العثور على سجل بالـ ID
     */
    public static function find(int $id): ?static
    {
        $instance = new static();
        $row = self::query()->where($instance->primaryKey, $id)->first();

        if (!$row) return null;

        return $instance->newFromBuilder($row);
    }

    /**
     * العثور على سجل أو طرح استثناء
     */
    public static function findOrFail(int $id): static
    {
        $model = self::find($id);
        if ($model === null) {
            throw new Exception("No record found for " . static::class . " with ID {$id}");
        }
        return $model;
    }

    /**
     * العثور على سجل بـ column=value
     */
    public static function findBy(string $column, mixed $value): ?static
    {
        $instance = new static();
        $row = self::query()->where($column, $value)->first();

        if (!$row) return null;

        return $instance->newFromBuilder($row);
    }

    /**
     * الحصول على كل السجلات
     * @return array<int, static>
     */
    public static function all(): array
    {
        $instance = new static();
        $rows = self::query()->get();

        return array_map(fn($row) => $instance->newFromBuilder($row), $rows);
    }

    /**
     * الحصول على أول سجل
     */
    public static function first(): ?static
    {
        $instance = new static();
        $row = self::query()->first();

        if (!$row) return null;

        return $instance->newFromBuilder($row);
    }

    /**
     * إنشاء سجل جديد
     */
    public static function create(array $data): static
    {
        $instance = new static();
        $filtered = $instance->filterFillable($data);

        // إضافة timestamps
        if ($instance->timestamps) {
            $now = date('Y-m-d H:i:s');
            if (!isset($filtered[$instance->createdAtColumn])) {
                $filtered[$instance->createdAtColumn] = $now;
            }
            if (!isset($filtered[$instance->updatedAtColumn])) {
                $filtered[$instance->updatedAtColumn] = $now;
            }
        }

        $id = self::query()->insert($filtered);
        $row = self::query()->where($instance->primaryKey, $id)->first();

        return $instance->newFromBuilder($row);
    }

    /**
     * تحديث سجلات بشروط
     */
    public static function updateWhere(array $data, array $conditions): int
    {
        $instance = new static();
        $filtered = $instance->filterFillable($data);

        // إضافة updated_at
        if ($instance->timestamps && !isset($filtered[$instance->updatedAtColumn])) {
            $filtered[$instance->updatedAtColumn] = date('Y-m-d H:i:s');
        }

        $qb = self::query();
        foreach ($conditions as $col => $val) {
            $qb->where($col, $val);
        }
        return $qb->update($filtered);
    }

    /**
     * حذف سجلات بشروط (hard delete)
     */
    public static function deleteWhere(array $conditions): int
    {
        $qb = self::query();
        foreach ($conditions as $col => $val) {
            $qb->where($col, $val);
        }
        return $qb->delete();
    }

    /**
     * عدّ السجلات
     */
    public static function count(): int
    {
        return self::query()->count();
    }

    // ============================================================
    //  Instance methods (ActiveRecord pattern)
    // ============================================================

    /**
     * إنشاء instance جديد من بيانات DB
     */
    public function newFromBuilder(array $attributes): static
    {
        $model = new static();
        $model->setRawAttributes($attributes);
        $model->exists = true;
        return $model;
    }

    /**
     * تعيين البيانات الخام (من DB)
     */
    public function setRawAttributes(array $attributes): self
    {
        $this->attributes = $attributes;
        $this->original   = $attributes;
        return $this;
    }

    /**
     * تكوين نموذج من بيانات (مع fillable filter)
     */
    public function fill(array $attributes): self
    {
        $filtered = $this->filterFillable($attributes);

        foreach ($filtered as $key => $value) {
            $this->setAttribute($key, $value);
        }

        return $this;
    }

    /**
     * تعيين سمة (مع تطبيق mutator)
     */
    public function setAttribute(string $key, mixed $value): self
    {
        // تطبيق mutator (setFooAttribute)
        $mutator = 'set' . str_replace('_', '', ucwords($key, '_')) . 'Attribute';
        if (method_exists($this, $mutator)) {
            $value = $this->$mutator($value);
        }

        // تطبيق cast
        if (isset($this->casts[$key])) {
            $value = $this->castTo($value, $this->casts[$key]);
        }

        $this->attributes[$key] = $value;
        return $this;
    }

    /**
     * الحصول على سمة (مع تطبيق accessor و cast)
     */
    public function getAttribute(string $key): mixed
    {
        if (!array_key_exists($key, $this->attributes)) {
            return null;
        }

        $value = $this->attributes[$key];

        // تطبيق accessor (getFooAttribute)
        $accessor = 'get' . str_replace('_', '', ucwords($key, '_')) . 'Attribute';
        if (method_exists($this, $accessor)) {
            return $this->$accessor($value);
        }

        // تطبيق cast
        if (isset($this->casts[$key])) {
            return $this->castFrom($value, $this->casts[$key]);
        }

        return $value;
    }

    /**
     * cast قيمة قبل التخزين
     */
    private function castTo(mixed $value, string $type): mixed
    {
        return match ($type) {
            'int', 'integer' => (int)$value,
            'float', 'double' => (float)$value,
            'string' => (string)$value,
            'bool', 'boolean' => (bool)$value,
            'array' => is_array($value) ? $value : (is_string($value) ? json_decode($value, true) ?? [] : []),
            'json' => is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE),
            'datetime' => $value instanceof \DateTime ? $value->format('Y-m-d H:i:s') : (string)$value,
            'date' => $value instanceof \DateTime ? $value->format('Y-m-d') : (string)$value,
            default => $value,
        };
    }

    /**
     * cast قيمة من DB إلى PHP
     */
    private function castFrom(mixed $value, string $type): mixed
    {
        if ($value === null) return null;

        return match ($type) {
            'int', 'integer' => (int)$value,
            'float', 'double' => (float)$value,
            'string' => (string)$value,
            'bool', 'boolean' => in_array(strtolower((string)$value), ['1', 'true', 'yes', 'on'], true),
            'array' => is_string($value) ? json_decode($value, true) ?? [] : (array)$value,
            'json' => is_string($value) ? json_decode($value, true) : $value,
            'datetime' => new \DateTime((string)$value),
            'date' => new \DateTime((string)$value),
            default => $value,
        };
    }

    /**
     * الحصول على البيانات الخام
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * التحويل إلى array (مع إخفاء hidden attributes)
     */
    public function toArray(): array
    {
        $result = [];

        foreach ($this->attributes as $key => $value) {
            if (in_array($key, $this->hidden, true)) continue;
            $result[$key] = $this->getAttribute($key);
        }

        return $result;
    }

    /**
     * التحويل إلى JSON
     */
    public function toJson(int $options = 0): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | $options);
    }

    /**
     * حفظ السجل (insert أو update)
     */
    public function save(): bool
    {
        if ($this->exists) {
            return $this->performUpdate();
        }

        return $this->performInsert();
    }

    /**
     * تنفيذ INSERT
     */
    private function performInsert(): bool
    {
        $data = $this->attributes;

        // إضافة timestamps
        if ($this->timestamps) {
            $now = date('Y-m-d H:i:s');
            if (!isset($data[$this->createdAtColumn])) {
                $data[$this->createdAtColumn] = $now;
                $this->attributes[$this->createdAtColumn] = $now;
            }
            if (!isset($data[$this->updatedAtColumn])) {
                $data[$this->updatedAtColumn] = $now;
                $this->attributes[$this->updatedAtColumn] = $now;
            }
        }

        $filtered = $this->filterFillable($data);
        $id = self::query()->insert($filtered);

        if ($id > 0) {
            $this->attributes[$this->primaryKey] = $id;
        }

        $this->exists  = true;
        $this->original = $this->attributes;

        return true;
    }

    /**
     * تنفيذ UPDATE (فقط الحقول المعدّلة)
     */
    private function performUpdate(): bool
    {
        // تحديد الحقول المعدّلة فقط
        $dirty = array_diff_assoc($this->attributes, $this->original);

        if (empty($dirty)) {
            return true; // لا شيء لتحديثه
        }

        // إضافة updated_at
        if ($this->timestamps && !isset($dirty[$this->updatedAtColumn])) {
            $dirty[$this->updatedAtColumn] = date('Y-m-d H:i:s');
        }

        $filtered = $this->filterFillable($dirty);
        $affected = self::query()
            ->where($this->primaryKey, $this->attributes[$this->primaryKey])
            ->update($filtered);

        $this->original = $this->attributes;

        return $affected >= 0;
    }

    /**
     * حذف السجل
     */
    public function delete(): bool
    {
        if (!$this->exists) return false;

        if ($this->softDeletes) {
            // soft delete - تحديث deleted_at
            $affected = self::query()
                ->where($this->primaryKey, $this->attributes[$this->primaryKey])
                ->update([$this->deletedAtColumn => date('Y-m-d H:i:s')]);
        } else {
            // hard delete
            $affected = self::query()
                ->where($this->primaryKey, $this->attributes[$this->primaryKey])
                ->delete();
        }

        if ($affected > 0) {
            $this->exists = false;
            return true;
        }

        return false;
    }

    /**
     * استعادة سجل محذوف (soft delete)
     */
    public function restore(): bool
    {
        if (!$this->softDeletes || !$this->exists) return false;

        $affected = static::withTrashed()
            ->where($this->primaryKey, $this->attributes[$this->primaryKey])
            ->update([$this->deletedAtColumn => null]);

        return $affected > 0;
    }

    /**
     * حذف دائم (force delete)
     */
    public function forceDelete(): bool
    {
        if (!$this->exists) return false;

        $affected = static::withTrashed()
            ->where($this->primaryKey, $this->attributes[$this->primaryKey])
            ->delete();

        if ($affected > 0) {
            $this->exists = false;
            return true;
        }

        return false;
    }

    /**
     * تحديث السجل ببيانات جديدة
     */
    public function update(array $data): bool
    {
        $this->fill($data);
        return $this->save();
    }

    /**
     * إعادة تحميل السجل من DB
     */
    public function refresh(): self
    {
        if (!$this->exists) return $this;

        $row = self::query()
            ->where($this->primaryKey, $this->attributes[$this->primaryKey])
            ->first();

        if ($row) {
            $this->setRawAttributes($row);
        }

        return $this;
    }

    // ============================================================
    //  Helpers
    // ============================================================

    /**
     * فلترة البيانات حسب $fillable
     */
    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }

        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * Magic getter - يصل للـ attributes
     */
    public function __get(string $key): mixed
    {
        return $this->getAttribute($key);
    }

    /**
     * Magic setter - يحدّث الـ attributes
     */
    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Magic isset
     */
    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * String representation (JSON)
     */
    public function __toString(): string
    {
        return $this->toJson();
    }

    // ============================================================
    //  Relationships (Relations between models)
    // ============================================================

    /**
     * علاقة HasOne - نموذج واحد مرتبط
     *
     * مثال في User model:
     *   public function profile() {
     *       return $this->hasOne(Profile::class, 'user_id');
     *   }
     *
     * @param string $related       الفئة المرتبطة
     * @param string $foreignKey    المفتاح الأجنبي في الجدول المرتبط
     * @param string|null $localKey المفتاح المحلي (default: primaryKey)
     * @return object|null
     */
    protected function hasOne(string $related, string $foreignKey, ?string $localKey = null): ?object
    {
        $localKey = $localKey ?? $this->primaryKey;
        $localValue = $this->attributes[$localKey] ?? null;

        if ($localValue === null) return null;

        $instance = new $related();
        $row = QueryBuilder::table($instance->getTable())
            ->where($foreignKey, $localValue)
            ->first();

        if (!$row) return null;

        return $instance->newFromBuilder($row);
    }

    /**
     * علاقة HasMany - عدة نماذج مرتبطة
     *
     * مثال في User model:
     *   public function posts() {
     *       return $this->hasMany(Post::class, 'user_id');
     *   }
     *
     * @param string $related
     * @param string $foreignKey
     * @param string|null $localKey
     * @return array<int, object>
     */
    protected function hasMany(string $related, string $foreignKey, ?string $localKey = null): array
    {
        $localKey = $localKey ?? $this->primaryKey;
        $localValue = $this->attributes[$localKey] ?? null;

        if ($localValue === null) return [];

        $instance = new $related();
        $rows = QueryBuilder::table($instance->getTable())
            ->where($foreignKey, $localValue)
            ->get();

        return array_map(fn($row) => $instance->newFromBuilder($row), $rows);
    }

    /**
     * علاقة BelongsTo - النموذج الحالي ينتمي لآخر
     *
     * مثال في Post model:
     *   public function user() {
     *       return $this->belongsTo(User::class, 'user_id');
     *   }
     *
     * @param string $related
     * @param string $foreignKey
     * @param string $ownerKey
     * @return object|null
     */
    protected function belongsTo(string $related, string $foreignKey, string $ownerKey = 'id'): ?object
    {
        $foreignValue = $this->attributes[$foreignKey] ?? null;

        if ($foreignValue === null) return null;

        $instance = new $related();
        $row = QueryBuilder::table($instance->getTable())
            ->where($ownerKey, $foreignValue)
            ->first();

        if (!$row) return null;

        return $instance->newFromBuilder($row);
    }

    /**
     * علاقة ManyToMany (عبر pivot table)
     *
     * مثال في User model:
     *   public function roles() {
     *       return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id');
     *   }
     *
     * @param string $related
     * @param string $pivotTable
     * @param string $foreignPivotKey
     * @param string $relatedPivotKey
     * @return array<int, object>
     */
    protected function belongsToMany(string $related, string $pivotTable, string $foreignPivotKey, string $relatedPivotKey): array
    {
        $localValue = $this->attributes[$this->primaryKey] ?? null;
        if ($localValue === null) return [];

        $relatedInstance = new $related();
        $relatedTable = $relatedInstance->getTable();

        $rows = QueryBuilder::table($relatedTable)
            ->join($pivotTable, $pivotTable . '.' . $relatedPivotKey, '=', $relatedTable . '.' . $relatedInstance->primaryKey)
            ->where($pivotTable . '.' . $foreignPivotKey, $localValue)
            ->get();

        return array_map(fn($row) => $relatedInstance->newFromBuilder($row), $rows);
    }

    /**
     * تحميل علاقة (lazy loading)
     *
     * مثال:
     *   $user = User::find(1);
     *   $posts = $user->load('posts');
     */
    public function load(string $relation): mixed
    {
        if (isset($this->loadedRelations[$relation])) {
            return $this->loadedRelations[$relation];
        }

        if (method_exists($this, $relation)) {
            $this->loadedRelations[$relation] = $this->$relation();
            return $this->loadedRelations[$relation];
        }

        return null;
    }

    /**
     * تحميل عدة علاقات
     *
     * @param array<int, string> $relations
     */
    public function loadMany(array $relations): self
    {
        foreach ($relations as $relation) {
            $this->load($relation);
        }
        return $this;
    }

    /**
     * الحصول على علاقة محمّلة
     */
    public function getRelation(string $name): mixed
    {
        return $this->loadedRelations[$name] ?? null;
    }

    /**
     * إضافة العلاقات لـ toArray()
     *
     * @param array<int, string> $relations
     */
    public function toArrayWithRelations(array $relations = []): array
    {
        $data = $this->toArray();

        foreach ($relations as $name) {
            $related = $this->load($name);
            if ($related === null) continue;

            if (is_array($related)) {
                $data[$name] = array_map(fn($item) => $item instanceof self ? $item->toArray() : $item, $related);
            } elseif ($related instanceof self) {
                $data[$name] = $related->toArray();
            } else {
                $data[$name] = $related;
            }
        }

        return $data;
    }
}
