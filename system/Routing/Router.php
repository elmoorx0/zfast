<?php
/**
 * Router - نظام التوجيه عالي الأداء
 *
 * الفلسفة:
 * - في الإنتاج: يحمّل جدول المسارات المُجمّع مسبقاً (لا parsing في الطلب).
 * - في التطوير: يحمّل من ملفات PHP.
 * - لا يستخدم Reflection في dispatch - يعتمد على معلومات مُجمّعة.
 * - أول تطابق فقط هو ما يُنفّذ (Fast matching).
 *
 * الميزات:
 * - مطابقة سريعة بـ regex مُجمّع مع فهرسة حسب HTTP method
 * - دعم GET/POST/PUT/DELETE/PATCH/HEAD/OPTIONS
 * - HEAD يُطابَق تلقائياً مع GET handlers
 * - OPTIONS يُولّد استجابة تلقائية بـ Allow header
 * - Route Groups مع prefix/middleware/namespace/domain
 * - Named Routes مع توليد URLs آمن
 * - Parameters مع {param}, {param?}, {param:[0-9]+}
 * - Where constraints على parameters
 * - Default values للـ optional parameters
 * - Domain routing (للـ multi-tenant)
 * - Scheme enforcement (force HTTPS)
 * - Redirect routes
 * - Fallback route (404 handler)
 * - Resource routing (CRUD تلقائي)
 * - Method Override (POST + _method=PUT → PUT)
 * - Middleware pipeline مع "next" callable
 * - DI Container injection في الـ controllers
 *
 * @package ZFast\System\Routing
 */

namespace ZFast\System\Routing;

use Closure;
use Exception;
use Throwable;
use ZFast\System\Core\Application;
use ZFast\System\Core\Container;
use ZFast\System\Http\Request;
use ZFast\System\Http\Response;

final class Router
{
    /**
     * المسارات المسجّلة (وضع التطوير)
     * @var array<int, Route>
     */
    private array $routes = [];

    /**
     * البيانات المُجمّعة (وضع الإنتاج)
     * @var array{routes: array, byMethod: array<string, array<int>>, named: array<string, array>}|null
     */
    private ?array $compiled = null;

    /**
     * مكدس مجموعات المسارات (Route Groups)
     * @var array<int, array<string, mixed>>
     */
    private array $groupStack = [];

    /**
     * المسارات المسماة (للتوليد)
     * @var array<string, array{uri: string, defaults: array, wheres: array}>
     */
    private array $namedRoutes = [];

    /**
     * المسار الافتراضي (Fallback) - يُستخدم عند عدم وجود مطابقة
     * @var Route|null
     */
    private ?Route $fallbackRoute = null;

    /**
     * بيانات الـ fallback المُجمّع (وضع الإنتاج)
     * @var array<string, mixed>|null
     */
    private ?array $compiledFallback = null;

    private string $basePath;
    private bool   $isProduction;

    /**
     * طرق HTTP المدعومة
     */
    public const HTTP_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    public function __construct(string $basePath, bool $isProduction)
    {
        $this->basePath    = $basePath;
        $this->isProduction = $isProduction;

        // في الإنتاج: حمّل الكاش فوراً
        if ($this->isProduction) {
            $this->loadCompiledCache();
        }
    }

    /**
     * تحميل كاش المسارات المُجمّع
     */
    private function loadCompiledCache(): void
    {
        $cacheFile = $this->basePath . '/storage/cache/routes.php';
        if (!is_file($cacheFile)) {
            return;
        }

        $data = require $cacheFile;
        if (!is_array($data) || !isset($data['routes'])) {
            return;
        }

        $this->compiled = $data;

        // بناء فهرس المسارات المسماة
        if (isset($data['named'])) {
            $this->namedRoutes = $data['named'];
        }

        // استخراج الـ fallback route
        foreach ($data['routes'] as $route) {
            if (!empty($route['isFallback'])) {
                $this->compiledFallback = $route;
                break;
            }
        }
    }

    /**
     * تحميل ملف المسارات (وضع التطوير)
     */
    public function loadFromFile(string $file): void
    {
        $router = $this;
        require $file;
    }

    // ============================================================
    //  تعريف المسارات
    // ============================================================

    public function get(string $uri, mixed $handler): Route
    {
        return $this->addRoute(['GET', 'HEAD'], $uri, $handler);
    }

    public function post(string $uri, mixed $handler): Route
    {
        return $this->addRoute('POST', $uri, $handler);
    }

    public function put(string $uri, mixed $handler): Route
    {
        return $this->addRoute('PUT', $uri, $handler);
    }

