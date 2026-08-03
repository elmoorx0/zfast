<?php
/**
 * AuthMiddleware - middleware للمصادقة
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
    public function handle(Request $request, callable $next, Container $container): ?Response
    {
        // التحقق من session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            // AJAX → JSON response
            if ($request->isAjax()) {
                return Response::json([
                    'success' => false,
                    'message' => 'Authentication required',
                    'code'    => 'AUTH_REQUIRED',
                ], 401);
            }

            // HTML → redirect لصفحة الدخول
            return Response::redirect('/login');
        }

        // متابعة التنفيذ
        return $next($request);
    }
}
