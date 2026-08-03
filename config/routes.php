<?php
/**
 * config/routes.php — ZFast API Routes v2.0
 * ELMOORX Platform - Comprehensive API
 *
 * @package ZFast
 */

use ZFast\System\Routing\Router;
use App\Modules\Home\Controllers\HomeController;
use App\Modules\Home\Controllers\DocsController;
use App\Modules\Api\Controllers\ApiController;

/** @var Router $router */

// Root
$router->get('/', [HomeController::class, 'apiInfo'])->name('root');
$router->get('/health', [HomeController::class, 'health'])->name('health');

// Docs
$router->get('/docs', [DocsController::class, 'index'])->name('docs');
$router->get('/api/docs', [DocsController::class, 'index'])->name('api.docs');
$router->get('/api/v1/openapi.json', [DocsController::class, 'openapi'])->name('api.v1.openapi');

// API
$router->group(['prefix' => 'api'], function (Router $router) {
    $router->get('/', [HomeController::class, 'apiInfo'])->name('api.root');
    $router->get('/health', [HomeController::class, 'health'])->name('api.health');

    $router->group(['prefix' => 'v1'], function (Router $router) {
        $router->get('/', [HomeController::class, 'apiInfo'])->name('api.v1.root');
        $router->get('/health', [HomeController::class, 'health'])->name('api.v1.health');
        $router->get('/site-info', [ApiController::class, 'siteInfo'])->name('api.v1.site-info');

        // Auth
        $router->group(['prefix' => 'auth'], function (Router $router) {
            $router->post('/register', [ApiController::class, 'register'])->name('api.v1.auth.register');
            $router->post('/login', [ApiController::class, 'login'])->name('api.v1.auth.login');
            $router->post('/logout', [ApiController::class, 'logout'])->name('api.v1.auth.logout');
            $router->get('/me', [ApiController::class, 'me'])->name('api.v1.auth.me');
            $router->post('/refresh', [ApiController::class, 'refresh'])->name('api.v1.auth.refresh');
            $router->post('/forgot-password', [ApiController::class, 'forgotPassword'])->name('api.v1.auth.forgot');
            $router->post('/reset-password', [ApiController::class, 'resetPassword'])->name('api.v1.auth.reset');
        });

        // User profile & data
        $router->get('/me', [ApiController::class, 'getProfile'])->name('api.v1.me');
        $router->patch('/me', [ApiController::class, 'updateProfile'])->name('api.v1.me.update');
        $router->put('/me', [ApiController::class, 'updateProfile']);
        $router->post('/me/change-password', [ApiController::class, 'changePassword'])->name('api.v1.me.password');
        $router->get('/me/stats', [ApiController::class, 'myStats'])->name('api.v1.me.stats');
        $router->get('/me/orders', [ApiController::class, 'myOrders'])->name('api.v1.me.orders');
        $router->get('/me/orders/{id}', [ApiController::class, 'showOrder'])->name('api.v1.me.orders.show');
        $router->post('/me/orders', [ApiController::class, 'createOrder'])->name('api.v1.me.orders.create');
        $router->post('/me/orders/{id}/cancel', [ApiController::class, 'cancelOrder'])->name('api.v1.me.orders.cancel');
        $router->get('/me/subscriptions', [ApiController::class, 'mySubscriptions'])->name('api.v1.me.subs');
        $router->post('/me/subscriptions', [ApiController::class, 'createSubscription'])->name('api.v1.me.subs.create');
        $router->post('/me/subscriptions/{id}/cancel', [ApiController::class, 'cancelSubscription'])->name('api.v1.me.subs.cancel');

        // Templates
        $router->get('/templates', [ApiController::class, 'listTemplates'])->name('api.v1.templates.list');
        $router->get('/templates/featured', [ApiController::class, 'featuredTemplates'])->name('api.v1.templates.featured');
        $router->get('/templates/{slug}', [ApiController::class, 'showTemplate'])->name('api.v1.templates.show');

        // Guest orders
        $router->post('/orders/guest', [ApiController::class, 'createGuestOrder'])->name('api.v1.orders.guest');

        // Contact
        $router->post('/contact', [ApiController::class, 'submitContact'])->name('api.v1.contact');

        // Coupons
        $router->get('/coupons/{code}/validate', [ApiController::class, 'validateCoupon'])->name('api.v1.coupons.validate');

        // Posts (blog)
        $router->get('/posts', [ApiController::class, 'listPosts'])->name('api.v1.posts.list');
        $router->get('/posts/{id}', [ApiController::class, 'showPost'])->name('api.v1.posts.show');
        $router->post('/posts', [ApiController::class, 'createPost'])->name('api.v1.posts.create');
        $router->put('/posts/{id}', [ApiController::class, 'updatePost'])->name('api.v1.posts.update');
        $router->delete('/posts/{id}', [ApiController::class, 'deletePost'])->name('api.v1.posts.delete');
    });
});
