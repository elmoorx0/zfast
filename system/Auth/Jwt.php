<?php
/**
 * Jwt - JSON Web Tokens بسيط وآمن (بدون تبعيات خارجية)
 *
 * ميزات:
 * - توليد JWT tokens (HS256)
 * - التحقق من الـ tokens
 * - دعم expiration time
 * - دعم custom claims
 * - خفيف جداً، يعتمد على hash_hmac
 *
 * الاستخدام:
 *   // توليد token
 *   $token = Jwt::encode([
 *       'user_id' => 42,
 *       'email'   => 'user@example.com',
 *   ], 3600); // ينتهي بعد ساعة
 *
 *   // التحقق من token
 *   $payload = Jwt::decode($token);
 *   if ($payload === null) {
 *       // token غير صالح أو منتهي
 *   }
 *
 * @package ZFast\System\Auth
 */

namespace ZFast\System\Auth;

use Exception;

final class Jwt
{
    /**
     * خوارزمية التوقيع
     */
    private const ALGORITHM = 'HS256';

    /**
     * نوع الـ token
     */
    private const TYPE = 'JWT';

    /**
     * الحصول على secret key (من .env)
     */
    private static function getSecret(): string
    {
        $key = getenv('APP_KEY');
        if (!$key || $key === 'change-this-to-a-random-secret-key') {
            // fallback - ليس آمناً للإنتاج
            $key = 'zfast-jwt-secret-' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        return $key;
    }

    /**
     * Base64Url Encode (آمن لـ URLs)
     */
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64Url Decode
     */
    private static function base64UrlDecode(string $data): string|false
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? false : $decoded;
    }

    /**
     * توليد JWT token
     *
     * @param array $claims    البيانات المخصصة (user_id, email, role, etc.)
     * @param int   $ttl       مدة الصلاحية بالثواني (default: 3600 = ساعة)
     * @param array $headers   headers إضافية
     * @return string  الـ token الكامل (header.payload.signature)
     */
    public static function encode(array $claims, int $ttl = 3600, array $headers = []): string
    {
        $now = time();

        // Header
        $header = array_merge([
            'alg' => self::ALGORITHM,
            'typ' => self::TYPE,
        ], $headers);

        // Payload (standard claims + custom claims)
        $payload = array_merge([
            'iss' => getenv('APP_NAME') ?: 'ZFast App',    // Issuer
            'iat' => $now,                                   // Issued At
            'exp' => $now + $ttl,                            // Expiration Time
            'nbf' => $now,                                   // Not Before
            'jti' => bin2hex(random_bytes(8)),               // JWT ID (unique)
        ], $claims);

        // Encode header و payload
        $headerEncoded  = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_UNICODE));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE));

        // Signature
        $signatureInput = $headerEncoded . '.' . $payloadEncoded;
        $signature = hash_hmac('sha256', $signatureInput, self::getSecret(), true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return $signatureInput . '.' . $signatureEncoded;
    }

    /**
     * فك تشفير والتحقق من JWT token
     *
     * @param string $token  الـ token الكامل
     * @return array|null  الـ payload إذا كان صالحاً، null إذا كان غير صالح أو منتهي
     */
    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        // فك تشفير header
        $headerJson = self::base64UrlDecode($headerEncoded);
        if ($headerJson === false) return null;

        $header = json_decode($headerJson, true);
        if (!is_array($header) || ($header['alg'] ?? '') !== self::ALGORITHM) {
            return null;
        }

        // التحقق من التوقيع
        $signatureInput = $headerEncoded . '.' . $payloadEncoded;
        $expectedSignature = hash_hmac('sha256', $signatureInput, self::getSecret(), true);
        $expectedSignatureEncoded = self::base64UrlEncode($expectedSignature);

        if (!hash_equals($expectedSignatureEncoded, $signatureEncoded)) {
            return null;
        }

        // فك تشفير payload
        $payloadJson = self::base64UrlDecode($payloadEncoded);
        if ($payloadJson === false) return null;

        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) return null;

        // التحقق من expiration
        $now = time();
        if (isset($payload['exp']) && $payload['exp'] < $now) {
            return null; // منتهي الصلاحية
        }

        // التحقق من not before
        if (isset($payload['nbf']) && $payload['nbf'] > $now) {
            return null; // غير صالح بعد
        }

        return $payload;
    }

    /**
     * التحقق من صحة token بدون فك تشفيره
     */
    public static function verify(string $token): bool
    {
        return self::decode($token) !== null;
    }

    /**
     * تجديد token (إنشاء جديد بنفس الـ claims)
     *
     * @param string $token  الـ token القديم
     * @param int    $ttl    مدة الصلاحية الجديدة
     * @return string|null  الـ token الجديد، أو null إذا كان القديم غير صالح
     */
    public static function refresh(string $token, int $ttl = 3600): ?string
    {
        $payload = self::decode($token);
        if ($payload === null) return null;

        // إزالة الـ standard claims
        unset($payload['iss'], $payload['iat'], $payload['exp'], $payload['nbf'], $payload['jti']);

        return self::encode($payload, $ttl);
    }

    /**
     * استخراج token من Authorization header
     *
     * @return string|null
     */
    public static function fromAuthorizationHeader(): ?string
    {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.+)/i', $auth, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    /**
     * استخراج token من query parameter (?token=...)
     *
     * @return string|null
     */
    public static function fromQuery(): ?string
    {
        return $_GET['token'] ?? null;
    }

    /**
     * استخراج token من أي مصدر (header → query → cookie)
     *
     * @return string|null
     */
    public static function extract(): ?string
    {
        return self::fromAuthorizationHeader()
            ?? self::fromQuery()
            ?? ($_COOKIE['jwt_token'] ?? null);
    }

    /**
     * الحصول على claim محدد من token
     *
     * @param string $token
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function claim(string $token, string $key, mixed $default = null): mixed
    {
        $payload = self::decode($token);
        return $payload[$key] ?? $default;
    }

    /**
     * هل الـ token منتهي الصلاحية؟
     */
    public static function isExpired(string $token): bool
    {
        $payload = self::decode($token);
        if ($payload === null) return true;

        return isset($payload['exp']) && $payload['exp'] < time();
    }

    /**
     * الحصول على الوقت المتبقي قبل انتهاء الصلاحية (بالثواني)
     *
     * @return int  الثواني المتبقية، أو 0 إذا كان منتهي
     */
    public static function timeToExpire(string $token): int
    {
        $payload = self::decode($token);
        if ($payload === null || !isset($payload['exp'])) return 0;

        $remaining = $payload['exp'] - time();
        return max(0, $remaining);
    }
}
