<?php
/**
 * RateLimiter - تحديد معدل الطلبات (Middleware)
 *
 * مُحسّن:
 * - يستخدم FileCache (لا Redis)
 * - يدعم limits لكل IP / user
 * - يدعم endpoints مختلفة
 * - يضيف headers X-RateLimit-*
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use ZFast\System\Core\Container;

final class RateLimiter implements Middleware
{
    private int $maxRequests;
    private int $decayMinutes;
    private string $keyPrefix;

    /**
     * @param int    $maxRequests  الحد الأقصى للطلبات
     * @param int    $decayMinutes المدة بالدقائق
     * @param string $keyPrefix    prefix المفتاح (للتمييز بين endpoints)
     */
    public function __construct(int $maxRequests = 60, int $decayMinutes = 1, string $keyPrefix = 'api')
    {
        $this->maxRequests  = $maxRequests;
        $this->decayMinutes = $decayMinutes;
        $this->keyPrefix    = $keyPrefix;
    }

    /**
     * تنفيذ الـ middleware
     */
    public function handle(Request $request, callable $next, Container $container): ?Response
    {
        $ip = $request->ip();
        $cacheKey = $this->buildKey($ip);

        $cache = cache();
        $current = (int)$cache->get($cacheKey, 0);

        // تجاوز الحد
        if ($current >= $this->maxRequests) {
            $retryAfter = $this->decayMinutes * 60;

            return new Response(
                json_encode([
                    'success' => false,
                    'message' => 'تجاوز حد الطلبات المسموح',
                    'retry_after' => $retryAfter,
                ], JSON_UNESCAPED_UNICODE),
                429,
                [
                    'Content-Type' => 'application/json; charset=UTF-8',
                    'X-RateLimit-Limit'     => (string)$this->maxRequests,
                    'X-RateLimit-Remaining' => '0',
                    'Retry-After'           => (string)$retryAfter,
                ]
            );
        }

        // زيادة العداد
        $cache->put($cacheKey, $current + 1, $this->decayMinutes * 60);

        // متابعة التنفيذ
        $response = $next($request);

        // إضافة headers للحد الحالي على الاستجابة
        $remaining = max(0, $this->maxRequests - $current - 1);
        if ($response instanceof Response) {
            // ملاحظة: في النمط الحالي الـ headers تُطبّع على الاستجابة عبر header()
            header('X-RateLimit-Limit: ' . $this->maxRequests);
            header('X-RateLimit-Remaining: ' . $remaining);
        }

        return $response;
    }

    /**
     * بناء مفتاح الكاش
     */
    private function buildKey(string $ip): string
    {
        // نضيف دقيقة الحالية للمفتاح (لإعادة التعيين التلقائي)
        $windowStart = (int)(time() / ($this->decayMinutes * 60));
        return "ratelimit.{$this->keyPrefix}.{$ip}.{$windowStart}";
    }

    /**
     * Helper: تحديد limit لـ endpoint معين
     *
     * @param string $ip
     * @param int    $maxRequests
     * @param int    $decayMinutes
     * @param string $endpoint
     * @return bool  (true إذا تجاوز الحد)
     */
    public static function hit(string $ip, int $maxRequests, int $decayMinutes, string $endpoint = 'default'): bool
    {
        $windowStart = (int)(time() / ($decayMinutes * 60));
        $cacheKey = "ratelimit.{$endpoint}.{$ip}.{$windowStart}";

        $cache = cache();
        $current = (int)$cache->get($cacheKey, 0);

        if ($current >= $maxRequests) {
            return true; // تجاوز
        }

        $cache->put($cacheKey, $current + 1, $decayMinutes * 60);
        return false;
    }

    /**
     * Helper: الحصول على العدد الحالي والحد
     *
     * @param string $ip
     * @param int    $decayMinutes
     * @param string $endpoint
     * @return array{current: int, window_start: int}
     */
    public static function status(string $ip, int $decayMinutes, string $endpoint = 'default'): array
    {
        $windowStart = (int)(time() / ($decayMinutes * 60));
        $cacheKey = "ratelimit.{$endpoint}.{$ip}.{$windowStart}";

        $current = (int)cache()->get($cacheKey, 0);

        return [
            'current'      => $current,
            'window_start' => $windowStart,
        ];
    }

    /**
     * Set state magic method - للسماح بـ var_export / __set_state
     * يستخدم عند تجميع المسارات (build.php) حيث الـ middleware instances
     * تُخزَّن كـ var_export في كاش المسارات
     *
     * @param array $data
     */
    public static function __set_state(array $data): self
    {
        return new self(
            $data['maxRequests']  ?? 60,
            $data['decayMinutes'] ?? 1,
            $data['keyPrefix']    ?? 'api'
        );
    }
}
