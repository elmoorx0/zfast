<?php
/**
 * app/bootstrap.php - ملف الإقلاع (Bootstrap)
 *
 * يحتوي على:
 * - تحميل الفئات الأساسية المطلوبة للـ Application
 * - تعريف دوال مساعدة عامة (helpers)
 * - تسجيل الفئات المطلوبة يدوياً (لتسريع الإقلاع)
 *
 * ملاحظة: لا نقوم بـ autoload هنا - يتم عبر ClassLoader تلقائياً.
 *
 * @package ZFast
 */

// ============================================================
//  تحميل الفئات الأساسية (يدوياً لتسريع الإقلاع)
// ============================================================
require_once __DIR__ . '/../system/Core/Container.php';
require_once __DIR__ . '/../system/Core/ClassLoader.php';
require_once __DIR__ . '/../system/Core/Application.php';

// تحميل ملف .env (إن لم يُحمّل مسبقاً من index.php)
if (!function_exists('env') || !getenv('APP_ENV')) {
    require_once __DIR__ . '/../system/Support/DotEnv.php';
    \ZFast\System\Support\DotEnv::load(__DIR__ . '/../.env');
}

// باقي الفئات يتم تحميلها تلقائياً عبر ClassLoader (PSR-4 أو ClassMap)

// ============================================================
//  تسجيل Error Handler مبكر (للأخطاء الفتاكة)
// ============================================================
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return; // خطأ مُكتمَت
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (\Throwable $e) {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $isDev = (getenv('APP_ENV') === 'development');

    if ($isDev) {
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Fatal Error</title></head><body>'
           . '<h1>Fatal Error: ' . htmlspecialchars(get_class($e)) . '</h1>'
           . '<p>' . htmlspecialchars($e->getMessage()) . '</p>'
           . '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>'
           . '</body></html>';
    } else {
        // تسجيل في ملف
        $logFile = dirname(__DIR__) . '/storage/logs/fatal.log';
        @file_put_contents(
            $logFile,
            sprintf("[%s] %s: %s in %s:%d\n", date('Y-m-d H:i:s'), get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()),
            FILE_APPEND | LOCK_EX
        );

        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>خطأ</title></head><body>'
           . '<h1>حدث خطأ غير متوقع</h1>'
           . '<p>نعتذر عن هذا الخطأ. يرجى المحاولة لاحقاً.</p>'
           . '</body></html>';
    }
});

// ============================================================
//  دوال مساعدة عامة (Helpers)
// ============================================================

if (!function_exists('app')) {
    /**
     * الحصول على التطبيق أو خدمة منه
     */
    function app(?string $service = null): mixed
    {
        $app = \ZFast\System\Core\Application::getInstance();
        if ($service === null) return $app;
        return $app->make($service);
    }
}

if (!function_exists('config')) {
    /**
     * الحصول على قيمة إعداد
     */
    function config(?string $key = null, mixed $default = null): mixed
    {
        $config = app(\ZFast\System\Support\Config::class);
        if ($key === null) return $config;
        return $config->get($key, $default);
    }
}

if (!function_exists('request')) {
    /**
     * الحصول على الطلب الحالي
     */
    function request(): \ZFast\System\Http\Request
    {
        return app(\ZFast\System\Http\Request::class);
    }
}

if (!function_exists('response')) {
    /**
     * إنشاء استجابة
     */
    function response(string $content = '', int $status = 200, array $headers = []): \ZFast\System\Http\Response
    {
        return new \ZFast\System\Http\Response($content, $status, $headers);
    }
}

