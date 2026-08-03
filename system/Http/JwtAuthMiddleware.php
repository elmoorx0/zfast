<?php
/**
 * JwtAuthMiddleware - middleware للمصادقة عبر JWT tokens
 *
 * الاستخدام في routes:
 *   $router->group(['prefix' => 'api', 'middleware' => ['jwt.auth']], function (Router $router) {
 *       $router->get('/me', [ApiController::class, 'me']);
 *   });
 *
 * أو بعد التسجيل في MiddlewareAliasRegistry:
 *   MiddlewareAliasRegistry::register('jwt.auth', JwtAuthMiddleware::class);
 *   $router->get('/api/me', [ApiController::class, 'me'])->middleware('jwt.auth');
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use ZFast\System\Core\Container;
use ZFast\System\Auth\Jwt;

final class JwtAuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next, Container $container): ?Response
    {
        // استخراج token من Authorization header أو query
        $token = $request->bearerToken() ?? $request->query('token');

        if (!$token) {
            return Response::json([
                'success' => false,
                'message' => 'Authentication required',
                'code'    => 'TOKEN_MISSING',
            ], 401);
        }

        // التحقق من صحة token
        $payload = Jwt::decode($token);

        if ($payload === null) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid or expired token',
                'code'    => 'TOKEN_INVALID',
            ], 401);
        }

        // تخزين payload في الـ request للوصول إليه لاحقاً
        // (يمكن للـ controllers الوصول إليه عبر $request->attributes أو session)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['jwt_payload'] = $payload;
        $_SESSION['jwt_user_id'] = $payload['user_id'] ?? null;

        // متابعة الـ pipeline
        return $next($request);
    }
}
