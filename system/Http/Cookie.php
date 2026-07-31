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
        if (self::$signingKey === null) {
            // إذا لم يُحدد مفتاح، نستخدم قيمة افتراضية (أقل أماناً)
            self::$signingKey = 'zfast-default-key-' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        $signature = hash_hmac('sha256', $value, self::$signingKey);
        $signedValue = $value . '|' . $signature;

        return self::set($name, $signedValue, $minutes);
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

        if (self::$signingKey === null) {
            self::$signingKey = 'zfast-default-key-' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        $expectedSignature = hash_hmac('sha256', $originalValue, self::$signingKey);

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
