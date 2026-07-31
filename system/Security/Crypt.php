<?php
/**
 * Crypt - تشفير وفك تشفير AES-256-GCM
 *
 * يستخدم openssl_encrypt مع AES-256-GCM (الأكثر أماناً).
 * مفيد لتشفير البيانات الحساسة قبل تخزينها في DB أو cookies.
 *
 * @package ZFast\System\Security
 */

namespace ZFast\System\Security;

use Exception;

final class Crypt
{
    private string $key;
    private static ?Crypt $instance = null;

    public function __construct(?string $key = null)
    {
        $this->key = $key ?: (getenv('APP_KEY') ?: 'zfast-default-encryption-key-32b!');
    }

    /**
     * الحصول على نسخة وحيدة
     */
    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * تشفير نص
     *
     * @param string $data
     * @return string  (base64 encoded: iv + tag + ciphertext)
     * @throws Exception
     */
    public function encrypt(string $data): string
    {
        $ivLength = openssl_cipher_iv_length('aes-256-gcm') ?: 12;
        $iv = random_bytes($ivLength);
        $tag = '';

        $encrypted = openssl_encrypt(
            $data,
            'aes-256-gcm',
            $this->deriveKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($encrypted === false) {
            throw new Exception('Encryption failed: ' . openssl_error_string());
        }

        // الدمج: iv (12) + tag (16) + ciphertext
        $combined = $iv . $tag . $encrypted;
        return base64_encode($combined);
    }

    /**
     * فك تشفير نص
     *
     * @param string $encrypted
     * @return string|null  (null إذا فشل)
     */
    public function decrypt(string $encrypted): ?string
    {
        $combined = base64_decode($encrypted, true);
        if ($combined === false) return null;

        $ivLength = openssl_cipher_iv_length('aes-256-gcm') ?: 12;
        $tagLength = 16;

        if (strlen($combined) < $ivLength + $tagLength) {
            return null;
        }

        $iv = substr($combined, 0, $ivLength);
        $tag = substr($combined, $ivLength, $tagLength);
        $ciphertext = substr($combined, $ivLength + $tagLength);

        $decrypted = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->deriveKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        return $decrypted !== false ? $decrypted : null;
    }

    /**
     * اشتقاق مفتاح 32 بايت من APP_KEY
     */
    private function deriveKey(): string
    {
        return hash('sha256', $this->key, true);
    }

    /**
     * تشفير بسيط (static helper)
     */
    public static function encryptString(string $data, ?string $key = null): string
    {
        return (new self($key))->encrypt($data);
    }

    /**
     * فك تشفير بسيط (static helper)
     */
    public static function decryptString(string $encrypted, ?string $key = null): ?string
    {
        return (new self($key))->decrypt($encrypted);
    }

    /**
     * تشفير array (JSON ثم AES)
     */
    public function encryptArray(array $data): string
    {
        return $this->encrypt(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /**
     * فك تشفير وإرجاع array
     */
    public function decryptArray(string $encrypted): ?array
    {
        $decrypted = $this->decrypt($encrypted);
        if ($decrypted === null) return null;
        $data = json_decode($decrypted, true);
        return is_array($data) ? $data : null;
    }
}
