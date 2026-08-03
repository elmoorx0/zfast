<?php
/**
 * Number - Helper للعمليات على الأرقام
 *
 * ميزات:
 * - تنسيق الأرقام
 * - تنسيق العملات
 * - نسب مئوية
 * - تحويلات
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Number
{
    /**
     * تنسيق رقم بفواصل الآلاف
     *
     * @param int|float $number
     * @param int $decimals
     * @return string
     */
    public static function format(int|float $number, int $decimals = 0): string
    {
        return number_format($number, $decimals, '.', ',');
    }

    /**
     * تنسيق بالعربية (فاصلة كفاصلة عشرية)
     */
    public static function formatAr(int|float $number, int $decimals = 0): string
    {
        return number_format($number, $decimals, '٫', '٬');
    }

    /**
     * تنسيق عملة
     *
     * @param int|float $number
     * @param string $currency  ('SAR', 'USD', 'EUR', 'EGP')
     * @return string
     */
    public static function currency(int|float $number, string $currency = 'USD'): string
    {
        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'SAR' => 'ر.س',
            'EGP' => 'ج.م',
            'AED' => 'د.إ',
            'KWD' => 'د.ك',
            'QAR' => 'ر.ق',
            'BHD' => 'د.ب',
            'OMR' => 'ر.ع',
            'JOD' => 'د.أ',
            'TRY' => '₺',
            'JPY' => '¥',
        ];

        $symbol = $symbols[$currency] ?? $currency;
        $formatted = number_format($number, 2, '.', ',');

        // العملات العربية تُكتب بعد الرقم
        if (in_array($currency, ['SAR', 'EGP', 'AED', 'KWD', 'QAR', 'BHD', 'OMR', 'JOD'])) {
            return $formatted . ' ' . $symbol;
        }

        return $symbol . $formatted;
    }

    /**
     * نسبة مئوية
     *
     * @param int|float $value
     * @param int|float $total
     * @param int $decimals
     * @return string
     */
    public static function percentage(int|float $value, int|float $total, int $decimals = 1): string
    {
        if ($total == 0) return '0%';
        return round(($value / $total) * 100, $decimals) . '%';
    }

    /**
     * تقريب لـ N خانة عشرية
     */
    public static function round(int|float $number, int $decimals = 2): float
    {
        return round($number, $decimals);
    }

    /**
     * تقريب للأعلى
     */
    public static function ceil(int|float $number): int
    {
        return (int)ceil($number);
    }

    /**
     * تقريب للأسفل
     */
    public static function floor(int|float $number): int
    {
        return (int)floor($number);
    }

    /**
     * تحديد نطاق
     */
    public static function clamp(int|float $number, int|float $min, int|float $max): int|float
    {
        return max($min, min($max, $number));
    }

    /**
     * تنسيق حجم ملف (bytes to human readable)
     */
    public static function fileSize(int $bytes): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * تنسيق رقم كبير (1K, 1M, 1B)
     */
    public static function abbreviate(int $number): string
    {
        if ($number >= 1000000000) {
            return round($number / 1000000000, 1) . 'B';
        }
        if ($number >= 1000000) {
            return round($number / 1000000, 1) . 'M';
        }
        if ($number >= 1000) {
            return round($number / 1000, 1) . 'K';
        }
        return (string)$number;
    }

    /**
     * تحويل string لرقم
     */
    public static function parse(string $value): int|float
    {
        // إزالة الفواصل
        $value = str_replace([',', ' '], '', $value);

        if (str_contains($value, '.')) {
            return (float)$value;
        }

        return (int)$value;
    }

    /**
     * رقم عشوائي ضمن نطاق
     */
    public static function random(int $min, int $max): int
    {
        return random_int($min, $max);
    }

    /**
     * هل الرقم زوجي؟
     */
    public static function isEven(int $number): bool
    {
        return $number % 2 === 0;
    }

    /**
     * هل الرقم فردي؟
     */
    public static function isOdd(int $number): bool
    {
        return $number % 2 !== 0;
    }

    /**
     * هل الرقم أولي؟
     */
    public static function isPrime(int $number): bool
    {
        if ($number < 2) return false;
        if ($number === 2) return true;
        if ($number % 2 === 0) return false;

        for ($i = 3; $i <= sqrt($number); $i += 2) {
            if ($number % $i === 0) return false;
        }

        return true;
    }
}
