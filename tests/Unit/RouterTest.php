<?php
/**
 * اختبارات لنظام الراوت
 *
 * تشغيل: php zfast test
 * أو: php tests/Unit/RouterTest.php
 *
 * @package ZFast\Tests
 */

namespace ZFast\Tests\Unit;

use ZFast\System\Routing\Router;
use ZFast\System\Routing\Route;
use ZFast\System\Routing\RouteCompiler;

/**
 * اختبارات بسيطة بدون framework
 */
class SimpleTestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    public function assertTrue(bool $cond, string $message): void
    {
        if ($cond) {
            $this->passed++;
        } else {
            $this->failed++;
            $this->failures[] = "FAIL: {$message}";
        }
    }

    public function assertEquals(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected === $actual) {
            $this->passed++;
        } else {
            $this->failed++;
            $this->failures[] = "FAIL: {$message}\n  Expected: " . var_export($expected, true) . "\n  Actual:   " . var_export($actual, true);
        }
    }

    public function assertMatchesRegex(string $pattern, string $subject, string $message): void
    {
        if (preg_match($pattern, $subject)) {
            $this->passed++;
        } else {
            $this->failed++;
            $this->failures[] = "FAIL: {$message}\n  Pattern: {$pattern}\n  Subject: {$subject}";
        }
    }

    public function report(): void
    {
        echo "Tests: " . ($this->passed + $this->failed) . ", Passed: {$this->passed}, Failed: {$this->failed}\n";

        if (!empty($this->failures)) {
            echo "\nFailures:\n";
            foreach ($this->failures as $f) {
                echo "  - {$f}\n";
            }
        }
    }

    public function isPassed(): bool
    {
        return $this->failed === 0;
    }
}

// ============================================================
//  تشغيل الاختبارات
// ============================================================

$runner = new SimpleTestRunner();

// تحميل الفئات المطلوبة يدوياً
require_once __DIR__ . '/../../system/Routing/Route.php';
require_once __DIR__ . '/../../system/Routing/RouteCompiler.php';
require_once __DIR__ . '/../../system/Routing/Router.php';
require_once __DIR__ . '/../../system/Http/Request.php';
require_once __DIR__ . '/../../system/Http/Response.php';
require_once __DIR__ . '/../../system/Http/Middleware.php';
require_once __DIR__ . '/../../system/Core/Container.php';

echo "Running Router tests...\n\n";

// ============================================================
//  Test 1: RouteCompiler - compileUri basics
// ============================================================

echo "[1] RouteCompiler::compileUri basic patterns...\n";

$compiler = new RouteCompiler();

// Test: simple URI without params
[$regex, $params] = $compiler->compileUri('/users');
$runner->assertEquals([], $params, 'no params for /users');
$runner->assertMatchesRegex($regex, '/users', '/users matches');
$runner->assertTrue(!preg_match($regex, '/users/extra'), '/users does not match /users/extra');
$runner->assertTrue(!preg_match($regex, '/user'), '/users does not match /user');

// Test: URI with required param
[$regex, $params] = $compiler->compileUri('/users/{id}');
$runner->assertEquals(['id'], $params, 'params for /users/{id}');
$runner->assertMatchesRegex($regex, '/users/123', '/users/123 matches');
$runner->assertTrue(!preg_match($regex, '/users/'), '/users/{id} does not match /users/');
$runner->assertTrue(!preg_match($regex, '/users/123/extra'), '/users/{id} does not match /users/123/extra');

// Test: URI with typed param
[$regex, $params] = $compiler->compileUri('/users/{id:[0-9]+}');
$runner->assertEquals(['id'], $params, 'params for /users/{id:[0-9]+}');
$runner->assertMatchesRegex($regex, '/users/123', '/users/123 matches numeric');
$runner->assertTrue(!preg_match($regex, '/users/abc'), '/users/[0-9]+ does not match /users/abc');

// Test: URI with optional param
[$regex, $params] = $compiler->compileUri('/posts/{page?}');
$runner->assertEquals(['page'], $params, 'params for /posts/{page?}');
$runner->assertMatchesRegex($regex, '/posts', '/posts matches without optional');
$runner->assertMatchesRegex($regex, '/posts/5', '/posts/5 matches with optional');

// Test: URI with optional typed param
[$regex, $params] = $compiler->compileUri('/posts/{page?:[0-9]+}');
$runner->assertEquals(['page'], $params, 'params for /posts/{page?:[0-9]+}');
$runner->assertMatchesRegex($regex, '/posts', '/posts matches without optional');
$runner->assertMatchesRegex($regex, '/posts/5', '/posts/5 matches with optional');
$runner->assertTrue(!preg_match($regex, '/posts/abc'), '/posts/[0-9]+? does not match /posts/abc');

