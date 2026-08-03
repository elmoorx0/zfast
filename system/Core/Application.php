<?php
/**
 * Application - النواة الرئيسية للإطار
 *
 * الفلسفة: نواة صغيرة جداً، تحمّل فقط ما يلزم لكل طلب HTTP.
 * - لا تتم تهيئة أي خدمة إلا عند أول استدعاء فعلي (Lazy Loading).
 * - تدعم وضعين: Development (raw files) و Production (compiled cache).
 * - الوقت المستغرق في bootstrap يجب أن يكون < 5ms.
 *
 * @package ZFast\System\Core
 */

namespace ZFast\System\Core;

use Exception;
use Throwable;
use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Routing\Router;
use ZFast\System\Support\Config;

final class Application
{
    /**
     * النسخة الوحيدة من التطبيق (Singleton)
     */
    private static ?Application $instance = null;

    /**
     * المسار الأساسي للمشروع
     */
    public string $basePath;

    /**
     * حاوية الخدمات (DI Container)
     */
    private Container $container;

    /**
     * محمّل الفئات
     */
    private ClassLoader $loader;

    /**
     * هل نحن في وضع الإنتاج؟
     */
    public bool $isProduction;

    /**
     * طلب HTTP الحالي
     */
    private ?Request $request = null;

    /**
     * هل التطبيق قد بُدّئ؟
     */
    private bool $booted = false;

    /**
     * Boot callbacks - تُستدعى عند boot
     * @var array<int, callable>
     */
    private array $bootCallbacks = [];

    /**
     * الحصول على نسخة التطبيق الوحيدة
     *
     * @throws Exception إذا لم تُبدأ النسخة بعد
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            throw new Exception(
                "Application instance not initialized. " .
                "Create a new Application first: new \\ZFast\\System\\Core\\Application(\$basePath)"
            );
        }
        return self::$instance;
    }

    /**
     * محاولة الحصول على النسخة دون طرح استثناء
     */
    public static function getInstanceOrNull(): ?self
    {
        return self::$instance;
    }

    /**
     * إنشاء التطبيق
     *
     * @param string $basePath
     */
    public function __construct(string $basePath)
    {
        $this->basePath    = rtrim($basePath, '/\\');
        $this->container   = new Container();
        $this->loader      = new ClassLoader($this->basePath);
        $this->isProduction = $this->loader->isCompiled();

        // تسجيل الـ autoloader
        $this->loader->register();

        // نسجّل PSR-4 prefixes دائماً كـ fallback
        $this->loader->addNamespace('ZFast\\System\\', $this->basePath . '/system');
        $this->loader->addNamespace('App\\',          $this->basePath . '/app');

        // تسجيل النفس كـ Singleton
        self::$instance = $this;

        // تسجيل الخدمات الأساسية كسولات (Lazy)
        $this->registerBaseServices();

        // تنفيذ boot callbacks
        $this->boot();
    }

    /**
     * تسجيل الخدمات الأساسية - كلها Lazy
     */
    private function registerBaseServices(): void
    {
        // تسجيل التطبيق نفسه
        $this->container->instance(Application::class, $this);
        $this->container->instance(Container::class, $this->container);

        // Config - يُحمّل من الكاش في الإنتاج، أو من الملفات في التطوير
        $this->container->singleton(Config::class, function ($c) {
            $cacheFile = $this->basePath . '/storage/cache/config.php';
            if ($this->isProduction && is_file($cacheFile)) {
                $data = require $cacheFile;
                return new Config($data);
            }
            return Config::loadFromDirectory($this->basePath . '/config');
        });

        // Request - يُنشأ مرة واحدة فقط لكل طلب
        $this->container->singleton(Request::class, function ($c) {
            return Request::capture();
        });

        // Router - يُنشأ عند الحاجة فقط
        $this->container->singleton(Router::class, function ($c) {
            $router = new Router($this->basePath, $this->isProduction);

            // في وضع التطوير: نحمّل ملفات المسارات مباشرة
            // في وضع الإنتاج: الكاش يُحمّل تلقائياً داخل Router
            if (!$this->isProduction) {
                $routesFile = $this->basePath . '/config/routes.php';
                if (is_file($routesFile)) {
                    $router->loadFromFile($routesFile);
                }
            }

            return $router;
        });

        // Database - Lazy: لا نسجل Connection في الـ container لأنها static class.
        // بدلاً من ذلك، نستدعي init_database() عند أول استخدام لأي فئة DB.
        // نستخدم spl_autoload_register لاعتراض تحميل أي فئة Database\*.
        spl_autoload_register(function (string $class): void {
            if (str_starts_with($class, 'ZFast\\System\\Database\\')) {
                $this->initDatabase();
            }
        });
    }

