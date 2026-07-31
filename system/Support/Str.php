<?php
/**
 * Str - دوال مساعدة للنصوص
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Str
{
    /**
     * تحويل إلى camelCase
     */
    public static function camel(string $value): string
    {
        $value = ucwords(str_replace(['-', '_'], ' ', $value));
        return lcfirst(str_replace(' ', '', $value));
    }

    /**
     * تحويل إلى snake_case
     */
    public static function snake(string $value, string $delimiter = '_'): string
    {
        $value = preg_replace('/\s+/u', '', ucwords($value));
        $value = preg_replace('/(.)(?=[A-Z])/u', '$1' . $delimiter, $value);
        return mb_strtolower($value);
    }

    /**
     * تحويل إلى kebab-case
     */
    public static function kebab(string $value): string
    {
        return self::snake($value, '-');
    }

    /**
     * تحويل إلى StudlyCase (PascalCase)
     */
    public static function studly(string $value): string
    {
        $value = ucwords(str_replace(['-', '_'], ' ', $value));
        return str_replace(' ', '', $value);
    }

    /**
     * تحويل إلى slug آمن لـ URL
     */
    public static function slug(string $value, string $separator = '-'): string
    {
        // تحويل إلى ASCII (إن أمكن)
        if (function_exists('transliterator_transliterate')) {
            $transliterated = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $value);
            if ($transliterated !== false) {
                $value = $transliterated;
            }
        }

        $value = mb_strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/u', $separator, $value);
        $value = trim($value, $separator);

        return $value;
    }

    /**
     * اقتطاع نص مع إضافة لاحقة
     */
    public static function limit(string $value, int $limit = 100, string $end = '...'): string
    {
        if (mb_strwidth($value, 'UTF-8') <= $limit) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, $limit, 'UTF-8')) . $end;
    }

    /**
     * اقتطاع بكلمات صحيحة
     */
    public static function words(string $value, int $words = 30, string $end = '...'): string
    {
        $arr = preg_split('/\s+/u', $value);
        if (count($arr) <= $words) {
            return $value;
        }

        return implode(' ', array_slice($arr, 0, $words)) . $end;
    }

    /**
     * هل النص يبدأ بـ؟
     */
    public static function startsWith(string $haystack, string|array $needles): bool
    {
        foreach ((array)$needles as $needle) {
            if ($needle !== '' && str_starts_with($haystack, $needle)) {
                return true;
            }
        }
        return false;
    }

    /**
     * هل النص ينتهي بـ؟
     */
    public static function endsWith(string $haystack, string|array $needles): bool
    {
        foreach ((array)$needles as $needle) {
            if ($needle !== '' && str_ends_with($haystack, $needle)) {
                return true;
            }
        }
        return false;
    }

    /**
     * هل يحتوي النص على؟
     */
    public static function contains(string $haystack, string|array $needles): bool
    {
        foreach ((array)$needles as $needle) {
            if ($needle !== '' && mb_strpos($haystack, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * توليد نص عشوائي
     */
    public static function random(int $length = 16): string
    {
        $bytes = random_bytes(ceil($length / 2));
        return substr(bin2hex($bytes), 0, $length);
    }

    /**
     * توليد UUID v4
     */
    public static function uuid(): string
    {
        return \ZFast\System\Security\Hash::uuid();
    }

    /**
     * تكرار نص
     */
    public static function repeat(string $value, int $times): string
    {
        return str_repeat($value, $times);
    }

    /**
     * استبدال أول occurrence فقط
     */
    public static function replaceFirst(string $search, string $replace, string $subject): string
    {
        if ($search === '') return $subject;
        $pos = strpos($subject, $search);
        if ($pos !== false) {
            return substr($subject, 0, $pos) . $replace . substr($subject, $pos + strlen($search));
        }
        return $subject;
    }

    /**
     * استبدال آخر occurrence فقط
     */
    public static function replaceLast(string $search, string $replace, string $subject): string
    {
        if ($search === '') return $subject;
        $pos = strrpos($subject, $search);
        if ($pos !== false) {
            return substr($subject, 0, $pos) . $replace . substr($subject, $pos + strlen($search));
        }
        return $subject;
    }

    /**
     * إزالة whitespace من البداية والنهاية فقط
     */
    public static function trim(string $value, string $chars = " \t\n\r\0\x0B"): string
    {
        return trim($value, $chars);
    }

    /**
     * تحويل النص إلى title case
     */
    public static function title(string $value): string
    {
        return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * تحويل إلى uppercase
     */
    public static function upper(string $value): string
    {
        return mb_strtoupper($value, 'UTF-8');
    }

    /**
     * تحويل إلى lowercase
     */
    public static function lower(string $value): string
    {
        return mb_strtolower($value, 'UTF-8');
    }

    /**
     * عكس النص
     */
    public static function reverse(string $value): string
    {
        return implode('', array_reverse(preg_split('//u', $value)));
    }

    /**
     * هل النص فارغ؟
     */
    public static function isEmpty(?string $value): bool
    {
        return $value === null || trim($value) === '';
    }
}
