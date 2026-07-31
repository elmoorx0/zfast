<?php
/**
 * Model - النموذج الأساسي (Base Model) - اختياري
 *
 * يوفر طبقة رفيعة فوق Query Builder لتبسيط العمليات الشائعة.
 * لا يُحمّل إلا إذا استخدمته نماذجك، فلا يؤثر على الأداء.
 *
 * @package ZFast\System\Database
 */

namespace ZFast\System\Database;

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
     */
    protected array $fillable = [];

    /**
     * الحقول المخفية عند التحويل لـ array/JSON
     */
    protected array $hidden = [];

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
        return QueryBuilder::table($instance->getTable());
    }

    /**
     * العثور على سجل بالـ ID
     */
    public static function find(int $id): ?array
    {
        $instance = new static();
        return self::query()->where($instance->primaryKey, $id)->first();
    }

    /**
     * الحصول على كل السجلات
     */
    public static function all(): array
    {
        return self::query()->get();
    }

    /**
     * إنشاء سجل جديد
     */
    public static function create(array $data): int
    {
        $instance = new static();
        $filtered  = $instance->filterFillable($data);
        return self::query()->insert($filtered);
    }

    /**
     * تحديث سجل
     */
    public static function updateWhere(array $data, array $conditions): int
    {
        $instance = new static();
        $filtered  = $instance->filterFillable($data);
        $qb = self::query();
        foreach ($conditions as $col => $val) {
            $qb->where($col, $val);
        }
        return $qb->update($filtered);
    }

    /**
     * حذف سجلات بشروط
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
     * تكوين نموذج من سجل
     */
    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
        return $this;
    }
}
