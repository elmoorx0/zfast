<?php
/**
 * config/routes.php — ZFast API Routes
 * Pure API backend — frontend served separately
 */

use ZFast\System\Routing\Router;
use App\Modules\Home\Controllers\HomeController;

/** @var Router $router */

// Root
$router->get('/', [HomeController::class, 'apiInfo'])->name('home');

// API v1
$router->group(['prefix' => 'api/v1'], function (Router $router) {
    $router->get('/health', [HomeController::class, 'health'])->name('api.health');
    $router->get('/posts', [HomeController::class, 'apiInfo'])->name('api.posts');
});