// Test: where constraints
[$regex, $params] = $compiler->compileUri('/users/{id}', ['id' => '[0-9]+']);
$runner->assertMatchesRegex($regex, '/users/123', 'where constraint matches');
$runner->assertTrue(!preg_match($regex, '/users/abc'), 'where constraint rejects non-numeric');

// Test: multiple params
[$regex, $params] = $compiler->compileUri('/posts/{slug}/comments/{id:[0-9]+}');
$runner->assertEquals(['slug', 'id'], $params, 'multiple params');
$runner->assertMatchesRegex($regex, '/posts/hello-world/comments/42', 'multiple params match');

// Test: pattern with slash in regex (the bug we fixed!)
[$regex, $params] = $compiler->compileUri('/files/{path:.+}');
$runner->assertEquals(['path'], $params, 'path param');
$runner->assertMatchesRegex($regex, '/files/foo/bar/baz.txt', 'path with slashes matches');

// Test: root path
[$regex, $params] = $compiler->compileUri('/');
$runner->assertEquals([], $params, 'no params for /');
$runner->assertMatchesRegex($regex, '/', '/ matches');
$runner->assertTrue(!preg_match($regex, '/anything'), '/ does not match /anything');

// ============================================================
//  Test 2: Route class
// ============================================================

echo "\n[2] Route class...\n";

$route = new Route('GET', '/users', null);
$runner->assertEquals(['GET'], $route->methods, 'single method');
$runner->assertTrue($route->acceptsMethod('GET'), 'accepts GET');
$runner->assertTrue(!$route->acceptsMethod('POST'), 'does not accept POST');

$route = new Route(['GET', 'POST'], '/users', null);
$runner->assertEquals(['GET', 'POST'], $route->methods, 'multiple methods');

// Test: where constraints merge
$route = new Route('GET', '/users/{id}', null);
$route->where('id', '[0-9]+');
$runner->assertEquals(['id' => '[0-9]+'], $route->wheres, 'where constraint');

$route->where(['slug' => '[a-z]+']);
$runner->assertEquals(['id' => '[0-9]+', 'slug' => '[a-z]+'], $route->wheres, 'where merge');

// Test: defaults merge
$route = new Route('GET', '/users', null);
$route->defaults(['page' => 1]);
$route->defaults(['per_page' => 10]);
$runner->assertEquals(['page' => 1, 'per_page' => 10], $route->defaults, 'defaults merge');

// Test: name setter
$route = new Route('GET', '/users', null);
$route->name('users.index');
$runner->assertEquals('users.index', $route->name, 'name setter');

// Test: middleware merge
$route = new Route('GET', '/users', null);
$route->middleware('AuthMiddleware');
$route->middleware(['CsrfMiddleware', 'RateLimiter']);
$runner->assertEquals(['AuthMiddleware', 'CsrfMiddleware', 'RateLimiter'], $route->middleware, 'middleware merge');

// ============================================================
//  Test 3: Router - basic routing
// ============================================================

echo "\n[3] Router basic routing...\n";

$router = new Router('/tmp', false);

// Test: GET route registration
$router->get('/home', function () { return 'home'; });
$routes = $router->getRoutes();
$runner->assertEquals(1, count($routes), 'one route registered');
$runner->assertEquals(['GET', 'HEAD'], $routes[0]->methods, 'GET auto-adds HEAD');

// Test: POST route
$router = new Router('/tmp', false);
$router->post('/users', function () { return 'created'; });
$routes = $router->getRoutes();
$runner->assertEquals(['POST'], $routes[0]->methods, 'POST method');

// Test: any() registers all methods
$router = new Router('/tmp', false);
$router->any('/catch-all', function () { return 'any'; });
$routes = $router->getRoutes();
$runner->assertEquals(Router::HTTP_METHODS, $routes[0]->methods, 'any registers all methods');

// Test: match() with specific methods
$router = new Router('/tmp', false);
$router->match(['GET', 'POST'], '/submit', function () { return 'submit'; });
$routes = $router->getRoutes();
$runner->assertEquals(['GET', 'POST'], $routes[0]->methods, 'match with specific methods');

// ============================================================
//  Test 4: Router - route groups
// ============================================================

echo "\n[4] Router route groups...\n";

$router = new Router('/tmp', false);
$router->group(['prefix' => 'api/v1'], function (Router $router) {
    $router->get('/posts', function () { return 'posts'; })->name('api.posts');
});

