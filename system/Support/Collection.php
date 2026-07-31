<?php
/**
 * Collection - معالجة مصفوفات بطلاقة (Fluent)
 *
 * مستوحاة من Laravel Collection لكن أخف بكثير.
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Collection
{
    private array $items;

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    /**
     * إنشاء من مصفوفة
     */
    public static function make(array $items = []): self
    {
        return new self($items);
    }

    /**
     * الحصول على كل العناصر
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * الحصول على قيمة بمفتاح (dot notation)
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->items, $key, $default);
    }

    /**
     * عدد العناصر
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * هل فارغة؟
     */
    public function isEmpty(): bool
    {
        return empty($this->items);
    }

    /**
     * هل غير فارغة؟
     */
    public function isNotEmpty(): bool
    {
        return !$this->isEmpty();
    }

    /**
     * تطبيق callback على كل عنصر
     */
    public function map(callable $callback): self
    {
        $keys = array_keys($this->items);
        $values = array_map($callback, $this->items, $keys);
        return new self(array_combine($keys, $values) ?: []);
    }

    /**
     * تصفية العناصر
     */
    public function filter(?callable $callback = null): self
    {
        if ($callback === null) {
            return new self(array_filter($this->items));
        }
        return new self(array_filter($this->items, $callback, ARRAY_FILTER_USE_BOTH));
    }

    /**
     * تحويل لـ array آخر بعد callback
     */
    public function each(callable $callback): self
    {
        foreach ($this->items as $key => $item) {
            if ($callback($item, $key) === false) {
                break;
            }
        }
        return $this;
    }

    /**
     * أخذ أول N عناصر
     */
    public function take(int $limit): self
    {
        if ($limit < 0) {
            return new self(array_slice($this->items, $limit));
        }
        return new self(array_slice($this->items, 0, $limit));
    }

    /**
     * أول عنصر
     */
    public function first(?callable $callback = null, mixed $default = null): mixed
    {
        if ($callback === null) {
            return empty($this->items) ? $default : reset($this->items);
        }

        foreach ($this->items as $key => $value) {
            if ($callback($value, $key)) return $value;
        }
        return $default;
    }

    /**
     * آخر عنصر
     */
    public function last(?callable $callback = null, mixed $default = null): mixed
    {
        if ($callback === null) {
            return empty($this->items) ? $default : end($this->items);
        }
        return self::make(array_reverse($this->items, true))->first($callback, $default);
    }

    /**
     * دمج مع مصفوفة
     */
    public function merge(array $items): self
    {
        return new self(array_merge($this->items, $items));
    }

    /**
     * تقسيم إلى chunks
     */
    public function chunk(int $size): self
    {
        return new self(array_chunk($this->items, $size));
    }

    /**
     * تجميع حسب مفتاح
     */
    public function groupBy(string $key): self
    {
        $groups = [];
        foreach ($this->items as $item) {
            if (is_array($item) && isset($item[$key])) {
                $groups[$item[$key]][] = $item;
            }
        }
        return new self($groups);
    }

    /**
     * استخراج عمود
     */
    public function pluck(string $value, ?string $key = null): self
    {
        return new self(Arr::pluck($this->items, $value, $key));
    }

    /**
     * فرز
     */
    public function sort(int $flags = SORT_REGULAR): self
    {
        $items = $this->items;
        sort($items, $flags);
        return new self($items);
    }

    /**
     * فرز بمفتاح
     */
    public function sortBy(string $key, int $direction = SORT_ASC): self
    {
        $items = $this->items;
        usort($items, function ($a, $b) use ($key, $direction) {
            $aVal = is_array($a) ? ($a[$key] ?? null) : null;
            $bVal = is_array($b) ? ($b[$key] ?? null) : null;
            return $direction === SORT_ASC ? $aVal <=> $bVal : $bVal <=> $aVal;
        });
        return new self($items);
    }

    /**
     * عكس الترتيب
     */
    public function reverse(): self
    {
        return new self(array_reverse($this->items, true));
    }

    /**
     * إزالة التكرارات
     */
    public function unique(int $flags = SORT_STRING): self
    {
        return new self(array_unique($this->items, $flags));
    }

    /**
     * تحويل لـ JSON
     */
    public function toJson(int $options = 0): string
    {
        return json_encode($this->items, $options);
    }

    /**
     * تحويل لـ string مع glue
     */
    public function implode(string $glue): string
    {
        return implode($glue, $this->items);
    }

    /**
     * مجموع قيم رقمية
     */
    public function sum(?callable $callback = null): int|float
    {
        if ($callback === null) {
            return array_sum($this->items);
        }
        return array_sum(array_map($callback, $this->items));
    }

    /**
     * متوسط قيم رقمية
     */
    public function avg(?callable $callback = null): int|float|null
    {
        $count = $this->count();
        if ($count === 0) return null;
        return $this->sum($callback) / $count;
    }

    /**
     * أكبر قيمة
     */
    public function max(?callable $callback = null): mixed
    {
        if ($callback === null) {
            return max($this->items);
        }
        return max(array_map($callback, $this->items));
    }

    /**
     * أصغر قيمة
     */
    public function min(?callable $callback = null): mixed
    {
        if ($callback === null) {
            return min($this->items);
        }
        return min(array_map($callback, $this->items));
    }

    /**
     * تحويل إلى array عادية
     */
    public function toArray(): array
    {
        return $this->items;
    }

    /**
     * Iterator support
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    /**
     * ArrayAccess - isset
     */
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->items[$offset]);
    }

    /**
     * ArrayAccess - get
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->items[$offset] ?? null;
    }

    /**
     * ArrayAccess - set
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->items[] = $value;
        } else {
            $this->items[$offset] = $value;
        }
    }

    /**
     * ArrayAccess - unset
     */
    public function offsetUnset(mixed $offset): void
    {
        unset($this->items[$offset]);
    }
}
