<?php
/**
 * Arr - دوال مساعدة للمصفوفات
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Arr
{
    /**
     * الحصول على قيمة باستخدام dot notation
     *
     * @param array  $array
     * @param string $key     مثل 'user.profile.name'
     * @param mixed  $default
     * @return mixed
     */
    public static function get(array $array, string $key, mixed $default = null): mixed
    {
        if (isset($array[$key])) {
            return $array[$key];
        }

        $keys = explode('.', $key);
        $value = $array;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * تعيين قيمة باستخدام dot notation
     */
    public static function set(array &$array, string $key, mixed $value): array
    {
        $keys = explode('.', $key);
        $current = &$array;

        foreach ($keys as $i => $k) {
            if ($i === count($keys) - 1) {
                $current[$k] = $value;
            } else {
                if (!isset($current[$k]) || !is_array($current[$k])) {
                    $current[$k] = [];
                }
                $current = &$current[$k];
            }
        }

        return $array;
    }

    /**
     * هل المفتاح موجود باستخدام dot notation؟
     */
    public static function has(array $array, string $key): bool
    {
        return self::get($array, $key, '__NOT_FOUND__') !== '__NOT_FOUND__';
    }

    /**
     * حذف قيمة باستخدام dot notation
     */
    public static function forget(array &$array, string $key): void
    {
        $keys = explode('.', $key);
        $current = &$array;

        foreach ($keys as $i => $k) {
            if (!is_array($current) || !array_key_exists($k, $current)) {
                return;
            }
            if ($i === count($keys) - 1) {
                unset($current[$k]);
            } else {
                $current = &$current[$k];
            }
        }
    }

    /**
     * تسطيح مصفوفة متعددة الأبعاد إلى dot notation
     */
    public static function dot(array $array, string $prepend = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $fullKey = $prepend . $key;

            if (is_array($value) && !empty($value)) {
                $result = array_merge($result, self::dot($value, $fullKey . '.'));
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }

    /**
     * القيمة الأولى من مصفوفة
     */
    public static function first(array $array, ?callable $callback = null, mixed $default = null): mixed
    {
        if ($callback === null) {
            return empty($array) ? $default : reset($array);
        }

        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $value;
            }
        }

        return $default;
    }

    /**
     * القيمة الأخيرة من مصفوفة
     */
    public static function last(array $array, ?callable $callback = null, mixed $default = null): mixed
    {
        return self::first(array_reverse($array, true), $callback, $default);
    }

    /**
     * تصفية المصفوفة - إزالة القيم الفارغة
     */
    public static function filter(array $array): array
    {
        return array_filter($array, fn($v) => $v !== null && $v !== '');
    }

    /**
     * أخذ أول N عناصر
     */
    public static function take(array $array, int $limit): array
    {
        if ($limit < 0) {
            return array_slice($array, $limit);
        }
        return array_slice($array, 0, $limit);
    }

    /**
     * تجميع حسب مفتاح
     */
    public static function pluck(array $array, string $valueKey, ?string $keyKey = null): array
    {
        $result = [];

        foreach ($array as $item) {
            if (!is_array($item)) continue;

            $value = $item[$valueKey] ?? null;

            if ($keyKey !== null && isset($item[$keyKey])) {
                $result[$item[$keyKey]] = $value;
            } else {
                $result[] = $value;
            }
        }

        return $result;
    }

    /**
     * تقسيم المصفوفة إلى chunks
     */
    public static function chunk(array $array, int $size): array
    {
        return array_chunk($array, $size);
    }

    /**
     * تحويل إلى أزواج key => value
     */
    public static function combine(array $keys, array $values): array
    {
        return array_combine($keys, $values);
    }

    /**
     * هل المصفوفة ترابطية (associative)؟
     */
    public static function isAssoc(array $array): bool
    {
        if (empty($array)) return false;
        return array_keys($array) !== range(0, count($array) - 1);
    }

    /**
     * تحويل إلى كائن
     */
    public static function toObject(array $array): object
    {
        return (object)$array;
    }

    /**
     * عمق المصفوفة (depth)
     */
    public static function depth(array $array): int
    {
        $maxDepth = 0;

        foreach ($array as $value) {
            if (is_array($value)) {
                $depth = self::depth($value);
                if ($depth > $maxDepth) {
                    $maxDepth = $depth;
                }
            }
        }

        return $maxDepth + 1;
    }
}
