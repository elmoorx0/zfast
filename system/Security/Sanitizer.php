<?php
/**
 * Sanitizer - تنظيف المدخلات (Input Sanitization)
 *
 * - توفر دوال تنظيف سريعة وآمنة
 * - تعمل على strings, integers, emails, URLs
 *
 * @package ZFast\System\Security
 */

namespace ZFast\System\Security;

final class Sanitizer
{
    /**
     * تنظيف نص حر (إزالة whitespace، تحديد طول أقصى)
     */
    public static function string(mixed $value, int $maxLength = 1000): string
    {
        if (!is_string($value)) {
            $value = (string)$value;
        }
        $value = trim($value);
        if ($maxLength > 0 && mb_strlen($value) > $maxLength) {
            $value = mb_substr($value, 0, $maxLength);
        }
        return $value;
    }

    /**
     * تنظيف عدد صحيح
     */
    public static function int(mixed $value, ?int $min = null, ?int $max = null): int
    {
        $value = (int)$value;
        if ($min !== null && $value < $min) $value = $min;
        if ($max !== null && $value > $max) $value = $max;
        return $value;
    }

    /**
     * تنظيف عدد عشري
     */
    public static function float(mixed $value, ?float $min = null, ?float $max = null): float
    {
        $value = (float)$value;
        if ($min !== null && $value < $min) $value = $min;
        if ($max !== null && $value > $max) $value = $max;
        return $value;
    }

    /**
     * تنظيف بريد إلكتروني
     */
    public static function email(mixed $value): string
    {
        $value = self::string($value, 254);
        // إزالة الأحرف الخطرة
        $value = filter_var($value, FILTER_SANITIZE_EMAIL);
        return $value ?: '';
    }

    /**
     * تنظيف URL
     */
    public static function url(mixed $value): string
    {
        $value = self::string($value, 2000);
        $value = filter_var($value, FILTER_SANITIZE_URL);
        return $value ?: '';
    }

    /**
     * تحويل نص إلى slug آمن لـ URLs
     */
    public static function slug(string $value, string $separator = '-'): string
    {
        // تحويل إلى ASCII (تفادي الأحرف الخاصة)
        $value = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $value) ?: $value;
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', $separator, $value);
        $value = trim($value, $separator);
        return $value;
    }

    /**
     * تنظيف HTML (إزالة الوسوم الخطرة مع الإباق على الآمنة)
     */
    public static function html(string $value, array $allowedTags = ['<p>','<br>','<b>','<i>','<strong>','<em>','<ul>','<ol>','<li>','<a>']): string
    {
        return strip_tags($value, $allowedTags);
    }

    /**
     * إزالة كل HTML
     */
    public static function plainText(string $value): string
    {
        return strip_tags($value);
    }

    /**
     * تنظيف مفتاح (للاستخدام كـ identifier)
     */
    public static function key(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '', $value);
    }

    /**
     * تنظيف مصفوفة مدخلات بقواعد
     *
     * @param array $input
     * @param array $rules  ['name' => 'string', 'age' => 'int', 'email' => 'email']
     * @return array
     */
    public static function array(array $input, array $rules): array
    {
        $clean = [];

        foreach ($rules as $field => $rule) {
            if (!isset($input[$field])) continue;

            $value = $input[$field];

            // دعم القواعد مع معاملات: 'int:1:100'
            $parts  = explode(':', $rule);
            $method = $parts[0];
            $args   = array_slice($parts, 1);

            $clean[$field] = match ($method) {
                'string'    => self::string($value, isset($args[0]) ? (int)$args[0] : 1000),
                'int'       => self::int($value, isset($args[0]) ? (int)$args[0] : null, isset($args[1]) ? (int)$args[1] : null),
                'float'     => self::float($value),
                'email'     => self::email($value),
                'url'       => self::url($value),
                'slug'      => self::slug($value),
                'key'       => self::key($value),
                'plaintext' => self::plainText((string)$value),
                'html'      => self::html((string)$value),
                default     => self::string($value),
            };
        }

        return $clean;
    }
}
