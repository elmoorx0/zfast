<?php
/**
 * Repository - نمط Repository للنماذج
 *
 * يفصل بين منطق الوصول للبيانات وباقي التطبيق.
 * يوفر CRUD + queries مخصصة لكل نموذج.
 *
 * الاستخدام:
 *   class UserRepository extends Repository {
 *       protected string $table = 'users';
 *       protected string $primaryKey = 'id';
 *   }
 *
 *   $users = (new UserRepository())->all();
 *   $user = (new UserRepository())->find(1);
 *
 * @package ZFast\System\Database
 */

namespace ZFast\System\Database;

use Exception;

abstract class Repository
{
    /**
     * اسم الجدول
     */
    protected string $table;

    /**
     * المفتاح الأساسي
     */
    protected string $primaryKey = 'id';

    /**
     * الحقول القابلة للبحث
     */
    protected array $searchable = [];

    /**
     * الحقول القابلة للترتيب
     */
    protected array $sortable = [];

    /**
     * علاقات Eager load
     */
    protected array $with = [];

    /**
     * الحصول على QueryBuilder جديد
     */
    protected function query(): QueryBuilder
    {
        $qb = QueryBuilder::table($this->table);

        // تطبيق eager loading
        foreach ($this->with as $relation => $config) {
            // placeholder - يتم تنفيذها في get()
        }

        return $qb;
    }

    /**
     * الحصول على كل السجلات
     */
    public function all(): array
    {
        return $this->query()->get();
    }

    /**
     * العثور على سجل بالـ ID
     */
    public function find(int $id): ?array
    {
        return $this->query()->where($this->primaryKey, $id)->first();
    }

    /**
     * العثور على سجل أو فشل
     *
     * @throws Exception
     */
    public function findOrFail(int $id): array
    {
        $record = $this->find($id);
        if ($record === null) {
            throw new Exception("Record not found in {$this->table} with ID {$id}");
        }
        return $record;
    }

    /**
     * العثور على سجل بحقل معين
     */
    public function findBy(string $field, mixed $value): ?array
    {
        return $this->query()->where($field, $value)->first();
    }

    /**
     * العثور على عدة سجلات بحقل
     */
    public function findAllBy(string $field, mixed $value): array
    {
        return $this->query()->where($field, $value)->get();
    }

    /**
     * إنشاء سجل جديد
     */
    public function create(array $data): int
    {
        $filtered = $this->filterFillable($data);
        return QueryBuilder::table($this->table)->insert($filtered);
    }

    /**
     * تحديث سجل بالـ ID
     */
    public function update(int $id, array $data): int
    {
        $filtered = $this->filterFillable($data);
        return QueryBuilder::table($this->table)
            ->where($this->primaryKey, $id)
            ->update($filtered);
    }

    /**
     * حذف سجل بالـ ID
     */
    public function delete(int $id): int
    {
        return QueryBuilder::table($this->table)
            ->where($this->primaryKey, $id)
            ->delete();
    }

    /**
     * حذف عدة سجلات بشروط
     */
    public function deleteWhere(array $conditions): int
    {
        $qb = QueryBuilder::table($this->table);
        foreach ($conditions as $field => $value) {
            $qb->where($field, $value);
        }
        return $qb->delete();
    }

    /**
     * عدد السجلات
     */
    public function count(array $conditions = []): int
    {
        $qb = QueryBuilder::table($this->table);
        foreach ($conditions as $field => $value) {
            $qb->where($field, $value);
        }
        return $qb->count();
    }

    /**
     * هل يوجد سجل يحقق الشرط؟
     */
    public function exists(array $conditions): bool
    {
        $qb = QueryBuilder::table($this->table);
        foreach ($conditions as $field => $value) {
            $qb->where($field, $value);
        }
        return $qb->exists();
    }

    /**
     * بحث مع pagination
     *
     * @param array $filters  ['search' => 'text', 'status' => 'active', ...]
     * @param int $page
     * @param int $perPage
     * @param string $sortBy
     * @param string $sortDir
     * @return array{items: array, total: int, page: int, per_page: int, last_page: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15, string $sortBy = '', string $sortDir = 'DESC'): array
    {
        $qb = $this->query();

        // تطبيق البحث
        if (!empty($filters['search']) && !empty($this->searchable)) {
            $searchTerm = '%' . $filters['search'] . '%';
            $firstSearch = true;
            foreach ($this->searchable as $field) {
                if ($firstSearch) {
                    $qb->whereLike($field, $searchTerm);
                    $firstSearch = false;
                } else {
                    $qb->orWhere($field, 'LIKE', $searchTerm);
                }
            }
        }

        // تطبيق الفلاتر (باستثناء search)
        foreach ($filters as $key => $value) {
            if ($key === 'search' || $value === '' || $value === null) continue;
            $qb->where($key, $value);
        }

        // الترتيب
        if ($sortBy && (empty($this->sortable) || in_array($sortBy, $this->sortable, true))) {
            $qb->orderBy($sortBy, $sortDir);
        }

        // Pagination
        $total = $qb->count();
        $items = (clone $qb)->forPage($page, $perPage)->get();

        return [
            'items'     => $items,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    /**
     * فلترة البيانات حسب $fillable (إذا معرّف)
     */
    protected function filterFillable(array $data): array
    {
        if (!isset($this->fillable) || empty($this->fillable)) {
            return $data;
        }
        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * تحديث أو إنشاء (Upsert)
     */
    public function updateOrCreate(array $attributes, array $values = []): int
    {
        $existing = $this->query();
        foreach ($attributes as $field => $value) {
            $existing->where($field, $value);
        }
        $record = $existing->first();

        if ($record) {
            $this->update($record[$this->primaryKey], array_merge($attributes, $values));
            return $record[$this->primaryKey];
        }

        return $this->create(array_merge($attributes, $values));
    }

    /**
     * الحصول على أول سجل
     */
    public function first(array $conditions = [], string $orderBy = '', string $dir = 'ASC'): ?array
    {
        $qb = $this->query();
        foreach ($conditions as $field => $value) {
            $qb->where($field, $value);
        }
        if ($orderBy) {
            $qb->orderBy($orderBy, $dir);
        }
        return $qb->first();
    }

    /**
     * الحصول على آخر سجل
     */
    public function last(array $conditions = []): ?array
    {
        $qb = $this->query();
        foreach ($conditions as $field => $value) {
            $qb->where($field, $value);
        }
        $orderBy = $this->primaryKey;
        if (!empty($this->createdAtField)) {
            $orderBy = $this->createdAtField;
        }
        return $qb->orderBy($orderBy, 'DESC')->first();
    }
}