if (!function_exists('view')) {
    /**
     * عرض قالب
     */
    function view(string $template, array $data = [], int $status = 200): \ZFast\System\Http\Response
    {
        $basePath = dirname(__DIR__);
        $viewPath = $basePath . '/app/Modules';
        $tpl = new \ZFast\System\View\Template($viewPath);
        $content = $tpl->render($template, $data);

        return new \ZFast\System\Http\Response($content, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}

if (!function_exists('json')) {
    /**
     * استجابة JSON
     */
    function json(mixed $data, int $status = 200, array $headers = []): \ZFast\System\Http\Response
    {
        return \ZFast\System\Http\Response::json($data, $status, $headers);
    }
}

if (!function_exists('redirect')) {
    /**
     * إعادة توجيه
     */
    function redirect(string $url, int $status = 302): \ZFast\System\Http\Response
    {
        return \ZFast\System\Http\Response::redirect($url, $status);
    }
}

if (!function_exists('db')) {
    /**
     * بدء Query Builder
     */
    function db(string $table): \ZFast\System\Database\QueryBuilder
    {
        return \ZFast\System\Database\QueryBuilder::table($table);
    }
}

if (!function_exists('cache')) {
    /**
     * الحصول على FileCache
     */
    function cache(): \ZFast\System\Cache\FileCache
    {
        static $cache = null;
        if ($cache === null) {
            $cache = new \ZFast\System\Cache\FileCache(dirname(__DIR__) . '/storage/cache');
        }
        return $cache;
    }
}

if (!function_exists('env')) {
    /**
     * قراءة متغير بيئة
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);
        if ($value === false) return $default;

        // تحويل القيم النصية الشائعة
        return match (strtolower($value)) {
            'true'  => true,
            'false' => false,
            'null', '' => null,
            default => $value,
        };
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return dirname(__DIR__) . ($path ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string
    {
        return dirname(__DIR__) . '/storage' . ($path ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('logger')) {
    /**
     * الحصول على Logger
     */
    function logger(): \ZFast\System\Support\Logger
    {
        static $logger = null;
        if ($logger === null) {
            $isProd = (getenv('APP_ENV') === 'production');
            $logger = new \ZFast\System\Support\Logger(
                dirname(__DIR__) . '/storage/logs',
                enabled: true,
                maxFileSize: 5_242_880
            );
        }
        return $logger;
    }
}

if (!function_exists('validator')) {
    /**
     * إنشاء validator
     */
    function validator(array $data, array $rules, array $messages = []): \ZFast\System\Validation\Validator
    {
        return \ZFast\System\Validation\Validator::make($data, $rules, $messages);
    }
}

if (!function_exists('paginator')) {
    /**
     * إنشاء paginator
     */
    function paginator(int $total, int $perPage, int $currentPage, string $urlPattern = '?page={page}'): \ZFast\System\Support\Paginator
    {
        return new \ZFast\System\Support\Paginator($total, $perPage, $currentPage, $urlPattern);
    }
}

if (!function_exists('route')) {
    /**
     * توليد URL لمسار مُسمى
     */
    function route(string $name, array $params = []): ?string
    {
        $router = app(\ZFast\System\Routing\Router::class);
        return $router->route($name, $params);
    }
}

if (!function_exists('auth')) {
    /**
     * الحصول على Auth instance
     */
    function auth(): \ZFast\System\Auth\Auth
    {
        return \ZFast\System\Auth\Auth::getInstance();
    }
}

if (!function_exists('session')) {
    /**
     * إدارة الجلسات
     */
    function session(?string $key = null, mixed $value = null): mixed
    {
        if ($key === null) {
            return \ZFast\System\Http\Session::all();
        }
        if ($value === null) {
            return \ZFast\System\Http\Session::get($key);
        }
        \ZFast\System\Http\Session::set($key, $value);
        return null;
    }
}

if (!function_exists('flash')) {
    /**
     * Flash messages helper
     */
    function flash(?string $type = null, ?string $message = null): mixed
    {
        if ($type === null) {
            return \ZFast\System\Support\Flash::all();
        }
        if ($message === null) {
            return \ZFast\System\Support\Flash::get($type);
        }
        \ZFast\System\Support\Flash::add($type, $message);
        return null;
    }
}

if (!function_exists('collection')) {
    /**
     * إنشاء Collection
     */
    function collection(array $items = []): \ZFast\System\Support\Collection
    {
        return new \ZFast\System\Support\Collection($items);
    }
}

if (!function_exists('event')) {
    /**
     * إطلاق حدث أو الحصول على Dispatcher
     */
    function event(?string $eventName = null, mixed $payload = null): mixed
    {
        $dispatcher = \ZFast\System\Support\EventDispatcher::getInstance();
        if ($eventName === null) return $dispatcher;
        return $dispatcher->dispatch($eventName, $payload);
    }
}

if (!function_exists('listen')) {
    /**
     * تسجيل listener لحدث
     */
    function listen(string $eventName, callable $listener): void
    {
        \ZFast\System\Support\EventDispatcher::getInstance()->listen($eventName, $listener);
    }
}

// ============================================================
//  تهيئة اتصال قاعدة البيانات (Lazy - لا يتصل إلا عند الاستخدام)
// ============================================================
// دالة init_database مسؤولة عن تهيئة إعدادات DB عند أول استعلام.
// ملاحظة: في النسخة الحالية، الـ Application يسجّل DB Connection كسول في الـ container،
// لذا فإن هذه الدالة تُستدعى تلقائياً عند أول طلب للـ Connection من الـ container.
// نبقيها هنا للتوافق مع الكود القديم الذي قد يستدعيها مباشرة.
if (!function_exists('init_database')) {
    function init_database(): void {
        static $initialized = false;
        if ($initialized) return;
        $initialized = true;

        // تحميل Connection إن لم تكن محمّلة
        if (!class_exists(\ZFast\System\Database\Connection::class, true)) {
            return;
        }

        $dbConfig = [
            'host'      => getenv('DB_HOST') ?: 'localhost',
            'port'      => (int)(getenv('DB_PORT') ?: 3306),
            'database'  => getenv('DB_NAME') ?: '',
            'username'  => getenv('DB_USER') ?: '',
            'password'  => getenv('DB_PASS') ?: '',
            'charset'   => 'utf8mb4',
        ];
        \ZFast\System\Database\Connection::configure($dbConfig);
    }
}

// ============================================================
//  تسجيل Middleware Aliases
//  يسمح باستخدام أسماء قصيرة في routes: ->middleware('auth')
// ============================================================
if (class_exists(\ZFast\System\Http\MiddlewareAliasRegistry::class)) {
    \ZFast\System\Http\MiddlewareAliasRegistry::registerMany([
        'auth'        => \App\Middleware\AuthMiddleware::class,
        'jwt.auth'    => \ZFast\System\Http\JwtAuthMiddleware::class,
        'csrf'        => \ZFast\System\Http\VerifyCsrfToken::class,
        'cors'        => \ZFast\System\Http\CorsMiddleware::class,
        'maintenance' => \ZFast\System\Http\MaintenanceMode::class,
        'throttle'    => \ZFast\System\Http\RateLimiter::class,
    ]);
}

// ============================================================
//  تهيئة قاعدة البيانات مبكراً (Lazy لكن عند الحاجة)
//  نستخدم spl_autoload_register لتفعيلها عند تحميل أي فئة Database
// ============================================================
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'ZFast\\System\\Database\\')) {
        if (function_exists('init_database')) {
            init_database();
        }
    }
});
