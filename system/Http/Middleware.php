<?php
/**
 * Middleware - الواجهة الأساسية للوسطاء (Middlewares)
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
     * @param Container $container
     * @return Response|null
     */
    public function handle(Request $request, Container $container): ?Response;
}
