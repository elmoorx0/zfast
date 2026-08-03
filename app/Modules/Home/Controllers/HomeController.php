<?php
/**
 * HomeController - API Main Controller
 *
 * @package App\Modules\Home\Controllers
 */

namespace App\Modules\Home\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;

class HomeController
{
    /**
     * فحص الصحة (Health Check) - مفيد لـ monitoring
     */
    public function health(Request $request, array $params): Response
    {
        $health = [
            'status'      => 'ok',
            'framework'   => 'ZFast',
            'version'     => '1.1.0',
            'timestamp'   => date('c'),
            'php'         => PHP_VERSION,
            'server_time' => time(),
            'memory'      => [
                'current_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'peak_mb'    => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            ],
            'response_time_ms' => round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2),
            'cache_compiled'   => is_file(dirname(__DIR__, 3) . '/storage/cache/routes.php'),
            'extensions' => [
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'opcache'   => extension_loaded('opcache'),
                'mbstring'  => extension_loaded('mbstring'),
                'json'      => extension_loaded('json'),
                'curl'      => extension_loaded('curl'),
            ],
            'endpoints' => [
                'root'         => '/',
                'health'       => '/health',
                'api_root'     => '/api',
                'api_health'   => '/api/health',
                'api_v1'       => '/api/v1',
                'auth'         => [
                    'register' => 'POST /api/v1/auth/register',
                    'login'    => 'POST /api/v1/auth/login',
                    'logout'   => 'POST /api/v1/auth/logout',
                    'me'       => 'GET /api/v1/auth/me',
                ],
                'posts' => [
                    'list'   => 'GET /api/v1/posts',
                    'show'   => 'GET /api/v1/posts/{id}',
                    'create' => 'POST /api/v1/posts',
                    'update' => 'PUT /api/v1/posts/{id}',
                    'delete' => 'DELETE /api/v1/posts/{id}',
                ],
            ],
        ];

        return Response::json($health);
    }

    /**
     * API info — root endpoint
     */
    public function apiInfo(Request $request, array $params): Response
    {
        return Response::json([
            'framework'  => 'ZFast',
            'version'    => '1.1.0',
            'description'=> 'Lightweight PHP Framework — API Server',
            'php'        => PHP_VERSION,
            'timestamp'  => time(),
            'datetime'   => date('c'),
            'request_id' => substr(md5(uniqid('', true)), 0, 12),
            'response_ms'=> round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2),
            'memory_mb'  => round(memory_get_usage(true) / 1024 / 1024, 2),
            'links' => [
                'self'   => '/',
                'health' => '/health',
                'api'    => [
                    'root'   => '/api',
                    'v1'     => '/api/v1',
                    'health' => '/api/v1/health',
                ],
                'auth' => [
                    'register' => 'POST /api/v1/auth/register',
                    'login'    => 'POST /api/v1/auth/login',
                ],
                'posts' => [
                    'list' => 'GET /api/v1/posts',
                ],
            ],
        ]);
    }
}