$routes = $router->getRoutes();
$runner->assertEquals(1, count($routes), 'group with 1 route');
$runner->assertEquals('/api/v1/posts', $routes[0]->uri, 'prefix applied');
$runner->assertEquals('api.posts', $routes[0]->name, 'name preserved');

// Test: nested groups
$router = new Router('/tmp', false);
$router->group(['prefix' => 'api'], function (Router $router) {
    $router->group(['prefix' => 'v1'], function (Router $router) {
        $router->get('/posts', function () { return 'posts'; });
    });
});

$routes = $router->getRoutes();
$runner->assertEquals('/api/v1/posts', $routes[0]->uri, 'nested group prefix');

// Test: group middleware inheritance
$router = new Router('/tmp', false);
$router->group(['prefix' => 'admin', 'middleware' => ['AuthMiddleware']], function (Router $router) {
    $router->group(['prefix' => 'reports'], function (Router $router) {
        $router->get('/daily', function () { return 'daily'; });
    });
});

$routes = $router->getRoutes();
$runner->assertEquals('/admin/reports/daily', $routes[0]->uri, 'nested group prefix with middleware');
$runner->assertEquals(['AuthMiddleware'], $routes[0]->middleware, 'middleware inherited from parent group');

// Test: group with where constraints
$router = new Router('/tmp', false);
$router->group(['prefix' => 'users', 'where' => ['id' => '[0-9]+']], function (Router $router) {
    $router->get('/{id}', function () { return 'user'; });
});

$routes = $router->getRoutes();
$runner->assertEquals(['id' => '[0-9]+'], $routes[0]->wheres, 'where constraint from group');

// ============================================================
//  Test 5: Router - named routes & URL generation
// ============================================================

echo "\n[5] Router named routes & URL generation...\n";

$router = new Router('/tmp', false);
$router->get('/users/{id}', function () {})->where('id', '[0-9]+')->name('users.show');
$router->get('/posts/{slug?}', function () {})->name('posts.index');

// Test: generate URL with required param
$url = $router->route('users.show', ['id' => 42]);
$runner->assertEquals('/users/42', $url, 'generate URL with required param');

// Test: generate URL with optional param
$url = $router->route('posts.index', ['slug' => 'hello-world']);
$runner->assertEquals('/posts/hello-world', $url, 'generate URL with optional param');

// Test: generate URL without optional param
$url = $router->route('posts.index');
$runner->assertEquals('/posts', $url, 'generate URL without optional param');

// Test: non-existent route returns null
$url = $router->route('non.existent');
$runner->assertEquals(null, $url, 'non-existent route returns null');

// Test: URL with special characters (should not be interpreted as backreferences)
$router = new Router('/tmp', false);
$router->get('/search/{q}', function () {})->name('search');
$url = $router->route('search', ['q' => 'foo$bar']);
$runner->assertEquals('/search/foo$bar', $url, 'URL with special chars (no backreference issues)');

// ============================================================
//  Test 6: Router - fallback route
// ============================================================

echo "\n[6] Router fallback route...\n";

$router = new Router('/tmp', false);
$router->get('/home', function () { return 'home'; });
$router->fallback(function () { return '404'; });

$runner->assertTrue($router->getFallbackRoute() !== null, 'fallback route registered');
$runner->assertTrue($router->getFallbackRoute()->isFallback, 'fallback route has isFallback flag');

// ============================================================
//  Test 7: Router - redirect routes
// ============================================================

echo "\n[7] Router redirect routes...\n";

$router = new Router('/tmp', false);
$router->redirect('/old-page', '/new-page');
$router->permanentRedirect('/old', '/new');

$routes = $router->getRoutes();
$runner->assertTrue($routes[0]->isRedirect, 'redirect route has isRedirect flag');
$runner->assertEquals('/new-page', $routes[0]->redirectTarget, 'redirect target');
$runner->assertEquals(302, $routes[0]->redirectStatus, 'default redirect status');

$runner->assertEquals(301, $routes[1]->redirectStatus, 'permanentRedirect status 301');

// ============================================================
//  Test 8: RouteCompiler - full compile
// ============================================================

echo "\n[8] RouteCompiler full compile...\n";

$router = new Router('/tmp', false);
$router->get('/users', function () { return 'users'; })->name('users.index');
$router->get('/users/{id}', function () { return 'user'; })->where('id', '[0-9]+')->name('users.show');
$router->post('/users', function () { return 'create'; })->name('users.store');

$tmpFile = tempnam(sys_get_temp_dir(), 'routes_') . '.php';
$compiler = new RouteCompiler();
$count = $compiler->compile($router->getRoutes(), $tmpFile);

$runner->assertEquals(3, $count, 'compiled 3 routes');
$runner->assertTrue(is_file($tmpFile), 'cache file created');