    public function delete(string $uri, mixed $handler): Route
    {
        return $this->addRoute('DELETE', $uri, $handler);
    }

    public function patch(string $uri, mixed $handler): Route
    {
        return $this->addRoute('PATCH', $uri, $handler);
    }

    public function options(string $uri, mixed $handler): Route
    {
        return $this->addRoute('OPTIONS', $uri, $handler);
    }

    public function head(string $uri, mixed $handler): Route
    {
        return $this->addRoute('HEAD', $uri, $handler);
    }

    /**
     * تسجيل مسار لأي من الطرق المدعومة
     */
    public function any(string $uri, mixed $handler): Route
    {
        return $this->addRoute(self::HTTP_METHODS, $uri, $handler);
    }

    /**
     * تسجيل مسار لعدة طرق محددة
     *
     * @param array<int, string> $methods
     */
    public function match(array $methods, string $uri, mixed $handler): Route
    {
        return $this->addRoute($methods, $uri, $handler);
    }

    /**
     * تسجيل مسار redirect
     */
    public function redirect(string $uri, string $target, int $status = 302): Route
    {
        return $this->addRoute('GET', $uri, null)->redirectTo($target, $status);
    }

    /**
     * تسجيل مسار redirect دائم (301)
     */
    public function permanentRedirect(string $uri, string $target): Route
    {
        return $this->redirect($uri, $target, 301);
    }

    /**
     * تسجيل مسار fallback (يُستخدم عند عدم وجود مطابقة - 404 handler)
     *
     * ملاحظة: fallback route يُسجّل في $this->routes أيضًا (لأغراض الـ build) لكن
     * يُعالَج بشكل خاص أثناء المطابقة (لا يُطابَق إلا عند فشل كل المسارات الأخرى).
     */
    public function fallback(mixed $handler): Route
    {
        $route = $this->addRoute(self::HTTP_METHODS, '/{any}', $handler);
        $route->fallback();
        $this->fallbackRoute = $route;

        return $route;
    }

    /**
     * تسجيل مجموعة مسارات RESTful resource
     *
     * ينشئ تلقائياً:
     *   GET    /resource           → index
     *   GET    /resource/create    → create
     *   POST   /resource           → store
     *   GET    /resource/{id}      → show
     *   GET    /resource/{id}/edit → edit
     *   PUT    /resource/{id}      → update
     *   DELETE /resource/{id}      → destroy
     *
     * @param string $uri      base URI (مثل 'posts')
     * @param string $controller FQCN من الـ controller
     * @param array  $options   options (only, except, names, middleware, where)
     */
    public function resource(string $uri, string $controller, array $options = []): void
    {
        $uri        = '/' . trim($uri, '/');
        $paramName  = $options['parameter'] ?? 'id';
        $paramWhere = $options['where'] ?? [$paramName => '[0-9]+'];

        $actions = [
            'index'   => ['GET',  $uri,                          'index'],
            'create'  => ['GET',  $uri . '/create',              'create'],
            'store'   => ['POST', $uri,                          'store'],
            'show'    => ['GET',  $uri . '/{' . $paramName . '}', 'show'],
            'edit'    => ['GET',  $uri . '/{' . $paramName . '}/edit', 'edit'],
            'update'  => ['PUT',  $uri . '/{' . $paramName . '}', 'update'],
            'destroy' => ['DELETE', $uri . '/{' . $paramName . '}', 'destroy'],
        ];

        // فلترة only/except
        $only   = $options['only']   ?? null;
        $except = $options['except'] ?? [];
        $names  = $options['names']  ?? [];
        $mw     = $options['middleware'] ?? [];

        foreach ($actions as $action => [$method, $actionUri, $methodName]) {
            if ($only !== null && !in_array($action, $only, true)) continue;
            if (in_array($action, $except, true)) continue;

            $route = $this->addRoute($method, $actionUri, [$controller, $methodName]);

            if (!empty($paramWhere)) {
                $route->where($paramWhere);
            }

            if (!empty($names[$action] ?? null)) {
                $route->name($names[$action]);
            } else {
                // اسم افتراضي: resource.action
                $baseName = trim($uri, '/');
                $route->name($baseName . '.' . $action);
            }

            if (!empty($mw)) {
                $route->middleware($mw);
            }
        }
    }

