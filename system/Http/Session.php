<?php
/**
 * Session - إدارة الجلسات (File-based, اختياري عن DB)
 *
 * مُحسّن:
 * - يدعم file-based (افتراضي) و database (اختياري)
 * - يدعم flash data (تُحذف بعد القراءة)
 * - يدعم regenerate (بعد تسجيل الدخول)
 * - يدعم CSRF integration
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

final class Session
{
    private static bool $started = false;
    private static ?string $driver = null;
    private static string $sessionPath;

    /**
     * بدء الجلسة بأمان
     *
     * @param string|null $driver  'file' (افتراضي) أو 'database'
     */
    public static function start(?string $driver = null): void
    {
        if (self::$started) return;

        self::$driver = $driver ?: 'file';

        if (self::$driver === 'file') {
            self::configureFileSession();
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        self::$started = true;

        // معالجة flash data
        if (isset($_SESSION['_flash'])) {
            $_SESSION['_flash_old'] = $_SESSION['_flash'];
            unset($_SESSION['_flash']);
        }
    }

    /**
     * تكوين جلسة file-based آمنة
     */
    private static function configureFileSession(): void
    {
        // إذا كانت الجلسة نشطة بالفعل، لا نغير الإعدادات
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // تحديد المسار بشكل صريح (لا يعتمد على __DIR__ لأنه قد يختلف)
        if (defined('ZFAST_BASE_PATH')) {
            $basePath = ZFAST_BASE_PATH;
        } else {
            // fallback: من مسار هذا الملف
            $basePath = dirname(__DIR__, 3);
        }

        self::$sessionPath = $basePath . '/storage/sessions';

        if (!is_dir(self::$sessionPath)) {
            @mkdir(self::$sessionPath, 0777, true);
        }

        // تأكد من صلاحيات الكتابة
        if (!is_writable(self::$sessionPath)) {
            @chmod(self::$sessionPath, 0777);
        }

        // إعدادات آمنة - تعيين فقط قبل بدء الجلسة
        @ini_set('session.save_handler', 'files');
        @ini_set('session.save_path', self::$sessionPath);
        @ini_set('session.name', 'zfast_session');
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_cookies', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        @ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');
        @ini_set('session.gc_maxlifetime', '7200');
        @ini_set('session.gc_probability', '1');
        @ini_set('session.gc_divisor', '1000');
    }

    /**
     * الحصول على قيمة من الجلسة
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * تعيين قيمة في الجلسة
     */
    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * هل المفتاح موجود؟
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * حذف قيمة
     */
    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * تخزين flash data (تُقرأ مرة واحدة ثم تُحذف)
     *
     * @param string $key
     * @param mixed  $value
     */
    public static function flash(string $key, mixed $value): void
    {
        self::start();
        if (!isset($_SESSION['_flash'])) {
            $_SESSION['_flash'] = [];
        }
        $_SESSION['_flash'][$key] = $value;
    }

    /**
     * قراءة flash data
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function getFlash(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION['_flash_old'][$key] ?? $default;
    }

    /**
     * هل توجد flash data؟
     */
    public static function hasFlash(string $key): bool
    {
        self::start();
        return isset($_SESSION['_flash_old'][$key]);
    }

    /**
     * تجديد معرّف الجلسة (بعد تسجيل الدخول لتفادي session fixation)
     */
    public static function regenerate(bool $deleteOld = true): void
    {
        self::start();
        session_regenerate_id($deleteOld);
    }

    /**
     * تدمير الجلسة (تسجيل الخروج)
     */
    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        self::$started = false;
    }

    /**
     * الحصول على معرّف الجلسة
     */
    public static function id(): string
    {
        self::start();
        return session_id();
    }

    /**
     * الحصول على كل بيانات الجلسة
     */
    public static function all(): array
    {
        self::start();
        return $_SESSION;
    }

    /**
     * مسح كل البيانات (مع الإبقاء على الجلسة نشطة)
     */
    public static function flush(): void
    {
        self::start();
        $_SESSION = [];
    }

    /**
     * تنظيف الجلسات المنتهية (garbage collection)
     */
    public static function gc(): int
    {
        if (self::$driver !== 'file' || !is_dir(self::$sessionPath)) {
            return 0;
        }

        $deleted = 0;
        $maxLifetime = (int)ini_get('session.gc_maxlifetime') ?: 7200;
        $now = time();

        $files = glob(self::$sessionPath . '/sess_*');
        if ($files === false) return 0;

        foreach ($files as $file) {
            if (is_file($file) && (filemtime($file) + $maxLifetime) < $now) {
                @unlink($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
