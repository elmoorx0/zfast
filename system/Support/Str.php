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

    /**
     * هل النص UUID صحيح؟
     */
    public static function isUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    /**
     * هل النص email صحيح؟
     */
    public static function isEmail(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * هل النص URL صحيح؟
     */
    public static function isUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * هل النص JSON صحيح؟
     */
    public static function isJson(string $value): bool
    {
        if ($value === '') return false;
        json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * إزالة HTML من نص
     */
    public static function stripTags(string $value, string $allowedTags = ''): string
    {
        return strip_tags($value, $allowedTags);
    }

    /**
     * pad نص على اليسار
     */
    public static function padLeft(string $value, int $length, string $pad = ' '): string
    {
        return str_pad($value, $length, $pad, STR_PAD_LEFT);
    }

    /**
     * pad نص على اليمين
     */
    public static function padRight(string $value, int $length, string $pad = ' '): string
    {
        return str_pad($value, $length, $pad, STR_PAD_RIGHT);
    }

    /**
     * pad نص على الجانبين (center)
     */
    public static function padBoth(string $value, int $length, string $pad = ' '): string
    {
        return str_pad($value, $length, $pad, STR_PAD_BOTH);
    }

    /**
     * تحويل BBCode بسيط إلى HTML
     */
    public static function bbcode(string $value): string
    {
        $patterns = [
            '/\[b\](.*?)\[\/b\]/i'     => '<strong>$1</strong>',
            '/\[i\](.*?)\[\/i\]/i'     => '<em>$1</em>',
            '/\[u\](.*?)\[\/u\]/i'     => '<u>$1</u>',
            '/\[url=(.*?)\](.*?)\[\/url\]/i' => '<a href="$1">$2</a>',
            '/\[img\](.*?)\[\/img\]/i' => '<img src="$1" alt="">',
            '/\[code\](.*?)\[\/code\]/is' => '<pre><code>$1</code></pre>',
            '/\[quote\](.*?)\[\/quote\]/is' => '<blockquote>$1</blockquote>',
        ];

        return preg_replace(array_keys($patterns), array_values($patterns), $value);
    }

    /**
     * تحويل النص إلى mask (لإخفاء معلومات حساسة)
     * مثال: mask('1234567890', 4, 4) → '******7890'
     */
    public static function mask(string $value, int $showStart = 0, int $showEnd = 0, string $maskChar = '*'): string
    {
        $len = mb_strlen($value);
        if ($len <= $showStart + $showEnd) {
            return str_repeat($maskChar, $len);
        }

        $start = mb_substr($value, 0, $showStart);
        $end = mb_substr($value, -$showEnd);
        $maskedLength = $len - $showStart - $showEnd;

        return $start . str_repeat($maskChar, $maskedLength) . $end;
    }

    /**
     * تحويل milliseconds إلى تنسيق readable
     * مثال: 90061000 → "1d 1h 1m 1s"
     */
    public static function humanDuration(int $milliseconds): string
    {
        $seconds = intdiv($milliseconds, 1000);
        $days = intdiv($seconds, 86400);
        $seconds = $seconds % 86400;
        $hours = intdiv($seconds, 3600);
        $seconds = $seconds % 3600;
        $minutes = intdiv($seconds, 60);
        $seconds = $seconds % 60;

        $parts = [];
        if ($days > 0) $parts[] = "{$days}d";
        if ($hours > 0) $parts[] = "{$hours}h";
        if ($minutes > 0) $parts[] = "{$minutes}m";
        if ($seconds > 0 || empty($parts)) $parts[] = "{$seconds}s";

        return implode(' ', $parts);
    }

    /**
     * تحويل bytes إلى تنسيق readable
     * مثال: 1536 → "1.5 KB"
     */
    public static function humanBytes(int|float $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) return '0 B';

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * تشفير base64url (آمن لـ URLs)
     */
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * فك تشفير base64url
     */
    public static function base64UrlDecode(string $data): string
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded !== false ? $decoded : '';
    }

    /**
     * trunc إلى طول معين مع مراعاة UTF-8
     */
    public static function truncate(string $value, int $length, string $end = ''): string
    {
        if (mb_strlen($value) <= $length) return $value;
        return mb_substr($value, 0, $length) . $end;
    }

    /**
     * تحويل النص إلى ASCII (إزالة الحروف الخاصة)
     */
    public static function ascii(string $value): string
    {
        if (function_exists('transliterator_transliterate')) {
            $result = transliterator_transliterate('Any-Latin; Latin-ASCII', $value);
            if ($result !== false) return $result;
        }
        // fallback بسيط
        return preg_replace('/[^\x20-\x7E]/u', '?', $value) ?? $value;
    }

    /**
     * حساب عدد الكلمات
     */
    public static function wordCount(string $value): int
    {
        return str_word_count(strip_tags($value));
    }

    /**
     * تحويل النص إلى keyword tags
     * مثال: "Hello World, PHP" → ['hello', 'world', 'php']
     *
     * @return array<int, string>
     */
    public static function keywords(string $value, int $minLength = 2, int $limit = 20): array
    {
        $value = self::lower($value);
        $value = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $value);
        $words = preg_split('/\s+/u', $value) ?: [];
        $words = array_filter($words, fn($w) => mb_strlen($w) >= $minLength);
        $words = array_unique($words);

        return array_slice(array_values($words), 0, $limit);
    }
}
