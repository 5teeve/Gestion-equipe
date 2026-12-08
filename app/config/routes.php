<?php

use App\Controllers\AuthController;
use App\Controllers\CustomerController;
use App\Controllers\AdminUsersController;
use App\Controllers\CustomerDetailController;
use App\Controllers\OrderDetailController;
use App\Controllers\ProfileController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\ProductDetailController;
use App\Controllers\TeamHomeController;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\ResourceAuthorizationMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/login', [AuthController::class, 'showLogin'])->addMiddleware(GuestMiddleware::class);
    $router->post('/login', [AuthController::class, 'login'])->addMiddleware(GuestMiddleware::class);

    $router->get('/register', [AuthController::class, 'showRegister'])->addMiddleware(GuestMiddleware::class);
    $router->post('/register', [AuthController::class, 'register'])->addMiddleware(GuestMiddleware::class);

    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword'])->addMiddleware(GuestMiddleware::class);
    $router->post('/forgot-password', [AuthController::class, 'forgotPassword'])->addMiddleware(GuestMiddleware::class);

    $router->group('', function (Router $router) {
        $router->get('/', [TeamHomeController::class, 'index']);
        $router->get('/customers', [CustomerController::class, 'index']);
        $router->post('/customers/@id/delete', [CustomerController::class, 'delete']);
        $router->post('/customers/@id/restore', [CustomerController::class, 'restore']);
        $router->post('/customers/@id/force-delete', [CustomerController::class, 'forceDelete']);
        $router->get('/products', [ProductController::class, 'index']);
        $router->get('/products/@id', [ProductDetailController::class, 'show']);
        $router->post('/products/@id/update', [ProductDetailController::class, 'update']);
        $router->post('/products/@id/delete', [ProductDetailController::class, 'delete']);
        $router->post('/products/@id/restore', [ProductDetailController::class, 'restore']);
        $router->post('/products/@id/force-delete', [ProductDetailController::class, 'forceDelete']);
        $router->get('/orders', [OrderController::class, 'index']);
        $router->get('/profile', [ProfileController::class, 'show']);
        $router->post('/profile', [ProfileController::class, 'update']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/customers/@id', [CustomerDetailController::class, 'show']);
        $router->get('/orders/@id', [OrderDetailController::class, 'show']);
        $router->post('/orders/@id/update', [OrderDetailController::class, 'update']);
        $router->post('/orders/@id/delete', [OrderDetailController::class, 'delete']);
        $router->post('/orders/@id/restore', [OrderDetailController::class, 'restore']);
        $router->post('/orders/@id/force-delete', [OrderDetailController::class, 'forceDelete']);

        $router->group('/admin', function (Router $router) {
            $router->get('/users', [AdminUsersController::class, 'index']);
            $router->post('/users/role', [AdminUsersController::class, 'updateRole']);
            $router->post('/users/deactivate', [AdminUsersController::class, 'deactivate']);
        }, [AdminMiddleware::class]);
    }, [AuthMiddleware::class, ResourceAuthorizationMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
