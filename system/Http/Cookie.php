<?php
/**
 * Cookie - إدارة الكوكيز بأمان
 *
 * - HttpOnly افتراضياً
 * - SameSite=Lax افتراضياً
 * - Secure تلقائياً عند HTTPS
 * - يدعم التوقيع (signed cookies) لمنع التلاعب
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

final class Cookie
{
    private static ?string $signingKey = null;

    /**
     * تعيين مفتاح التوقيع (للـ signed cookies)
     *
     * @param string $key
     * @return void
     */
    public static function setSigningKey(string $key): void
    {
        self::$signingKey = $key;
    }

    /**
     * تعيين كوكي
     *
     * @param string      $name
     * @param string      $value
     * @param int         $minutes  مدة الصلاحية بالدقائق (0 = جلسة)
     * @param string      $path
     * @param string|null $domain
     * @param bool        $secure
     * @param bool        $httpOnly
     * @param string      $sameSite  Strict|Lax|None
     * @return bool
     */
    public static function set(
        string $name,
        string $value,
        int $minutes = 60,
        string $path = '/',
        ?string $domain = null,
        ?bool $secure = null,
        bool $httpOnly = true,
        string $sameSite = 'Lax'
    ): bool {
        // Secure تلقائي عند HTTPS
        if ($secure === null) {
            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        }

        $expiry = $minutes > 0 ? time() + ($minutes * 60) : 0;

        // PHP 7.3+ يدعم مصفوفة options
        $options = [
            'expires'  => $expiry,
            'path'     => $path,
            'domain'   => $domain,
            'secure'   => $secure,
            'httponly' => $httpOnly,
            'samesite' => $sameSite,
        ];

        return setcookie($name, $value, $options);
    }

    /**
     * تعيين كوكي مُوقّع (signed) - يمنع التلاعب
     *
     * @param string $name
     * @param string $value
     * @param int    $minutes
     * @return bool
     */
    public static function setSigned(string $name, string $value, int $minutes = 60): bool
    {
        $key = self::getSigningKey();

        $signature = hash_hmac('sha256', $value, $key);
        $signedValue = $value . '|' . $signature;

        return self::set($name, $signedValue, $minutes);
    }

    /**
     * الحصول على مفتاح التوقيع (مع fallback آمن)
     */
    private static function getSigningKey(): string
    {
        if (self::$signingKey !== null) {
            return self::$signingKey;
        }

        // محاولة قراءة المفتاح من .env
        $envKey = getenv('APP_KEY');
        if ($envKey && $envKey !== '') {
            self::$signingKey = $envKey;
            return self::$signingKey;
        }

        // fallback: نستخدم hash من HTTP_HOST + مسار المشروع
        // ملاحظة: هذا أقل أماناً، يُنصح بتعيين APP_KEY في .env
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $path = dirname(__DIR__, 3);
        self::$signingKey = 'zfast-' . hash('sha256', $host . $path);
        return self::$signingKey;
    }

    /**
     * قراءة كوكي
     *
     * @param string $name
     * @param mixed  $default
     * @return mixed
     */
    public static function get(string $name, mixed $default = null): mixed
    {
        return $_COOKIE[$name] ?? $default;
    }

    /**
     * قراءة كوكي مُوقّع مع التحقق من التوقيع
     *
     * @param string $name
     * @param mixed  $default
     * @return mixed
     */
    public static function getSigned(string $name, mixed $default = null): mixed
    {
        $value = $_COOKIE[$name] ?? null;
        if ($value === null) {
            return $default;
        }

        $parts = explode('|', $value, 2);
        if (count($parts) !== 2) {
            return $default;
        }

        [$originalValue, $signature] = $parts;

        $key = self::getSigningKey();
        $expectedSignature = hash_hmac('sha256', $originalValue, $key);

        if (!hash_equals($expectedSignature, $signature)) {
            return $default; // تلاعب محتمل
        }

        return $originalValue;
    }

    /**
     * هل الكوكي موجود؟
     */
    public static function has(string $name): bool
    {
        return isset($_COOKIE[$name]);
    }

    /**
     * حذف كوكي
     *
     * @param string $name
     * @param string $path
     * @return bool
     */
    public static function forget(string $name, string $path = '/'): bool
    {
        if (!isset($_COOKIE[$name])) {
            return true;
        }

        unset($_COOKIE[$name]);

        return setcookie($name, '', [
            'expires'  => time() - 3600,
            'path'     => $path,
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * قراءة كل الكوكيز
     */
    public static function all(): array
    {
        return $_COOKIE;
    }
}