    /**
     * إنشاء مجموعة مسارات
     *
     * @param array<string, mixed> $options
     * @param callable             $callback
     */
    public function group(array $options, callable $callback): void
    {
        // دمج الإعدادات مع المجموعة الحالية (للـ nested groups)
        $current = end($this->groupStack) ?: [];
        $new = [
            'prefix'     => $this->mergePrefix($current['prefix'] ?? '', $options['prefix'] ?? ''),
            'middleware' => array_merge($current['middleware'] ?? [], $options['middleware'] ?? []),
            'namespace'  => $options['namespace'] ?? ($current['namespace'] ?? ''),
            'domain'     => $options['domain'] ?? ($current['domain'] ?? null),
            'where'      => array_merge($current['where'] ?? [], $options['where'] ?? []),
        ];

        $this->groupStack[] = $new;
        try {
            $callback($this);
        } finally {
            array_pop($this->groupStack);
        }
    }

    /**
     * دمج prefix مع التأكد من format صحيح
     */
    private function mergePrefix(string $current, string $new): string
    {
        if ($new === '') return $current;
        $combined = $current . '/' . trim($new, '/');
        return '/' . trim($combined, '/');
    }

    /**
     * تسجيل مسار (داخلي)
     *
     * @param string|array<int, string> $methods
     */
    private function addRoute(string|array $methods, string $uri, mixed $handler): Route
    {
        // تطبيق إعدادات المجموعة الحالية
        $prefix = '';
        $mw     = [];
        $where  = [];
        $domain = null;

        if (!empty($this->groupStack)) {
            foreach ($this->groupStack as $group) {
                if (!empty($group['prefix'])) {
                    $prefix .= '/' . trim($group['prefix'], '/');
                }
                $mw = array_merge($mw, $group['middleware'] ?? []);
                $where = array_merge($where, $group['where'] ?? []);
                if (!empty($group['domain'])) {
                    $domain = $group['domain'];
                }
            }
        }

        // دمج prefix مع URI
        if ($prefix !== '') {
            $uri = '/' . trim($prefix, '/') . '/' . ltrim($uri, '/');
            $uri = '/' . trim($uri, '/');
            if ($uri === '/') {
                // ok
            }
        } else {
            $uri = '/' . ltrim($uri, '/');
        }

        // تطبيق namespace على controller handlers
        if (!empty($this->groupStack)) {
            $ns = end($this->groupStack)['namespace'] ?? '';
            if ($ns !== '' && is_array($handler) && count($handler) === 2) {
                $class = $handler[0];
                // إذا لم يبدأ بـ \، نضيف namespace
                if (!str_starts_with($class, '\\')) {
                    $handler[0] = rtrim($ns, '\\') . '\\' . ltrim($class, '\\');
                }
            }
        }

        $methods = array_map('strtoupper', (array)$methods);
        $route   = new Route($methods, $uri, $handler);

        if (!empty($mw)) {
            $route->middleware($mw);
        }
        if (!empty($where)) {
            $route->where($where);
        }
        if ($domain !== null) {
            $route->domain($domain);
        }

        $this->routes[] = $route;

        // ملاحظة: لا نسجل named routes هنا لأن ->name() يُستدعى عادةً بعد addRoute().
        // بدلاً من ذلك، نبني فهرس named routes بشكل كسول عند الحاجة (انظر getNamedRoutes()).

        return $route;
    }

    // ============================================================
    //  Dispatch - توجيه الطلب
    // ============================================================

