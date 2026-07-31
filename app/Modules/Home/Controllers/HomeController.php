<?php
/**
 * HomeController - المتحكم الرئيسي للتطبيق التجريبي
 *
 * @package App\Modules\Home\Controllers
 */

namespace App\Modules\Home\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\View\Template;

class HomeController
{
    /**
     * الصفحة الرئيسية
     */
    public function index(Request $request, array $params): Response
    {
        $data = [
            'title'   => 'ZFast Framework - الصفحة الرئيسية',
            'message' => 'مرحباً بك في إطار العمل الأسرع والأخف للأستضافات المشتركة!',
            'features' => [
                ['title' => 'Compile First', 'desc' => 'تجميع المسارات والإعدادات أثناء البناء، لا أثناء الطلب.'],
                ['title' => 'Lazy Loading', 'desc' => 'لا تتم تهيئة أي خدمة إلا عند الحاجة الفعلية.'],
                ['title' => 'PSR-4 + ClassMap', 'desc' => 'تحميل الفئات بسرعة O(1) في الإنتاج.'],
                ['title' => 'Query Builder', 'desc' => 'بناء استعلامات SQL آمنة مع Prepared Statements.'],
                ['title' => 'Native Templates', 'desc' => 'استخدام PHP الأصلي كلغة قوالب - الأسرع.'],
                ['title' => 'File Cache', 'desc' => 'كاش ملفات خفيف بدون Redis أو Memcached.'],
            ],
            'stats' => [
                'memory'  => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                'peak'    => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
                'time'    => round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2) . ' ms',
                'php_ver' => PHP_VERSION,
            ],
        ];

        return view('Home/Views/home', $data);
    }

    /**
     * صفحة من نحن
     */
    public function about(Request $request, array $params): Response
    {
        $data = [
            'title' => 'من نحن - ZFast Framework',
        ];

        return view('Home/Views/about', $data);
    }

    /**
     * فحص الصحة (Health Check) - مفيد لـ monitoring
     */
    public function health(Request $request, array $params): Response
    {
        $health = [
            'status'     => 'ok',
            'timestamp'  => date('c'),
            'php'        => PHP_VERSION,
            'memory'     => [
                'current_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'peak_mb'    => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            ],
            'cache_compiled' => is_file(dirname(__DIR__, 3) . '/storage/cache/routes.php'),
            'extensions' => [
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'opcache'   => extension_loaded('opcache'),
                'mbstring'  => extension_loaded('mbstring'),
            ],
        ];

        return Response::json($health);
    }

    /**
     * API info
     */
    public function apiInfo(Request $request, array $params): Response
    {
        return Response::json([
            'framework'  => 'ZFast',
            'version'    => '1.0.0',
            'php'        => PHP_VERSION,
            'timestamp'  => time(),
            'request_id' => substr(md5(uniqid('', true)), 0, 12),
        ]);
    }

    /**
     * مثال على مسار مع parameter
     */
    public function user(Request $request, array $params): Response
    {
        $userId = (int)($params['id'] ?? 0);

        return Response::json([
            'user_id'  => $userId,
            'endpoint' => '/user/{id}',
            'method'   => $request->method(),
        ]);
    }

    /**
     * صفحة 404
     */
    public function notFound(Request $request, array $params): Response
    {
        return new Response(
            '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">'
          . '<title>404 - الصفحة غير موجودة</title></head><body>'
          . '<h1>404</h1><p>عذراً، الصفحة المطلوبة غير موجودة.</p>'
          . '<p><a href="/">العودة للرئيسية</a></p></body></html>',
            404,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }
}
