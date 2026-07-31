<?php
/**
 * Date - Helper للتواريخ (Carbon-like خفيف)
 *
 * مُحسّن:
 * - يدعم العربية والإنجليزية
 * - يدعم relative time (منذ X دقيقة)
 * - يدعم الفروق بين تاريخين
 * - يدعم التنسيقات المختلفة
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class DateHelper
{
    /**
     * أسماء الأشهر بالعربية
     */
    private const AR_MONTHS = [
        'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
        'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'
    ];

    /**
     * أسماء الأيام بالعربية
     */
    private const AR_DAYS = [
        'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'
    ];

    /**
     * تنسيق تاريخ بالعربية
     *
     * @param string|int|\DateTime $date
     * @param string $format  (مثل: 'Y-m-d', 'full', 'long', 'short')
     * @return string
     */
    public static function formatAr(mixed $date, string $format = 'Y-m-d'): string
    {
        $timestamp = self::toTimestamp($date);
        if ($timestamp === null) return '';

        return match ($format) {
            'full'  => self::AR_DAYS[date('w', $timestamp)] . '، ' . date('j', $timestamp) . ' ' . self::AR_MONTHS[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp),
            'long'  => date('j', $timestamp) . ' ' . self::AR_MONTHS[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp),
            'short' => date('j/n/Y', $timestamp),
            'time'  => date('H:i', $timestamp),
            'datetime' => date('j/n/Y H:i', $timestamp),
            default => date($format, $timestamp),
        };
    }

    /**
     * تنسيق نسبي (منذ X)
     *
     * @param string|int|\DateTime $date
     * @return string
     */
    public static function ago(mixed $date): string
    {
        $timestamp = self::toTimestamp($date);
        if ($timestamp === null) return '';

        $diff = time() - $timestamp;

        if ($diff < 60) return 'منذ لحظات';
        if ($diff < 3600) {
            $minutes = (int)($diff / 60);
            return "منذ {$minutes} دقيقة";
        }
        if ($diff < 86400) {
            $hours = (int)($diff / 3600);
            return "منذ {$hours} ساعة";
        }
        if ($diff < 604800) {
            $days = (int)($diff / 86400);
            return "منذ {$days} يوم";
        }
        if ($diff < 2592000) {
            $weeks = (int)($diff / 604800);
            return "منذ {$weeks} أسبوع";
        }
        if ($diff < 31536000) {
            $months = (int)($diff / 2592000);
            return "منذ {$months} شهر";
        }
        $years = (int)($diff / 31536000);
        return "منذ {$years} سنة";
    }

    /**
     * تنسيق نسبي بالإنجليزية
     */
    public static function agoEn(mixed $date): string
    {
        $timestamp = self::toTimestamp($date);
        if ($timestamp === null) return '';

        $diff = time() - $timestamp;

        if ($diff < 60) return 'just now';
        if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
        if ($diff < 604800) return floor($diff / 86400) . ' days ago';
        if ($diff < 2592000) return floor($diff / 604800) . ' weeks ago';
        if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
        return floor($diff / 31536000) . ' years ago';
    }

    /**
     * الفرق بين تاريخين
     *
     * @param mixed $start
     * @param mixed $end
     * @return array{days: int, hours: int, minutes: int, seconds: int}
     */
    public static function diff(mixed $start, mixed $end): array
    {
        $startTs = self::toTimestamp($start) ?? time();
        $endTs   = self::toTimestamp($end) ?? time();

        $diff = abs($endTs - $startTs);

        return [
            'days'    => (int)floor($diff / 86400),
            'hours'   => (int)floor(($diff % 86400) / 3600),
            'minutes' => (int)floor(($diff % 3600) / 60),
            'seconds' => $diff % 60,
            'total_seconds' => $diff,
        ];
    }

    /**
     * تحويل أي نوع إلى timestamp
     */
    private static function toTimestamp(mixed $date): ?int
    {
        if ($date === null) return null;

        if (is_int($date)) return $date;

        if ($date instanceof \DateTime) {
            return $date->getTimestamp();
        }

        if (is_string($date)) {
            $ts = strtotime($date);
            return $ts !== false ? $ts : null;
        }

        return null;
    }

    /**
     * التحقق من صحة تاريخ
     */
    public static function isValid(string $date, string $format = 'Y-m-d'): bool
    {
        $d = \DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }

    /**
     * اليوم الحالي
     */
    public static function today(string $format = 'Y-m-d'): string
    {
        return date($format);
    }

    /**
     * الآن
     */
    public static function now(string $format = 'Y-m-d H:i:s'): string
    {
        return date($format);
    }

    /**
     * إضافة فترة لتاريخ
     *
     * @param mixed $date
     * @param string $interval  (مثل: '+1 day', '+1 month', '-1 year')
     * @param string $format
     * @return string
     */
    public static function add(mixed $date, string $interval, string $format = 'Y-m-d H:i:s'): string
    {
        $ts = self::toTimestamp($date);
        if ($ts === null) return '';

        $newTs = strtotime($interval, $ts);
        return $newTs !== false ? date($format, $newTs) : '';
    }

    /**
     * ISO 8601 timestamp
     */
    public static function iso(mixed $date = null): string
    {
        $ts = self::toTimestamp($date) ?? time();
        return date('c', $ts);
    }

    /**
     * تاريخ بـ timezone معين
     */
    public static function inTimezone(mixed $date, string $timezone, string $format = 'Y-m-d H:i:s'): string
    {
        $ts = self::toTimestamp($date);
        if ($ts === null) return '';

        $dt = new \DateTime('now', new \DateTimeZone($timezone));
        $dt->setTimestamp($ts);
        return $dt->format($format);
    }
}
