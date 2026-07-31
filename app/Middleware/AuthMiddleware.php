<?php
/**
 * AuthMiddleware - مثال على middleware للمصادقة
 *
 * @package App\Middleware
 */

namespace App\Middleware;

use ZFast\System\Http\Middleware;
use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Core\Container;

class AuthMiddleware implements Middleware
{
    public function handle(Request $request, Container $container): ?Response
    {
        // التحقق من session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            // إعادة توجيه لصفحة الدخول
            return Response::redirect('/login');
        }

        // متابعة التنفيذ
        return null;
    }
}
