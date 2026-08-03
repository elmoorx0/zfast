<?php
/**
 * Csrf - حماية ضد هجمات Cross-Site Request Forgery
 *
 * - يولّد token لكل جلسة
 * - يخزّن في session (خفيف، لا يحتاج DB)
 * - يتحقق من كل طلب POST/PUT/DELETE
 *
 * @package ZFast\System\Security
 */

namespace ZFast\System\Security;

final class Csrf
{
    private static ?string $token = null;

    /**
     * تهيئة الجلسة بأمان (لمرة واحدة فقط)
     */
    public static function initSession(): void
    {
        // استخدام Session class الموحد
        \ZFast\System\Http\Session::start();
    }

    /**
     * الحصول على token CSRF (يُنشأ لمرة واحدة في الجلسة)
     */
    public static function token(): string
    {
        if (self::$token !== null) {
            return self::$token;
        }

        self::initSession();

        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        self::$token = $_SESSION['_csrf_token'];
        return self::$token;
    }

    /**
     * التحقق من صحة token
     */
    public static function verify(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        self::initSession();

        if (empty($_SESSION['_csrf_token'])) {
            return false;
        }

        // hash_equals لتفادي timing attacks
        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    /**
     * تجديد token (بعد تسجيل الدخول مثلاً)
     */
    public static function regenerate(): string
    {
        self::initSession();
        session_regenerate_id(true);
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        self::$token = $_SESSION['_csrf_token'];
        return self::$token;
    }
}
