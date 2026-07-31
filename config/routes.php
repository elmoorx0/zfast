<?php
/**
 * config/routes.php - تعريف المسارات
 *
 * في وضع التطوير يُحمّل هذا الملف مباشرة.
 * في وضع الإنتاج يُجمّع تلقائياً إلى /storage/cache/routes.php
 */

use ZFast\System\Routing\Router;

/** @var Router $router */

// ============================================================
//  المسارات الأساسية
// ============================================================

$router->get('/', [\App\Modules\Home\Controllers\HomeController::class, 'index'])
       ->name('home');

$router->get('/about', [\App\Modules\Home\Controllers\HomeController::class, 'about'])
       ->name('about');

$router->get('/health', [\App\Modules\Home\Controllers\HomeController::class, 'health'])
       ->name('health');

// ============================================================
//  مثال على API route
// ============================================================
$router->get('/api/info', [\App\Modules\Home\Controllers\HomeController::class, 'apiInfo'])
       ->name('api.info');

// ============================================================
//  صفحات الاختبار الشاملة
// ============================================================
$router->get('/test', [\App\Modules\Home\Controllers\TestController::class, 'index'])
       ->name('test.suite');

$router->get('/api/test', [\App\Modules\Home\Controllers\TestController::class, 'apiTests'])
       ->name('api.test');

// ============================================================
//  مثال على Route Group مع Middleware
// ============================================================
// $router->group(['prefix' => 'admin', 'middleware' => [\App\Middleware\AuthMiddleware::class]], function ($router) {
//     $router->get('/dashboard', [\App\Modules\Admin\Controllers\DashboardController::class, 'index']);
// });

// ============================================================
//  مثال على مسار مع parameter
// ============================================================
$router->get('/user/{id:[0-9]+}', [\App\Modules\Home\Controllers\HomeController::class, 'user'])
       ->name('user.show');

// ============================================================
//  مسارات المنشورات (Posts) - مثال متقدم
// ============================================================
$router->get('/posts', [\App\Modules\Home\Controllers\PostController::class, 'index'])
       ->name('posts.index');

$router->get('/posts/{slug}', [\App\Modules\Home\Controllers\PostController::class, 'show'])
       ->name('posts.show');

$router->post('/posts', [\App\Modules\Home\Controllers\PostController::class, 'store'])
       ->name('posts.store');

$router->get('/api/posts', [\App\Modules\Home\Controllers\PostController::class, 'apiIndex'])
       ->name('api.posts');

// ============================================================
//  لوحة التحكم (Admin Dashboard)
// ============================================================
$router->get('/admin', [\App\Modules\Admin\Controllers\DashboardController::class, 'index'])
       ->name('admin.dashboard');

$router->get('/admin/users', [\App\Modules\Admin\Controllers\DashboardController::class, 'users'])
       ->name('admin.users');

$router->get('/admin/posts', [\App\Modules\Admin\Controllers\DashboardController::class, 'posts'])
       ->name('admin.posts');

$router->get('/admin/posts/create', [\App\Modules\Admin\Controllers\DashboardController::class, 'createPost'])
       ->name('admin.posts.create');

$router->post('/admin/posts', [\App\Modules\Admin\Controllers\DashboardController::class, 'storePost'])
       ->name('admin.posts.store');

$router->post('/admin/posts/{id:[0-9]+}/delete', [\App\Modules\Admin\Controllers\DashboardController::class, 'deletePost'])
       ->name('admin.posts.delete');

$router->get('/admin/system', [\App\Modules\Admin\Controllers\DashboardController::class, 'system'])
       ->name('admin.system');

// ============================================================
//  REST API v1
// ============================================================
$router->group(['prefix' => 'api/v1'], function (Router $router) {

    // Auth
    $router->post('/auth/login', [\App\Modules\Api\Controllers\ApiController::class, 'login'])
           ->name('api.login');

    // User info (يتطلب مصادقة)
    $router->get('/me', [\App\Modules\Api\Controllers\ApiController::class, 'me'])
           ->name('api.me');

    // Posts CRUD
    $router->get('/posts', [\App\Modules\Api\Controllers\ApiController::class, 'listPosts'])
           ->name('api.posts.list');

    $router->get('/posts/{id:[0-9]+}', [\App\Modules\Api\Controllers\ApiController::class, 'showPost'])
           ->name('api.posts.show');

    $router->post('/posts', [\App\Modules\Api\Controllers\ApiController::class, 'createPost'])
           ->name('api.posts.create');

    $router->put('/posts/{id:[0-9]+}', [\App\Modules\Api\Controllers\ApiController::class, 'updatePost'])
           ->name('api.posts.update');

    $router->delete('/posts/{id:[0-9]+}', [\App\Modules\Api\Controllers\ApiController::class, 'deletePost'])
           ->name('api.posts.delete');
});

// ============================================================
//  404 - Catch-all (يجب أن يكون آخر مسار دائماً)
// ============================================================
$router->any('/{any}', [\App\Modules\Home\Controllers\HomeController::class, 'notFound'])
       ->name('fallback');
