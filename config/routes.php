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
use App\Modules\Api\Controllers\AdminApiController;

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


        // Notifications
        $router->get('/me/notifications', [ApiController::class, 'myNotifications'])->name('api.v1.me.notifications');
        $router->post('/me/notifications/{id}/read', [ApiController::class, 'markNotificationRead'])->name('api.v1.me.notifications.read');
        $router->post('/me/notifications/read-all', [ApiController::class, 'markAllNotificationsRead'])->name('api.v1.me.notifications.read-all');


        // Blog comments
        $router->get('/blog/posts/{slug}/comments', [ApiController::class, 'listPostComments'])->name('api.v1.blog.comments');
        $router->post('/blog/posts/{slug}/comments', [ApiController::class, 'addPostComment'])->name('api.v1.blog.comments.add');

        // Template ratings
        $router->get('/templates/{slug}/ratings', [ApiController::class, 'listTemplateRatings'])->name('api.v1.templates.ratings');
        $router->post('/templates/{slug}/ratings', [ApiController::class, 'addTemplateRating'])->name('api.v1.templates.ratings.add');


        // File Upload
        $router->post('/me/avatar', [AdminApiController::class, 'uploadAvatar'])->name('api.v1.me.avatar');
        $router->post('/admin/upload', [AdminApiController::class, 'uploadFile'])->name('api.v1.admin.upload');

        // Contact
        $router->post('/contact', [ApiController::class, 'submitContact'])->name('api.v1.contact');

        // Coupons
        $router->get('/coupons/{code}/validate', [ApiController::class, 'validateCoupon'])->name('api.v1.coupons.validate');



        // Blog
        $router->get('/blog/posts', [ApiController::class, 'listBlogPosts'])->name('api.v1.blog.list');
        $router->get('/blog/posts/featured', [ApiController::class, 'featuredBlogPosts'])->name('api.v1.blog.featured');
        $router->get('/blog/posts/{slug}', [ApiController::class, 'showBlogPost'])->name('api.v1.blog.show');
        $router->get('/blog/categories', [ApiController::class, 'listBlogCategories'])->name('api.v1.blog.categories');

        // Admin endpoints (require admin role)
        $router->group(['prefix' => 'admin'], function (Router $router) {
            // Dashboard stats
            $router->get('/stats', [AdminApiController::class, 'stats'])->name('api.v1.admin.stats');





            // Export & Cache
            $router->get('/export/{type}', [AdminApiController::class, 'exportData'])->name('api.v1.admin.export');
            $router->post('/cache/clear', [AdminApiController::class, 'clearCache'])->name('api.v1.admin.cache.clear');

            // Blog Management
            $router->get('/blog', [AdminApiController::class, 'listBlogPosts'])->name('api.v1.admin.blog.list');
            $router->post('/blog', [AdminApiController::class, 'createBlogPost'])->name('api.v1.admin.blog.create');
            $router->put('/blog/{id}', [AdminApiController::class, 'updateBlogPost'])->name('api.v1.admin.blog.update');
            $router->delete('/blog/{id}', [AdminApiController::class, 'deleteBlogPost'])->name('api.v1.admin.blog.delete');

            // Settings
            $router->get('/settings', [AdminApiController::class, 'listSettings'])->name('api.v1.admin.settings.list');
            $router->put('/settings', [AdminApiController::class, 'updateSettings'])->name('api.v1.admin.settings.update');

            // Analytics
            $router->get('/analytics/revenue', [AdminApiController::class, 'revenueChart'])->name('api.v1.admin.analytics.revenue');
            $router->get('/analytics/activity', [AdminApiController::class, 'activityLog'])->name('api.v1.admin.analytics.activity');
            $router->get('/analytics/top-templates', [AdminApiController::class, 'topTemplates'])->name('api.v1.admin.analytics.top-templates');

            // Users
            $router->get('/users', [AdminApiController::class, 'listUsers'])->name('api.v1.admin.users.list');
            $router->patch('/users/{id}', [AdminApiController::class, 'updateUser'])->name('api.v1.admin.users.update');
            $router->delete('/users/{id}', [AdminApiController::class, 'deleteUser'])->name('api.v1.admin.users.delete');

            // Templates
            $router->get('/templates', [AdminApiController::class, 'listTemplatesAdmin'])->name('api.v1.admin.templates.list');
            $router->post('/templates', [AdminApiController::class, 'createTemplate'])->name('api.v1.admin.templates.create');
            $router->put('/templates/{id}', [AdminApiController::class, 'updateTemplate'])->name('api.v1.admin.templates.update');
            $router->delete('/templates/{id}', [AdminApiController::class, 'deleteTemplate'])->name('api.v1.admin.templates.delete');

            // Orders
            $router->get('/orders', [AdminApiController::class, 'listOrders'])->name('api.v1.admin.orders.list');
            $router->patch('/orders/{id}/status', [AdminApiController::class, 'updateOrderStatus'])->name('api.v1.admin.orders.status');

    
        // Notifications
        $router->get('/me/notifications', [ApiController::class, 'myNotifications'])->name('api.v1.me.notifications');
        $router->post('/me/notifications/{id}/read', [ApiController::class, 'markNotificationRead'])->name('api.v1.me.notifications.read');
        $router->post('/me/notifications/read-all', [ApiController::class, 'markAllNotificationsRead'])->name('api.v1.me.notifications.read-all');


        // Blog comments
        $router->get('/blog/posts/{slug}/comments', [ApiController::class, 'listPostComments'])->name('api.v1.blog.comments');
        $router->post('/blog/posts/{slug}/comments', [ApiController::class, 'addPostComment'])->name('api.v1.blog.comments.add');

        // Template ratings
        $router->get('/templates/{slug}/ratings', [ApiController::class, 'listTemplateRatings'])->name('api.v1.templates.ratings');
        $router->post('/templates/{slug}/ratings', [ApiController::class, 'addTemplateRating'])->name('api.v1.templates.ratings.add');


        // File Upload
        $router->post('/me/avatar', [AdminApiController::class, 'uploadAvatar'])->name('api.v1.me.avatar');
        $router->post('/admin/upload', [AdminApiController::class, 'uploadFile'])->name('api.v1.admin.upload');

        // Contact Messages
            $router->get('/contact-messages', [AdminApiController::class, 'listContactMessages'])->name('api.v1.admin.messages.list');
            $router->patch('/contact-messages/{id}/status', [AdminApiController::class, 'updateMessageStatus'])->name('api.v1.admin.messages.status');
            $router->delete('/contact-messages/{id}', [AdminApiController::class, 'deleteContactMessage'])->name('api.v1.admin.messages.delete');

            // Subscriptions
            $router->get('/subscriptions', [AdminApiController::class, 'listSubscriptions'])->name('api.v1.admin.subs.list');
            $router->patch('/subscriptions/{id}/status', [AdminApiController::class, 'updateSubscriptionStatus'])->name('api.v1.admin.subs.status');
        });

        // Posts (blog)
        $router->get('/posts', [ApiController::class, 'listPosts'])->name('api.v1.posts.list');
        $router->get('/posts/{id}', [ApiController::class, 'showPost'])->name('api.v1.posts.show');
        $router->post('/posts', [ApiController::class, 'createPost'])->name('api.v1.posts.create');
        $router->put('/posts/{id}', [ApiController::class, 'updatePost'])->name('api.v1.posts.update');
        $router->delete('/posts/{id}', [ApiController::class, 'deletePost'])->name('api.v1.posts.delete');
    });
});