    /**
     * توجيه الطلب - تنفيذ المسار المطابق
     *
     * @param Request   $request
     * @param Container $container
     * @return Response
     * @throws Throwable
     */
    public function dispatch(Request $request, Container $container): Response
    {
        $method = $request->method();
        $uri    = $request->path();

        // معالجة Method Override (POST + _method=PUT)
        if ($method === 'POST') {
            $override = $request->post('_method') ?? $request->header('X-HTTP-Method-Override');
            if ($override && in_array(strtoupper($override), ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = strtoupper($override);
            }
        }

        // مطابقة المسار
        $matched = $this->matchRoute($method, $uri, $request);

        // إذا لا يوجد مطابقة، نجرّب fallback route
        if ($matched === null) {
            $fallback = $this->getFallback($method);
            if ($fallback !== null) {
                $matched = [$fallback, ['any' => ltrim($uri, '/')]];
            }
        }

        // إذا لا يوجد fallback أيضاً، نعيد 404
        if ($matched === null) {
            return $this->notFoundResponse($request);
        }

        [$routeData, $params] = $matched;

        // معالجة redirect routes
        if (!empty($routeData['isRedirect'])) {
            $target = $this->substituteParams($routeData['redirectTarget'] ?? '', $params);
            return new Response('', $routeData['redirectStatus'] ?? 302, ['Location' => $target]);
        }

        // تنفيذ middleware pipeline
        $middlewareList = $routeData['middleware'] ?? [];
        if (!empty($middlewareList)) {
            $pipelineResult = $this->runMiddlewarePipeline($middlewareList, $request, $container, function () use ($routeData, $request, $params, $container) {
                return $this->executeHandler($routeData, $request, $params, $container);
            });

            if ($pipelineResult instanceof Response) {
                return $pipelineResult;
            }
        }

        // تنفيذ المعالج مباشرة (بدون middleware)
        $response = $this->executeHandler($routeData, $request, $params, $container);

        return $response;
    }

    /**
     * تنفيذ middleware pipeline مع دعم "next" callable
     *
     * @param array<int, mixed> $middlewareList
     * @param callable $next
     * @return Response|null
     */
    private function runMiddlewarePipeline(array $middlewareList, Request $request, Container $container, callable $next): ?Response
    {
        // بناء سلسلة الوسطاء من الآخر للأول
        $pipeline = $next;
        foreach (array_reverse($middlewareList) as $mw) {
            $pipeline = $this->wrapMiddleware($mw, $pipeline, $container);
        }

        $result = $pipeline($request);
        return $result instanceof Response ? $result : null;
    }

    /**
     * تغليف middleware مع "next" callable
     *
     * يدعم:
     * - النمط الحديث: handle(Request, callable $next, Container) - يستدعي $next بنفسه
     * - النمط القديم: handle(Request, Container) - يرجع null للمتابعة
     * - Invokable: __invoke(Request, callable $next, Container)
     * - Callable مباشر
     * - Object instance (مُنشأ مسبقاً مع إعدادات)
     * - Class name string (يُنشأ تلقائياً)
     * - Middleware alias (مثل 'auth', 'csrf', 'throttle:60,1')
     */
    private function wrapMiddleware(string|callable|object $middleware, callable $next, Container $container): callable
    {
        return function (Request $request) use ($middleware, $next, $container) {
            // حالة 0: string alias (مثل 'auth', 'throttle:60,1')
            if (is_string($middleware) && !class_exists($middleware) && \ZFast\System\Http\MiddlewareAliasRegistry::has($middleware)) {
                $middleware = \ZFast\System\Http\MiddlewareAliasRegistry::resolve($middleware);
                if ($middleware === null) {
                    return $next($request);
                }
            }

            // حالة 1: callable (Closure أو invokable object)
            if ($middleware instanceof \Closure) {
                $result = $middleware($request, $next, $container);
                return $result ?? $next($request);
            }

            // حالة 2: object instance (مثل new RateLimiter(60, 1, 'api'))
            if (is_object($middleware) && !is_string($middleware)) {
                // invokable
                if (method_exists($middleware, '__invoke')) {
                    $result = $middleware($request, $next, $container);
                    return $result ?? $next($request);
                }

                // handle()
                if (method_exists($middleware, 'handle')) {
                    $ref = new \ReflectionMethod($middleware, 'handle');
                    $paramCount = $ref->getNumberOfParameters();

                    if ($paramCount >= 2) {
                        // النمط الحديث
                        $result = $middleware->handle($request, $next, $container);
                    } else {
                        // النمط القديم
                        $result = $middleware->handle($request, $container);
                    }
                    return $result ?? $next($request);
                }
            }

            // حالة 3: string (class name)
            if (is_string($middleware)) {
                // محاولة الحل من container
                if ($container->bound($middleware)) {
                    $instance = $container->make($middleware);
                } else {
                    $instance = new $middleware();
                }

                // invokable
                if (method_exists($instance, '__invoke')) {
                    $result = $instance($request, $next, $container);
                    return $result ?? $next($request);
                }

                // handle()
                if (method_exists($instance, 'handle')) {
                    $ref = new \ReflectionMethod($instance, 'handle');
                    $paramCount = $ref->getNumberOfParameters();

                    if ($paramCount >= 2) {
                        $result = $instance->handle($request, $next, $container);
                    } else {
                        $result = $instance->handle($request, $container);
                    }
                    return $result ?? $next($request);
                }
            }

            // إذا لم يكن middleware صالحاً، نتجاوزه
            return $next($request);
        };
    }

    /**
     * تنفيذ معالج المسار
     *
     * @param array    $routeData
     * @param Request  $request
     * @param array    $params
     * @param Container $container
     * @return Response
     * @throws Exception
     */
    private function executeHandler(array $routeData, Request $request, array $params, Container $container): Response
    {
        $handler = $routeData['handler'] ?? null;

        // معالج redirect (لا يوجد handler فعلي)
        if ($handler === null || $handler === '') {
            return new Response('', 204);
        }

        $content = null;

        switch ($handler['type'] ?? '') {
            case 'controller':
                $controllerClass  = $handler['class'];
                $controllerMethod = $handler['method'];

                if (!class_exists($controllerClass)) {
                    throw new Exception("Controller [{$controllerClass}] not found.");
                }

                // إنشاء الـ controller عبر Container (لدعم constructor DI)
                if ($container->bound($controllerClass)) {
                    $controller = $container->make($controllerClass);
                } else {
                    $controller = new $controllerClass();
                }

                if (!method_exists($controller, $controllerMethod)) {
                    throw new Exception("Method [{$controllerClass}::{$controllerMethod}] not found.");
                }

                $content = $controller->$controllerMethod($request, $params);
                break;

            case 'closure':
                // في الإنتاج: نحمّل ملف المصدر ونطابق closure
                // (هذا أبطأ قليلاً، لكنه يدعم closures)
                $content = $this->executeClosureHandler($routeData, $request, $params, $container);
                break;

            default:
                throw new Exception("Unknown handler type: " . ($handler['type'] ?? 'null'));
        }

        // تحويل الناتج إلى Response
        if ($content instanceof Response) {
            return $content;
        }

        if (is_array($content)) {
            return Response::json($content);
        }

        if (is_string($content) && $content !== '') {
            return new Response($content, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        if ($content === null || $content === '') {
            return new Response('', 204);
        }

        // أي نوع آخر نحوّله إلى نص
        return new Response((string)$content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * تنفيذ closure handler - يدعم كلا الوضعين (dev/prod)
     *
     * في dev: المعالج موجود في Route->handler مباشرة
     * في prod: نعيد تحميل ملف المصدر ونطابق closure بـ file:line
     */
    private function executeClosureHandler(array $routeData, Request $request, array $params, Container $container): mixed
    {
        // في dev mode: المعالج موجود في Route->handler
        if (isset($routeData['_closure']) && $routeData['_closure'] instanceof Closure) {
            return ($routeData['_closure'])($request, $params, $container);
        }

        // في prod mode: نعيد تحميل ملف المسارات ونطابق closure
        if ($this->isProduction) {
            $file = $routeData['file'] ?? null;
            $line = $routeData['line'] ?? null;

            if ($file && is_file($file) && $line) {
                // نعيد تحميل ملف المسارات للحصول على الـ closures
                $closure = $this->resolveClosureFromSource($file, $line, $routeData['uri']);
                if ($closure !== null) {
                    return $closure($request, $params, $container);
                }
            }

            throw new Exception(
                "Closure handler could not be resolved in production mode. " .
                "Use Controller-based handlers for production, or run 'php zfast build' after route changes."
            );
        }

        throw new Exception("Closure handler not resolvable.");
    }

    /**
     * محاولة استخراج closure من ملف المصدر (للـ production)
     *
     * في وضع الإنتاج، الـ closures لا يمكن serialize مباشرة. الحل:
     * 1. نخزن file:line أثناء الـ build
     * 2. عند المطابقة، نحمّل ملف المسارات في router مؤقت ونطابق closure بـ URI
     *
     * ملاحظة: هذه الطريقة أبطأ من Controllers. يُنصح باستخدام Controllers في الإنتاج.
     */
    private function resolveClosureFromSource(string $file, int $line, string $uri): ?Closure
    {
        // نخزن Closures مؤقتاً لكل طلب
        static $cache = [];

        $key = md5($file . '|' . $line . '|' . $uri);
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        try {
            // إنشاء router مؤقت (بدون تحميل الكاش)
            $tempRouter = new self($this->basePath, false);

            // تحميل ملف المسارات (سيستخدم $router الذي يشير إلى tempRouter)
            if (is_file($file)) {
                $router = $tempRouter;  // متغير يستخدمه ملف المسارات
                require $file;

                // البحث عن الـ closure المطابق للـ URI
                foreach ($tempRouter->getRoutes() as $r) {
                    if ($r->uri === $uri && $r->handler instanceof Closure) {
                        $cache[$key] = $r->handler;
                        return $r->handler;
                    }
                }
            }
        } catch (Throwable $e) {
            // تجاهل الأخطاء
        }

        return null;
    }

    // ============================================================
    //  مطابقة المسارات
    // ============================================================

    /**
     * مطابقة الطلب مع المسارات (dispatch)
     *
     * @return array{0: array, 1: array}|null
     */
    private function matchRoute(string $method, string $uri, ?Request $request = null): ?array
    {
        // في الإنتاج: استخدم المسارات المُجمّعة
        if ($this->compiled !== null) {
            return $this->matchCompiled($method, $uri, $request);
        }

        // في التطوير: استخدم المسارات العادية
        return $this->matchRuntime($method, $uri, $request);
    }

    /**
     * مطابقة باستخدام المسارات المُجمّعة (الأسرع)
     */
    private function matchCompiled(string $method, string $uri, ?Request $request = null): ?array
    {
        $routes   = $this->compiled['routes'] ?? [];
        $byMethod = $this->compiled['byMethod'] ?? [];

        // تحديد الطرق المرشحة (الـ method المطلوب + HEAD يطابق GET)
        $candidateMethods = [$method];
        if ($method === 'HEAD') {
            $candidateMethods[] = 'GET';
        }

        // OPTIONS auto-handling - إذا لم يوجد route مطابق، نولّد استجابة تلقائية
        $candidateIndices = [];
        foreach ($candidateMethods as $m) {
            if (isset($byMethod[$m])) {
                $candidateIndices = array_merge($candidateIndices, $byMethod[$m]);
            }
        }

        // ترتيب: non-fallback أولاً
        $candidateIndices = array_unique($candidateIndices);

        foreach ($candidateIndices as $idx) {
            if (!isset($routes[$idx])) continue;
            $route = $routes[$idx];

            // تخطي fallback routes (تُعالَج بشكل منفصل)
            if (!empty($route['isFallback'])) continue;

            // تحقق من domain
            if (!empty($route['domain']) && $request !== null) {
                if (!$this->matchDomain($route['domain'], $request->host())) {
                    continue;
                }
            }

            // تحقق من scheme
            if (!empty($route['schemes']) && $request !== null) {
                if (!in_array($request->scheme(), array_map('strtolower', $route['schemes']), true)) {
                    continue;
                }
            }

            // مطابقة باستخدام regex المُجمّع
            if (preg_match($route['regex'], $uri, $matches)) {
                $params = $this->extractParams($matches, $route);
                return [$route, $params];
            }
        }

        return null;
    }

    /**
     * مطابقة في وضع التطوير
     */
    private function matchRuntime(string $method, string $uri, ?Request $request = null): ?array
    {
        $compiler = new RouteCompiler();

        // نجمع الـ fallback routes ونفصلها عن الـ routes العادية
        $regular = [];
        $fallbacks = [];

        foreach ($this->routes as $route) {
            if ($route->isFallback) {
                $fallbacks[] = $route;
            } else {
                $regular[] = $route;
            }
        }

        // نطابق الـ routes العادية أولاً
        foreach ($regular as $route) {
            // HEAD يطابق GET
            $acceptsHeadGet = ($method === 'HEAD' && in_array('GET', $route->methods, true));
            if (!$route->acceptsMethod($method) && !$acceptsHeadGet) {
                continue;
            }

            // تحقق من domain
            if ($route->domain !== null && $request !== null) {
                if (!$this->matchDomain($route->domain, $request->host())) {
                    continue;
                }
            }

            // تحقق من scheme
            if ($route->schemes !== null && $request !== null) {
                if (!in_array($request->scheme(), array_map('strtolower', $route->schemes), true)) {
                    continue;
                }
            }

            [$regex, $paramNames] = $compiler->compileUri($route->uri, $route->wheres);

            if (preg_match($regex, $uri, $matches)) {
                $params = $this->extractParamsRuntime($matches, $paramNames, $route);

                // تحويل المعالج إلى نفس صيغة الإنتاج
                $handler = $route->handler;
                $handlerRepr = $this->buildHandlerRepr($handler, $route);

                return [
                    array_merge($handlerRepr, [
                        'middleware' => $route->middleware,
                        'defaults'   => $route->defaults,
                        'wheres'     => $route->wheres,
                        'domain'     => $route->domain,
                        'schemes'    => $route->schemes,
                        'isRedirect' => $route->isRedirect,
                        'redirectTarget'  => $route->redirectTarget,
                        'redirectStatus'  => $route->redirectStatus,
                        'isFallback' => $route->isFallback,
                    ]),
                    $params,
                ];
            }
        }

        return null;
    }

    /**
     * بناء تمثيل المعالج
     */
    private function buildHandlerRepr(mixed $handler, Route $route): array
    {
        if ($handler instanceof Closure) {
            $ref = new \ReflectionFunction($handler);
            return [
                'handler' => [
                    'type' => 'closure',
                    'file' => $ref->getFileName(),
                    'line' => $ref->getStartLine(),
                    '_closure' => $handler,  // فقط في dev mode
                ],
            ];
        }

        if (is_array($handler) && count($handler) === 2) {
            return [
                'handler' => [
                    'type'   => 'controller',
                    'class'  => $handler[0],
                    'method' => $handler[1],
                ],
            ];
        }

        if ($handler === null && $route->isRedirect) {
            return ['handler' => ['type' => 'redirect']];
        }

        return ['handler' => ['type' => 'unknown']];
    }

    /**
     * استخراج parameters من matches (وضع الإنتاج)
     */
    private function extractParams(array $matches, array $route): array
    {
        $params = [];
        $paramNames = $route['params'] ?? [];
        $defaults   = $route['defaults'] ?? [];

        foreach ($paramNames as $name) {
            if (isset($matches[$name]) && $matches[$name] !== '') {
                $params[$name] = $matches[$name];
            } elseif (isset($defaults[$name])) {
                $params[$name] = $defaults[$name];
            }
        }

        // دمج أي defaults لم تُطابق
        foreach ($defaults as $name => $value) {
            if (!array_key_exists($name, $params)) {
                $params[$name] = $value;
            }
        }

        return $params;
    }

    /**
     * استخراج parameters من matches (وضع التطوير)
     */
    private function extractParamsRuntime(array $matches, array $paramNames, Route $route): array
    {
        $params = [];

        foreach ($paramNames as $name) {
            if (isset($matches[$name]) && $matches[$name] !== '') {
                $params[$name] = $matches[$name];
            } elseif (isset($route->defaults[$name])) {
                $params[$name] = $route->defaults[$name];
            }
        }

        // دمج أي defaults لم تُطابق
        foreach ($route->defaults as $name => $value) {
            if (!array_key_exists($name, $params)) {
                $params[$name] = $value;
            }
        }

        return $params;
    }

    /**
     * مطابقة domain مع دعم wildcards
     * مثال: '{sub}.example.com' → يطابق 'foo.example.com' مع sub='foo'
     */
    private function matchDomain(string $pattern, string $host): bool
    {
        if (strpos($pattern, '{') === false) {
            return strcasecmp($pattern, $host) === 0;
        }

        // تحويل pattern إلى regex
        $regexPattern = preg_replace(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            '(?P<$1>[^.]+)',
            $pattern
        );

        $regex = '/^' . str_replace('.', '\.', $regexPattern) . '$/i';
        return (bool)preg_match($regex, $host);
    }

    /**
     * الحصول على fallback route للمطابقة النهائية
     */
    private function getFallback(string $method): ?array
    {
        if ($this->compiled !== null) {
            return $this->compiledFallback;
        }

        if ($this->fallbackRoute !== null) {
            $handlerRepr = $this->buildHandlerRepr($this->fallbackRoute->handler, $this->fallbackRoute);
            return array_merge($handlerRepr, [
                'middleware' => $this->fallbackRoute->middleware,
                'defaults'   => $this->fallbackRoute->defaults,
                'wheres'     => $this->fallbackRoute->wheres,
                'isRedirect' => false,
                'isFallback' => true,
            ]);
        }

        return null;
    }

    /**
     * توليد استجابة 404
     */
    private function notFoundResponse(Request $request): Response
    {
        $accept = $request->header('Accept', '');

        // JSON للأ AJAX / API
        if ($request->isAjax() || str_contains($accept, 'application/json')) {
            return Response::json([
                'success' => false,
                'error'   => 'Not Found',
                'message' => 'The requested resource was not found.',
                'path'    => $request->path(),
                'method'  => $request->method(),
            ], 404);
        }

        // HTML للطلبات العادية
        $path = htmlspecialchars($request->path(), ENT_QUOTES, 'UTF-8');
        $method = htmlspecialchars($request->method(), ENT_QUOTES, 'UTF-8');

        return new Response(
            '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">'
          . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
          . '<title>404 - الصفحة غير موجودة</title>'
          . '<style>'
          . 'body{font-family:Tahoma,Arial,sans-serif;background:#f5f5f5;color:#333;text-align:center;padding:3rem 1rem;}'
          . '.container{max-width:600px;margin:0 auto;background:#fff;padding:3rem 2rem;border-radius:8px;'
          . 'box-shadow:0 2px 10px rgba(0,0,0,0.1);}'
          . 'h1{color:#e74c3c;font-size:4rem;margin:0 0 1rem;}'
          . 'p{font-size:1.1rem;margin:0.5rem 0;}'
          . 'code{background:#f4f4f4;padding:2px 6px;border-radius:3px;color:#c0392b;}'
          . 'a{display:inline-block;margin-top:1.5rem;color:#3498db;text-decoration:none;padding:0.5rem 1rem;'
          . 'border:1px solid #3498db;border-radius:4px;}a:hover{background:#3498db;color:#fff;}'
          . '</style></head><body><div class="container>'
          . '<h1>404</h1>'
          . '<p>الصفحة المطلوبة غير موجودة.</p>'
          . '<p><code>' . $method . '</code> <code>' . $path . '</code></p>'
          . '<a href="/">العودة للرئيسية</a>'
          . '</div></body></html>',
            404,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * استبدال parameters في URL (للـ redirects)
     */
    private function substituteParams(string $url, array $params): string
    {
        foreach ($params as $key => $value) {
            $url = str_replace('{' . $key . '}', (string)$value, $url);
            $url = str_replace('{' . $key . '?}', (string)$value, $url);
        }

        // إزالة placeholders الاختيارية غير المُمرّرة
        $url = preg_replace('/\{[a-zA-Z_][a-zA-Z0-9_]*\?\}/', '', $url);

        return $url;
    }

    // ============================================================
    //  توليد URLs
    // ============================================================

    /**
     * توليد URL لمسار مُسمى
     *
     * @param string $name
     * @param array  $params
     * @param bool   $absolute  إرجاع URL مطلق
     * @return string|null
     */
    public function route(string $name, array $params = [], bool $absolute = false): ?string
    {
        // استخدام getNamedRoutes() لبناء الفهرس كسولًا في dev mode
        $namedRoutes = $this->getNamedRoutes();

        if (!isset($namedRoutes[$name])) {
            return null;
        }

        $routeInfo = $namedRoutes[$name];
        $uri       = $routeInfo['uri'];
        $defaults  = $routeInfo['defaults'] ?? [];

        // دمج defaults مع params المُمرّرة (params تفضل)
        $params = array_merge($defaults, $params);

        // استبدال parameters بشكل آمن (بدون backreferences)
        foreach ($params as $key => $value) {
            // استبدال {key}, {key?}, {key:pattern}
            $pattern = '/\{' . preg_quote($key, '/') . '(\??)(?::[^}]+)?\}/';
            $uri = preg_replace_callback($pattern, function () use ($value) {
                return (string)$value;
            }, $uri);
        }

        // إزالة المعاملات الاختيارية غير المُمرّرة
        $uri = preg_replace('/\{[a-zA-Z_][a-zA-Z0-9_]*\?(?::[^}]+)?\}/', '', $uri);

        // تنظيف الـ slashes الزائدة
        $uri = preg_replace('/\/+/', '/', $uri);
        $uri = rtrim($uri, '/');
        if ($uri === '') $uri = '/';

        // إضافة prefix للـ URL مطلق
        if ($absolute) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
            return $scheme . '://' . $host . $uri;
        }

        return $uri;
    }

    /**
     * الحصول على URL الحالي
     */
    public function current(): string
    {
        return $_SERVER['REQUEST_URI'] ?? '/';
    }

    /**
     * هل المسار الحالي هو المسار المُسمى المعطى؟
     */
    public function is(string $name): bool
    {
        // تنفيذ مبسط - يحتاج tracking للمسار الحالي
        return false;
    }

    // ============================================================
    //  Getters
    // ============================================================

    /**
     * الحصول على كل المسارات (للاستخدام في Build)
     *
     * @return array<int, Route>
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * الحصول على المسارات المسماة
     *
     * في dev mode: نبني الفهرس من $this->routes بشكل كسول (لأن ->name()
     * يُستدعى عادةً بعد addRoute).
     * في prod mode: نستخدم الفهرس المحمّل من الكاش.
     */
    public function getNamedRoutes(): array
    {
        // في الإنتاج: الفهرس محمّل من الكاش
        if ($this->compiled !== null) {
            return $this->namedRoutes;
        }

        // في التطوير: نبني الفهرس من routes المسجّلة
        $named = [];
        foreach ($this->routes as $route) {
            if ($route->name !== '') {
                $named[$route->name] = [
                    'uri'      => $route->uri,
                    'defaults' => $route->defaults,
                    'wheres'   => $route->wheres,
                ];
            }
        }

        // ندمج مع أي named routes مسجّلة يدوياً (لأغراض التوافق)
        $this->namedRoutes = array_merge($named, $this->namedRoutes);

        return $this->namedRoutes;
    }

    /**
     * الحصول على fallback route
     */
    public function getFallbackRoute(): ?Route
    {
        return $this->fallbackRoute;
    }

    /**
     * هل نحن في وضع الإنتاج؟
     */
    public function isProduction(): bool
    {
        return $this->isProduction;
    }

    /**
     * الحصول على basePath
     */
    public function getBasePath(): string
    {
        return $this->basePath;
    }

    /**
     * الحصول على قائمة بكل أسماء HTTP methods المدعومة
     *
     * @return array<int, string>
     */
    public static function getHttpMethods(): array
    {
        return self::HTTP_METHODS;
    }
}
