<?php
/**
 * SecurityHeaders - تطبيق HTTP headers أمنية افتراضياً
 *
 * Headers مطبقة:
 * - X-Content-Type-Options: nosniff
 * - X-Frame-Options: SAMEORIGIN (أو DENY)
 * - X-XSS-Protection: 1; mode=block
 * - Referrer-Policy: strict-origin-when-cross-origin
 * - X-Permitted-Cross-Domain-Policies: none
 * - Permissions-Policy (geolocation, microphone, camera, payment, usb, magnetometer, gyroscope, accelerometer, ambient-light-sensor)
 * - Strict-Transport-Security (HSTS) - على HTTPS فقط
 * - Content-Security-Policy (CSP) - configurable
 * - Cross-Origin-Opener-Policy (COOP)
 * - Cross-Origin-Resource-Policy (CORP)
 * - Cross-Origin-Embedder-Policy (COEP) - اختياري
 *
 * @package ZFast\System\Security
 */

namespace ZFast\System\Security;

final class SecurityHeaders
{
    /**
     * تطبيق headers الأمان الافتراضية
     *
     * @param array $overrides  overrides مخصصة (مثل ['X-Frame-Options' => 'DENY'])
     * @return void
     */
    public static function apply(array $overrides = []): void
    {
        if (headers_sent()) {
            return;
        }

        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options'        => 'SAMEORIGIN',
            'X-XSS-Protection'       => '1; mode=block',
            'Referrer-Policy'        => 'strict-origin-when-cross-origin',
            'X-Permitted-Cross-Domain-Policies' => 'none',
            'Permissions-Policy'     => 'geolocation=(), microphone=(), camera=(), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=(), ambient-light-sensor=()',
            'Cross-Origin-Opener-Policy'   => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        // Forcing HTTPS على InfinityFree (لتفادي mixed content)
        if (self::isHttps()) {
            $defaults['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains; preload';
        }

        // Content-Security-Policy افتراضية محافظة (يمكن تخصيصها)
        $defaults['Content-Security-Policy'] = "default-src 'self'; "
            . "script-src 'self' 'unsafe-inline'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: https:; "
            . "font-src 'self' data:; "
            . "connect-src 'self'; "
            . "media-src 'self'; "
            . "object-src 'none'; "
            . "base-uri 'self'; "
            . "form-action 'self'; "
            . "frame-ancestors 'self';";

        $headers = array_merge($defaults, $overrides);

        foreach ($headers as $key => $value) {
            header("{$key}: {$value}");
        }
    }

    /**
     * تطبيق headers للـ API responses
     */
    public static function applyForApi(): void
    {
        if (headers_sent()) return;

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Referrer-Policy: no-referrer');
    }

    /**
     * تطبيق CSP مع nonce (للـ scripts الآمنة)
     *
     * @param string $nonce  nonce عشوائي للـ scripts
     * @param array  $overrides
     * @return void
     */
    public static function applyWithNonce(string $nonce, array $overrides = []): void
    {
        $csp = "default-src 'self'; "
            . "script-src 'self' 'nonce-{$nonce}'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: https:; "
            . "font-src 'self' data:; "
            . "connect-src 'self'; "
            . "object-src 'none'; "
            . "base-uri 'self'; "
            . "form-action 'self'; "
            . "frame-ancestors 'self';";

        $overrides['Content-Security-Policy'] = $csp;
        self::apply($overrides);
    }

    /**
     * توليد nonce عشوائي للـ CSP
     */
    public static function generateNonce(): string
    {
        return base64_encode(random_bytes(16));
    }

    /**
     * هل الطلب HTTPS؟
     */
    private static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            return str_contains(strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']), 'https');
        }
        return false;
    }

    /**
     * تعطيل caching نهائياً (للصفحات الحساسة)
     */
    public static function noCache(): void
    {
        if (headers_sent()) return;

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: Wed, 11 Jan 1984 05:00:00 GMT');
    }

    /**
     * تعيين caching للـ static assets
     *
     * @param int $seconds  مدة الكاش بالثواني
     */
    public static function cacheFor(int $seconds): void
    {
        if (headers_sent()) return;

        header("Cache-Control: public, max-age={$seconds}");
        header('Expires: ' . gmdate('D, d M Y H:i:s T', time() + $seconds));
    }
}