    /**
     * تهيئة اتصال قاعدة البيانات (Lazy - يُستدعى عند أول استعلام فقط)
     */
    public function initDatabase(): void
    {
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

    /**
     * تسجيل boot callback
     */
    public function booting(callable $callback): void
    {
        $this->bootCallbacks[] = $callback;
    }

    /**
     * تنفيذ boot callbacks
     */
    private function boot(): void
    {
        if ($this->booted) return;
        $this->booted = true;

        foreach ($this->bootCallbacks as $callback) {
            $callback($this);
        }
    }

    /**
     * الحصول على خدمة من الحاوية
     */
    public function make(string $abstract): mixed
    {
        return $this->container->make($abstract);
    }

    /**
     * تسجيل خدمة في الحاوية
     */
    public function singleton(string $abstract, callable $factory): void
    {
        $this->container->singleton($abstract, $factory(...));
    }

    /**
     * تسجيل خدمة كنسخة فورية
     */
    public function instance(string $abstract, mixed $instance): void
    {
        $this->container->instance($abstract, $instance);
    }

    /**
     * الحصول على الحاوية
     */
    public function getContainer(): Container
    {
        return $this->container;
    }

    /**
     * تشغيل التطبيق - معالجة الطلب HTTP وإرسال الاستجابة
     *
     * @return void
     */
    public function run(): void
    {
        try {
            $request  = $this->container->make(Request::class);
            $router   = $this->container->make(Router::class);
            $response = $router->dispatch($request, $this->container);

            $response->send();
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    /**
     * معالجة الاستثناءات - إخراج آمن للاستضافة المشتركة
     */
    private function handleException(Throwable $e): void
    {
        // تنظيف أي خرج سابق
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        // تسجيل الخطأ في ملف (دائماً)
        $this->logError($e);

        if ($this->isProduction) {
            // في الإنتاج: رسالة عامة فقط (للأمان)
            echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">'
               . '<title>خطأ في الخادم</title>'
               . '<style>'
               . 'body{font-family:Tahoma,Arial,sans-serif;background:#f5f5f5;color:#333;text-align:center;padding:3rem 1rem;}'
               . '.container{max-width:600px;margin:0 auto;background:#fff;padding:3rem 2rem;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}'
               . 'h1{color:#e74c3c;font-size:2.5rem;margin:0 0 1rem;}'
               . 'p{font-size:1.1rem;margin:0.5rem 0;color:#666;}'
               . '</style></head><body><div class="container">'
               . '<h1>حدث خطأ غير متوقع</h1>'
               . '<p>نعتذر، حدث خطأ أثناء معالجة طلبك. يرجى المحاولة لاحقاً.</p>'
               . '<p style="font-size:0.9rem;color:#999;">تم تسجيل الخطأ وسيتم مراجعته من قبل الفريق.</p>'
               . '</div></body></html>';
        } else {
            // في التطوير: عرض تفاصيل الخطأ
            $class    = htmlspecialchars(get_class($e));
            $message  = htmlspecialchars($e->getMessage());
            $file     = htmlspecialchars($e->getFile());
            $line     = (int)$e->getLine();
            $trace    = htmlspecialchars($e->getTraceAsString());

            echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">'
               . '<title>خطأ في التطوير - ' . $class . '</title>'
               . '<style>'
               . 'body{font-family:Tahoma,monospace;background:#1e1e1e;color:#d4d4d4;padding:1rem;}'
               . '.error{background:#2d2d2d;padding:1.5rem;border-radius:6px;border-left:4px solid #e74c3c;margin-bottom:1rem;}'
               . 'h1{color:#e74c3c;margin:0 0 1rem;font-size:1.2rem;font-family:monospace;}'
               . '.message{font-size:1.1rem;color:#f9f9f9;margin:1rem 0;}'
               . '.location{color:#569cd6;font-family:monospace;margin:0.5rem 0;}'
               . 'pre{background:#1e1e1e;padding:1rem;border-radius:4px;overflow-x:auto;color:#9cdcfe;font-size:0.85rem;}'
               . '</style></head><body>'
               . '<div class="error">'
               . '<h1>' . $class . '</h1>'
               . '<div class="message">' . $message . '</div>'
               . '<div class="location">at ' . $file . ':' . $line . '</div>'
               . '</div>'
               . '<pre>' . $trace . '</pre>'
               . '</body></html>';
        }
    }

    /**
     * تسجيل خطأ في ملف (بدلاً من error_log لتفادي قيود الاستضافة)
     */
    private function logError(Throwable $e): void
    {
        $logFile = $this->basePath . '/storage/logs/errors.log';
        $dir     = dirname($logFile);

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $entry = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString(),
            str_repeat('-', 80)
        );

        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    /**
     * الحصول على محمّل الفئات
     */
    public function getLoader(): ClassLoader
    {
        return $this->loader;
    }

    /**
     * الحصول على طلب HTTP الحالي
     */
    public function getRequest(): ?Request
    {
        return $this->request;
    }
}
