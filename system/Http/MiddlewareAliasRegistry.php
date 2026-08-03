<?php
/**
 * MiddlewareAliasRegistry - سجل أسماء مستعارة للـ Middlewares
 *
 * يسمح باستخدام أسماء قصيرة في routes بدلاً من FQCN:
 *   $router->get('/admin', [AdminController::class, 'index'])->middleware('auth');
 *   بدلاً من:
 *   $router->get('/admin', [AdminController::class, 'index'])->middleware(AuthMiddleware::class);
 *
 * يُسجّل في bootstrap.php أو Application:
 *   MiddlewareAliasRegistry::register('auth', AuthMiddleware::class);
 *   MiddlewareAliasRegistry::register('guest', GuestMiddleware::class);
 *   MiddlewareAliasRegistry::register('admin', AdminMiddleware::class);
 *   MiddlewareAliasRegistry::register('throttle:60,1', RateLimiter::class);
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

final class MiddlewareAliasRegistry
{
    /**
     * الأسماء المسجّلة
     * @var array<string, class-string|callable>
     */
    private static array $aliases = [];

    /**
     * الأسماء الافتراضية المُسجّلة مسبقاً
     */
    private static bool $defaultsLoaded = false;

    /**
     * تسجيل alias
     *
     * @param string $name   الاسم المختصر (مثل 'auth', 'admin')
     * @param string|callable $middleware  الفئة أو الـ callable
     * @return void
     */
    public static function register(string $name, string|callable $middleware): void
    {
        self::$aliases[$name] = $middleware;
    }

    /**
     * تسجيل عدة aliases
     *
     * @param array<string, string|callable> $aliases
     */
    public static function registerMany(array $aliases): void
    {
        foreach ($aliases as $name => $middleware) {
            self::$aliases[$name] = $middleware;
        }
    }

    /**
     * الحصول على middleware باسمه المستعار
     *
     * @param string $name  الاسم (قد يحوي params مثل 'throttle:60,1')
     * @return string|callable|null
     */
    public static function resolve(string $name): string|callable|null
    {
        self::loadDefaults();

        // دعم parameters: 'throttle:60,1' → 'throttle'
        $baseName = $name;
        $params = [];
        if (str_contains($name, ':')) {
            [$baseName, $paramStr] = explode(':', $name, 2);
            $params = explode(',', $paramStr);
        }

        if (!isset(self::$aliases[$baseName])) {
            return null;
        }

        $middleware = self::$aliases[$baseName];

        // إذا كان class string، نرجعه كما هو (الـ Router سينشئه)
        // إذا احتجنا parameters، نحاول بناء instance
        if (is_string($middleware) && !empty($params)) {
            // محاولة بناء instance مع parameters
            try {
                if (class_exists($middleware)) {
                    $ref = new \ReflectionClass($middleware);
                    if ($ref->getConstructor() !== null) {
                        $params = array_map(fn($p) => is_numeric($p) ? (int)$p : $p, $params);
                        return $ref->newInstanceArgs($params);
                    }
                }
            } catch (\Throwable $e) {
                // تجاهل - نرجع الـ string
            }
        }

        return $middleware;
    }

    /**
     * هل الاسم مسجّل؟
     */
    public static function has(string $name): bool
    {
        self::loadDefaults();
        $baseName = str_contains($name, ':') ? explode(':', $name, 2)[0] : $name;
        return isset(self::$aliases[$baseName]);
    }

    /**
     * الحصول على كل الأسماء المسجّلة
     *
     * @return array<string, string|callable>
     */
    public static function all(): array
    {
        self::loadDefaults();
        return self::$aliases;
    }

    /**
     * تسجيل الأسماء الافتراضية
     */
    private static function loadDefaults(): void
    {
        if (self::$defaultsLoaded) return;
        self::$defaultsLoaded = true;

        $defaults = [
            // Built-in middlewares
            'auth'      => \App\Middleware\AuthMiddleware::class,
            'csrf'      => VerifyCsrfToken::class,
            'cors'      => CorsMiddleware::class,
            'maintenance' => MaintenanceMode::class,
            'throttle'  => RateLimiter::class,
        ];

        foreach ($defaults as $name => $middleware) {
            if (!isset(self::$aliases[$name])) {
                self::$aliases[$name] = $middleware;
            }
        }
    }

    /**
     * مسح كل الأسماء (للاختبارات)
     */
    public static function flush(): void
    {
        self::$aliases = [];
        self::$defaultsLoaded = false;
    }
}
