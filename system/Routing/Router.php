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
 * @package ZFast\System\Routing
 */

namespace ZFast\System\Routing;

use Exception;
use ZFast\System\Core\Application;
use ZFast\System\Core\Container;
use ZFast\System\Http\Request;
use ZFast\System\Http\Response;

final class Router
{
    /**
     * المسارات المسجّلة (وضع التطوير)
     * @var array<Route>
     */
    private array $routes = [];

    /**
     * المسارات المُجمّعة (وضع الإنتاج)
     * @var array<int, array>|null
     */
    private ?array $compiledRoutes = null;

    /**
     * مجموعات المسارات (Route Groups)
     */
    private array $groupStack = [];

    /**
     * المسارات المسماة (للتوليد)
     * @var array<string, array>
     */
    private array $namedRoutes = [];

    private string $basePath;
    private bool   $isProduction;

    public function __construct(string $basePath, bool $isProduction)
    {
        $this->basePath    = $basePath;
        $this->isProduction = $isProduction;

        // في الإنتاج: حمّل الكاش فوراً
        if ($this->isProduction) {
            $cacheFile = $basePath . '/storage/cache/routes.php';
            if (is_file($cacheFile)) {
                $this->compiledRoutes = require $cacheFile;

                // بناء فهرس المسارات المسماة
                foreach ($this->compiledRoutes as $route) {
                    if (!empty($route['name'])) {
                        $this->namedRoutes[$route['name']] = $route;
                    }
                }
            }
        }
    }

    /**
     * تحميل ملف المسارات (وضع التطوير)
     *
     * @param string $file
     * @return void
     */
    public function loadFromFile(string $file): void
    {
        $router = $this;
        require $file;
    }

