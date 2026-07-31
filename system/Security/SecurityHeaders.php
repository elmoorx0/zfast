<?php
/**
 * SecurityHeaders - تطبيق HTTP headers أمنية افتراضياً
 *
 * @package ZFast\System\Security
 */

namespace ZFast\System\Security;

final class SecurityHeaders
{
    /**
     * تطبيق headers الأمان الافتراضية
     *
     * @param array $overrides  overrides مخصصة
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
            'Permissions-Policy'     => 'geolocation=(), microphone=(), camera=()',
        ];

        // Forcing HTTPS على InfinityFree (لتفادي mixed content)
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $defaults['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        // Content-Security-Policy افتراضية محافظة (يمكن تخصيصها)
        $defaults['Content-Security-Policy'] = "default-src 'self'; "
            . "script-src 'self' 'unsafe-inline'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: https:; "
            . "font-src 'self' data:; "
            . "connect-src 'self'; "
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
    }
}