// تحميل الكاش
$data = require $tmpFile;
$runner->assertTrue(isset($data['routes']), 'cache has routes key');
$runner->assertTrue(isset($data['byMethod']), 'cache has byMethod key');
$runner->assertTrue(isset($data['named']), 'cache has named key');
$runner->assertEquals(3, count($data['routes']), '3 routes in cache');
$runner->assertEquals(3, count($data['named']), '3 named routes in cache');
$runner->assertTrue(isset($data['byMethod']['GET']), 'GET method indexed');
$runner->assertTrue(isset($data['byMethod']['POST']), 'POST method indexed');

@unlink($tmpFile);

// ============================================================
//  Test 9: Resource routing
// ============================================================

echo "\n[9] Resource routing...\n";

$router = new Router('/tmp', false);
$router->resource('posts', 'PostController', [
    'only'  => ['index', 'show', 'store', 'update', 'destroy'],
    'where' => ['id' => '[0-9]+'],
]);

$routes = $router->getRoutes();
$runner->assertEquals(5, count($routes), 'resource creates 5 routes (only)');

// Verify each route
$expected = [
    ['GET',    '/posts',          'PostController::index'],
    ['POST',   '/posts',          'PostController::store'],
    ['GET',    '/posts/{id}',     'PostController::show'],
    ['PUT',    '/posts/{id}',     'PostController::update'],
    ['DELETE', '/posts/{id}',     'PostController::destroy'],
];

foreach ($expected as $i => [$method, $uri, $handler]) {
    if (!isset($routes[$i])) continue;
    $runner->assertTrue(in_array($method, $routes[$i]->methods), "resource route {$i} method {$method}");
    $runner->assertEquals($uri, $routes[$i]->uri, "resource route {$i} uri");
}

// Test resource with except
$router = new Router('/tmp', false);
$router->resource('articles', 'ArticleController', [
    'except' => ['create', 'edit'],
]);

$routes = $router->getRoutes();
$runner->assertEquals(5, count($routes), 'resource with except creates 5 routes (7-2)');

// Test resource names
$router = new Router('/tmp', false);
$router->resource('photos', 'PhotoController', [
    'names' => [
        'index'   => 'photos.list',
        'show'    => 'photos.view',
    ],
    'only'  => ['index', 'show'],
]);

$routes = $router->getRoutes();
$runner->assertEquals('photos.list', $routes[0]->name, 'custom name for index');
$runner->assertEquals('photos.view', $routes[1]->name, 'custom name for show');

// ============================================================
//  Test 10: Method override support
// ============================================================

echo "\n[10] Method override in routes...\n";

$router = new Router('/tmp', false);
$router->put('/users/{id}', function () { return 'updated'; })->where('id', '[0-9]+');

$routes = $router->getRoutes();
$runner->assertTrue($routes[0]->acceptsMethod('PUT'), 'PUT route accepts PUT');
$runner->assertTrue(!$routes[0]->acceptsMethod('POST'), 'PUT route does not accept POST directly');

// ============================================================
//  Test 11: HEAD auto-added with GET
// ============================================================

echo "\n[11] HEAD auto-added with GET...\n";

$router = new Router('/tmp', false);
$router->get('/page', function () { return 'page'; });

$routes = $router->getRoutes();
$runner->assertTrue(in_array('GET', $routes[0]->methods), 'GET registered');
$runner->assertTrue(in_array('HEAD', $routes[0]->methods), 'HEAD auto-added');

// Test: head() does not add GET
$router = new Router('/tmp', false);
$router->head('/status', function () { return 'ok'; });

$routes = $router->getRoutes();
$runner->assertEquals(['HEAD'], $routes[0]->methods, 'head() only registers HEAD');

// ============================================================
//  Test 12: Domain routing
// ============================================================

echo "\n[12] Domain routing...\n";

$router = new Router('/tmp', false);
$router->get('/dashboard', function () {})->domain('{sub}.example.com');

$routes = $router->getRoutes();
$runner->assertEquals('{sub}.example.com', $routes[0]->domain, 'domain set');

// ============================================================
//  Test 13: Scheme enforcement
// ============================================================

echo "\n[13] Scheme enforcement...\n";

$router = new Router('/tmp', false);
$router->get('/secure', function () {})->secure();

$routes = $router->getRoutes();
$runner->assertEquals(['https'], $routes[0]->schemes, 'secure() sets https scheme');

// ============================================================
//  التقرير النهائي
// ============================================================

echo "\n" . str_repeat('=', 60) . "\n";
$runner->report();
echo str_repeat('=', 60) . "\n";

exit($runner->isPassed() ? 0 : 1);
