<?php
/**
 * VerifyCsrfToken - CSRF middleware تلقائي
 *
 * يتحقق تلقائياً من CSRF token لكل طلب POST/PUT/DELETE/PATCH.
 * يدعم استثناءات لمسارات معينة (مثل webhooks).
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use ZFast\System\Core\Container;
use ZFast\System\Security\Csrf;

final class VerifyCsrfToken implements Middleware
{
    /**
     * المسارات المستثناة من CSRF
     * @var array<int, string>
     */
    private array $except = [];

    /**
     * طرق الطلب التي تتطلب CSRF (الـ write methods)
     */
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(array $except = [])
    {
        $this->except = $except;
    }

    /**
     * تنفيذ الـ middleware
     */
    public function handle(Request $request, callable $next, Container $container): ?Response
    {
        // تجاوز لطرق القراءة
        if (!in_array($request->method(), self::WRITE_METHODS, true)) {
            return $next($request);
        }

        // تجاوز للمسارات المستثناة
        foreach ($this->except as $pattern) {
            if ($this->matchesPattern($request->path(), $pattern)) {
                return $next($request);
            }
        }

        // الحصول على الـ token من الطلب
        $token = $request->post('_token')
              ?: $request->header('X-CSRF-Token')
              ?: $request->header('X-XSRF-Token');

        // دعم JSON body
        if (!$token) {
            $json = $request->json();
            $token = $json['_token'] ?? null;
        }

        // التحقق
        if (!Csrf::verify($token)) {
            // JSON response للـ AJAX
            if ($request->isAjax() || str_contains($request->header('Accept', ''), 'application/json')) {
                return Response::json([
                    'success' => false,
                    'message' => 'CSRF token mismatch',
                    'code'    => 'CSRF_TOKEN_MISMATCH',
                ], 419);
            }

            // HTML response للنماذج العادية
            return new Response(
                '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">'
              . '<title>انتهت الجلسة</title></head><body>'
              . '<h1>انتهت صلاحية الجلسة</h1>'
              . '<p>يرجى تحديث الصفحة وإعادة المحاولة.</p>'
              . '<p><a href="javascript:history.back()">العودة</a></p>'
              . '</body></html>',
                419,
                ['Content-Type' => 'text/html; charset=UTF-8']
            );
        }

        return $next($request);
    }

    /**
     * مطابقة المسار مع pattern
     */
    private function matchesPattern(string $path, string $pattern): bool
    {
        // تحويل * إلى regex
        if (str_contains($pattern, '*')) {
            $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
            return (bool)preg_match($regex, $path);
        }

        return $path === $pattern;
    }

    /**
     * إضافة مسار للاستثناء
     */
    public function except(string $pattern): self
    {
        $this->except[] = $pattern;
        return $this;
    }
}