    /**
     * تسجيل مسار GET
     */
    public function get(string $uri, mixed $handler): Route
    {
        return $this->addRoute('GET', $uri, $handler);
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

    public function any(string $uri, mixed $handler): Route
    {
        return $this->addRoute(['GET','POST','PUT','DELETE','PATCH'], $uri, $handler);
    }

    /**
     * تسجيل مسار (داخلي)
     */
    private function addRoute(string|array $methods, string $uri, mixed $handler): Route
    {
        // تطبيق prefix المجموعة الحالية
        if (!empty($this->groupStack)) {
            $prefix = '';
            $mw     = [];
            foreach ($this->groupStack as $group) {
                $prefix .= $group['prefix'] ?? '';
                $mw = array_merge($mw, $group['middleware'] ?? []);
            }
            $uri = '/' . trim($prefix, '/') . $uri;
            $uri = '/' . trim($uri, '/');
            if ($uri === '//') $uri = '/';
        }

        $methods = (array)$methods;
        $route   = new Route(implode('|', $methods), $uri, $handler);

        if (!empty($mw)) {
            $route->middleware($mw);
        }

        $this->routes[] = $route;

        if ($route->name) {
            $this->namedRoutes[$route->name] = $route;
        }

        return $route;
    }

    /**
     * إنشاء مجموعة مسارات
     *
     * @param array    $options
     * @param callable $callback
     */
    public function group(array $options, callable $callback): void
    {
        $this->groupStack[] = $options;
        $callback($this);
        array_pop($this->groupStack);
    }

    /**
     * توجيه الطلب - تنفيذ المسار المطابق
     *
     * @param Request   $request
     * @param Container $container
     * @return Response
     * @throws Exception
     */
    public function dispatch(Request $request, Container $container): Response
    {
        $method = $request->method();
        $uri    = $request->path();

        $matched = $this->match($method, $uri);

        if ($matched === null) {
            return new Response('Not Found', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        [$routeData, $params] = $matched;

        // تنفيذ الـ Middleware
        foreach ($routeData['middleware'] ?? [] as $middlewareClass) {
            $middleware = new $middlewareClass();
            $result = $middleware->handle($request, $container);
            if ($result instanceof Response) {
                return $result;
            }
        }

        // تنفيذ المعالج (Handler)
        $handler = $routeData['handler'];

        // دعم closure_inline (نتيجة مُحسوبة مسبقاً في وضع التطوير)
        if ($handler['type'] === 'closure_inline') {
            $content = $routeData['result'];
        } elseif ($handler['type'] === 'controller') {
            $controllerClass  = $handler['class'];
            $controllerMethod = $handler['method'];

            if (!class_exists($controllerClass)) {
                throw new Exception("Controller [{$controllerClass}] not found.");
            }

            $controller = new $controllerClass();
            $content    = $controller->$controllerMethod($request, $params);
        } else {
            // closure handlers غير مدعومة في الإنتاج (تتطلب تحميل ملف المصدر)
            throw new Exception("Closure handlers are not supported in production. Use Controller instead.");
        }

        // تحويل الناتج إلى Response
        if ($content instanceof Response) {
            return $content;
        }

        if (is_array($content)) {
            return Response::json($content);
        }

        return new Response((string)$content, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * مطابقة الطلب مع المسارات
     *
     * @param string $method
     * @param string $uri
     * @return array|null
     */
    private function match(string $method, string $uri): ?array
    {
        // في الإنتاج: استخدم المسارات المُجمّعة
        if ($this->compiledRoutes !== null) {
            return $this->matchCompiled($method, $uri);
        }

        // في التطوير: استخدم المسارات العادية
        return $this->matchRuntime($method, $uri);
    }

    /**
     * مطابقة باستخدام المسارات المُجمّعة (الأسرع)
     */
    private function matchCompiled(string $method, string $uri): ?array
    {
        foreach ($this->compiledRoutes as $route) {
            // تحقق من Method أولاً (filter سريع)
            $methods = explode('|', $route['method']);
            if (!in_array($method, $methods, true)) {
                continue;
            }

            // مطابقة باستخدام regex المُجمّع
            if (preg_match($route['regex'], $uri, $matches)) {
                $params = [];
                foreach ($route['params'] as $name) {
                    if (isset($matches[$name])) {
                        $params[$name] = $matches[$name];
                    } elseif (isset($route['defaults'][$name])) {
                        $params[$name] = $route['defaults'][$name];
                    }
                }
                return [$route, $params];
            }
        }
        return null;
    }

    /**
     * مطابقة في وضع التطوير (يبني regex في كل مرة)
     */
    private function matchRuntime(string $method, string $uri): ?array
    {
        $compiler = new RouteCompiler();

        foreach ($this->routes as $route) {
            $methods = explode('|', $route->method);
            if (!in_array($method, $methods, true)) {
                continue;
            }

            [$regex, $paramNames] = $compiler->compileUri($route->uri);

            if (preg_match($regex, $uri, $matches)) {
                $params = [];
                foreach ($paramNames as $name) {
                    if (isset($matches[$name])) {
                        $params[$name] = $matches[$name];
                    }
                }

                // تحويل المعالج إلى نفس صيغة الإنتاج
                $handler = $route->handler;
                if (is_array($handler) && count($handler) === 2) {
                    $handlerRepr = [
                        'type'   => 'controller',
                        'class'  => $handler[0],
                        'method' => $handler[1],
                    ];
                } else {
                    // closure - نشغّلها مباشرة في وضع التطوير
                    if ($handler instanceof \Closure) {
                        $app = Application::getInstance();
                        $result = $handler($app->make(Request::class), $params);
                        return [[
                            'handler'    => ['type' => 'closure_inline'],
                            'middleware' => $route->middleware,
                            'result'     => $result,
                        ], $params];
                    }
                    continue;
                }

                return [
                    [
                        'handler'    => $handlerRepr,
                        'middleware' => $route->middleware,
                    ],
                    $params,
                ];
            }
        }
        return null;
    }

    /**
     * توليد URL لمسار مُسمى
     *
     * @param string $name
     * @param array  $params
     * @return string|null
     */
    public function route(string $name, array $params = []): ?string
    {
        if (!isset($this->namedRoutes[$name])) {
            return null;
        }

        $route = $this->namedRoutes[$name];
        $uri   = $route['uri'] ?? $route->uri;

        foreach ($params as $key => $value) {
            $uri = preg_replace('/\{' . preg_quote($key, '/') . '(\??)(?::[^}]+)?\}/', $value, $uri);
        }

        // إزالة المعاملات الاختيارية غير المُمرّرة
        $uri = preg_replace('/\{[a-zA-Z_][a-zA-Z0-9_]*\?(:[^}]+)?\}/', '', $uri);
        $uri = str_replace('//', '/', $uri);

        return $uri;
    }

    /**
     * الحصول على كل المسارات (لاستخدامها في Build)
     *
     * @return array<Route>
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
