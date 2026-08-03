<?php
/**
 * Middleware - الواجهة الأساسية للوسطاء (Middlewares)
 *
 * نمط الاستخدام الحديث:
 *   public function handle(Request $request, callable $next, Container $container): Response
 *   - استدعِ $next($request) لمتابعة الـ pipeline
 *   - أرجع Response لإيقاف الـ pipeline (block)
 *
 * النمط القديم (لا يزال مدعوماً):
 *   public function handle(Request $request, Container $container): ?Response
 *   - أرجع null لمتابعة التنفيذ
 *   - أرجع Response لإيقاف السلسلة
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use ZFast\System\Core\Container;

interface Middleware
{
    /**
     * معالجة الطلب - يمكن إرجاع Response لإيقاف السلسلة
     *
     * @param Request   $request
     * @param callable  $next    الـ callable التالي في الـ pipeline
     * @param Container $container
     * @return Response|null
     */
    public function handle(Request $request, callable $next, Container $container): ?Response;
}
