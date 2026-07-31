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
     * الحصول على نسخة التطبيق الوحيدة
     */
    public static function getInstance(): self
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

        // تهيئة إعدادات قاعدة البيانات (Lazy - لا يتصل فعلياً)
        if (function_exists('init_database')) {
            init_database();
        }

        // تسجيل الخدمات الأساسية كسولات (Lazy)
        $this->registerBaseServices();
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
                return new Config(require $cacheFile);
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
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * معالجة الاستثناءات - إخراج آمن للاستضافة المشتركة
     */
    private function handleException(Exception $e): void
    {
        // تنظيف أي خرج سابق
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        if ($this->isProduction) {
            // في الإنتاج: رسالة عامة فقط (للأمان)
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8">'
               . '<title>خطأ في الخادم</title></head><body>'
               . '<h1>حدث خطأ غير متوقع</h1>'
               . '<p>نعتذر، حدث خطأ أثناء معالجة طلبك. يرجى المحاولة لاحقاً.</p>'
               . '</body></html>';

            // تسجيل الخطأ في ملف (بدلاً من عرضه)
            $this->logError($e);
        } else {
            // في التطوير: عرض تفاصيل الخطأ
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8">'
               . '<title>خطأ في التطوير</title></head><body>'
               . '<h1>خطأ: ' . htmlspecialchars(get_class($e)) . '</h1>'
               . '<p><strong>الرسالة:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>'
               . '<p><strong>الملف:</strong> ' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>'
               . '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>'
               . '</body></html>';
        }
    }

    /**
     * تسجيل خطأ في ملف (بدلاً من error_log لتفادي قيود الاستضافة)
     */
    private function logError(Exception $e): void
    {
        $logFile = $this->basePath . '/storage/logs/errors.log';
        $dir     = dirname($logFile);

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $entry = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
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
}
