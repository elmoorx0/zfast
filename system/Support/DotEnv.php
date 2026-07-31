<?php
/**
 * DotEnv - قارئ ملفات .env خفيف (بلا تبعيات خارجية)
 *
 * InfinityFree قد لا يدعم getenv() للمتغيرات المخصصة، لذا نقرأ .env يدوياً.
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class DotEnv
{
    private static bool $loaded = false;

    /**
     * تحميل ملف .env إن وُجد
     *
     * @param string $filePath
     * @return void
     */
    public static function load(string $filePath): void
    {
        if (self::$loaded || !is_file($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            // تجاهل التعليقات
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            // تجاهل export prefix إن وُجد
            if (strpos($line, 'export ') === 0) {
                $line = substr($line, 7);
            }

            // فصل المفتاح عن القيمة
            $equalsPos = strpos($line, '=');
            if ($equalsPos === false) {
                continue;
            }

            $key   = trim(substr($line, 0, $equalsPos));
            $value = trim(substr($line, $equalsPos + 1));

            // إزالة علامات الاقتباس
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last  = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // معالجة متغيرات البيئة المُدمجة (${VAR})
            $value = preg_replace_callback('/\$\{([A-Z0-9_]+)\}/', function ($m) {
                return getenv($m[1]) ?: '';
            }, $value);

            // تعيين فقط إذا لم تكن معرّفة مسبقاً (لا نكتب فوق env vars الحقيقية)
            if (getenv($key) === false) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    /**
     * تحميل من المسار الأساسي
     */
    public static function loadFromBase(string $basePath): void
    {
        self::load($basePath . '/.env');
    }

    /**
     * هل تم تحميل .env؟
     */
    public static function isLoaded(): bool
    {
        return self::$loaded;
    }
}
