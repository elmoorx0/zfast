<?php
/**
 * Hash - أداة مساعدة لتشفير كلمات المرور والرموز
 *
 * يستخدم password_hash الافتراضي (bcrypt) - الأكثر أماناً.
 * يدعم أيضاً توليد رموز عشوائية آمنة.
 *
 * @package ZFast\System\Security
 */

namespace ZFast\System\Security;

final class Hash
{
    /**
     * تشفير كلمة مرور
     *
     * @param string $password
     * @return string  الـ hash المشفّر
     */
    public static function make(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    /**
     * التحقق من كلمة المرور
     *
     * @param string $password  كلمة المرور المدخلة
     * @param string $hash      الـ hash المخزن
     * @return bool
     */
    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * هل يحتاج الـ hash لإعادة تشفير؟
     *
     * @param string $hash
     * @return bool
     */
    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    /**
     * توليد رمز عشوائي آمن (hex)
     *
     * @param int $length  عدد البايتات (الناتج ضعف هذا الرقم)
     * @return string
     */
    public static function randomToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * توليد UUID v4
     *
     * @return string
     */
    public static function uuid(): string
    {
        $data = random_bytes(16);

        // تعيين إصدار 4 (bits 12-15 من time_hi_and_version)
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        // تعيين variant (bits 6-7 من clock_seq_hi_and_reserved)
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * تشفير نص بـ SHA-256
     *
     * @param string $value
     * @return string
     */
    public static function sha256(string $value): string
    {
        return hash('sha256', $value);
    }

    /**
     * تشفير نص بـ SHA-512
     */
    public static function sha512(string $value): string
    {
        return hash('sha512', $value);
    }

    /**
     * HMAC hash لمصادقة الرسائل
     *
     * @param string $value
     * @param string $key
     * @return string
     */
    public static function hmac(string $value, string $key): string
    {
        return hash_hmac('sha256', $value, $key);
    }

    /**
     * مقارنة آمنة ضد timing attacks
     *
     * @param string $known
     * @param string $user
     * @return bool
     */
    public static function equals(string $known, string $user): bool
    {
        return hash_equals($known, $user);
    }
}
