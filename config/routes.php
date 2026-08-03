<?php
/**
 * config/routes.php — ZFast API Routes v1.1.0
 * Pure API backend — frontend served separately
 *
 * Available endpoints:
 *  GET    /                       — API info
 *  GET    /health                 — Health check (no auth)
 *  GET    /api                    — API info
 *  GET    /api/health             — Health check
 *  GET    /api/v1                 — API v1 info
 *  GET    /api/v1/health          — Health check
 *
 *  Auth:
 *   POST   /api/v1/auth/register  — Register new user
 *   POST   /api/v1/auth/login     — Login & get JWT token
 *   POST   /api/v1/auth/logout    — Logout (requires auth)
 *   GET    /api/v1/auth/me        — Current user info (requires auth)
 *
 *  Posts CRUD:
 *   GET    /api/v1/posts          — List posts (paginated)
 *   GET    /api/v1/posts/{id}     — Show single post
 *   POST   /api/v1/posts          — Create post (requires auth)
 *   PUT    /api/v1/posts/{id}     — Update post (requires auth)
 *   DELETE /api/v1/posts/{id}     — Delete post (requires auth)
 */

use ZFast\System\Routing\Router;
use App\Modules\Home\Controllers\HomeController;
use App\Modules\Home\Controllers\DocsController;
use App\Modules\Api\Controllers\ApiController;

/** @var Router $router */

// ============================================================
//  Root — API info
// ============================================================
$router->get('/', [HomeController::class, 'apiInfo'])->name('root');

// Health check (no /api prefix for monitoring tools)
$router->get('/health', [HomeController::class, 'health'])->name('health');

// API Documentation
$router->get('/docs', [DocsController::class, 'index'])->name('docs');
$router->get('/api/docs', [DocsController::class, 'index'])->name('api.docs');
$router->get('/api/v1/openapi.json', [DocsController::class, 'openapi'])->name('api.v1.openapi');

// ============================================================
//  API Root
// ============================================================
$router->group(['prefix' => 'api'], function (Router $router) {
    $router->get('/', [HomeController::class, 'apiInfo'])->name('api.root');
    $router->get('/health', [HomeController::class, 'health'])->name('api.health');

    // API v1
    $router->group(['prefix' => 'v1'], function (Router $router) {
        $router->get('/', [HomeController::class, 'apiInfo'])->name('api.v1.root');
        $router->get('/health', [HomeController::class, 'health'])->name('api.v1.health');

        // Auth endpoints
        $router->group(['prefix' => 'auth'], function (Router $router) {
            $router->post('/register', [ApiController::class, 'register'])->name('api.v1.auth.register');
            $router->post('/login', [ApiController::class, 'login'])->name('api.v1.auth.login');
            $router->post('/logout', [ApiController::class, 'logout'])->name('api.v1.auth.logout');
            $router->get('/me', [ApiController::class, 'me'])->name('api.v1.auth.me');
        });

        // Posts CRUD
        $router->get('/posts', [ApiController::class, 'listPosts'])->name('api.v1.posts.list');
        $router->get('/posts/{id}', [ApiController::class, 'showPost'])->name('api.v1.posts.show');
        $router->post('/posts', [ApiController::class, 'createPost'])->name('api.v1.posts.create');
        $router->put('/posts/{id}', [ApiController::class, 'updatePost'])->name('api.v1.posts.update');
        $router->delete('/posts/{id}', [ApiController::class, 'deletePost'])->name('api.v1.posts.delete');
    });
});
