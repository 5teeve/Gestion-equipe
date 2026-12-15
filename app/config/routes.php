<?php

use App\Controllers\AuthController;
use App\Controllers\AdminAuditLogController;
use App\Controllers\CustomerController;
use App\Controllers\CustomerFormController;
use App\Controllers\AdminUsersController;
use App\Controllers\CustomerDetailController;
use App\Controllers\OrderDetailController;
use App\Controllers\OrderFormController;
use App\Controllers\ProfileController;
use App\Controllers\PreferencesController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\ProductFormController;
use App\Controllers\ProductDetailController;
use App\Controllers\TeamHomeController;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\ResourceAuthorizationMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->group('', function (Router $router) {
    $router->get('/login', [AuthController::class, 'showLogin'])->addMiddleware(GuestMiddleware::class);
    $router->post('/login', [AuthController::class, 'login'])->addMiddleware(GuestMiddleware::class);

    $router->get('/register', [AuthController::class, 'showRegister'])->addMiddleware(GuestMiddleware::class);
    $router->post('/register', [AuthController::class, 'register'])->addMiddleware(GuestMiddleware::class);
    $router->get('/verify-email', [AuthController::class, 'verifyEmail']);
    $router->post('/verify-email/resend', [AuthController::class, 'resendVerification']);

    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword'])->addMiddleware(GuestMiddleware::class);
    $router->post('/forgot-password', [AuthController::class, 'forgotPassword'])->addMiddleware(GuestMiddleware::class);
    $router->get('/reset-password', [AuthController::class, 'showResetPassword'])->addMiddleware(GuestMiddleware::class);
    $router->post('/reset-password', [AuthController::class, 'resetPassword'])->addMiddleware(GuestMiddleware::class);

    $router->group('', function (Router $router) {
        $router->get('/', [TeamHomeController::class, 'index']);
        $router->get('/customers', [CustomerController::class, 'index']);
        $router->post('/customers/@id/delete', [CustomerController::class, 'delete']);
        $router->post('/customers/@id/restore', [CustomerController::class, 'restore']);
        $router->post('/customers/@id/force-delete', [CustomerController::class, 'forceDelete']);
        $router->get('/customers/create', [CustomerFormController::class, 'create']);
        $router->post('/customers', [CustomerFormController::class, 'store']);
        $router->get('/customers/@id/edit', [CustomerFormController::class, 'edit']);
        $router->post('/customers/@id/update', [CustomerFormController::class, 'update']);
        $router->get('/products', [ProductController::class, 'index']);
        $router->get('/products/create', [ProductFormController::class, 'create']);
        $router->post('/products', [ProductFormController::class, 'store']);
        $router->get('/products/@id/edit', [ProductFormController::class, 'edit']);
        $router->post('/products/@id/save', [ProductFormController::class, 'update']);
        $router->get('/products/@id', [ProductDetailController::class, 'show']);
        $router->post('/products/@id/update', [ProductDetailController::class, 'update']);
        $router->post('/products/@id/delete', [ProductDetailController::class, 'delete']);
        $router->post('/products/@id/restore', [ProductDetailController::class, 'restore']);
        $router->post('/products/@id/force-delete', [ProductDetailController::class, 'forceDelete']);
        $router->get('/orders', [OrderController::class, 'index']);
        $router->get('/orders/create', [OrderFormController::class, 'create']);
        $router->post('/orders', [OrderFormController::class, 'store']);
        $router->get('/profile', [ProfileController::class, 'show']);
        $router->post('/profile', [ProfileController::class, 'update']);
        $router->get('/preferences', [PreferencesController::class, 'show']);
        $router->post('/preferences', [PreferencesController::class, 'update']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/customers/@id', [CustomerDetailController::class, 'show']);
        $router->get('/orders/@id', [OrderDetailController::class, 'show']);
        $router->post('/orders/@id/update', [OrderDetailController::class, 'update']);
        $router->post('/orders/@id/delete', [OrderDetailController::class, 'delete']);
        $router->post('/orders/@id/restore', [OrderDetailController::class, 'restore']);
        $router->post('/orders/@id/force-delete', [OrderDetailController::class, 'forceDelete']);

        $router->group('/admin', function (Router $router) {
            $router->get('/users', [AdminUsersController::class, 'index']);
            $router->get('/journal', [AdminAuditLogController::class, 'index']);
            $router->post('/users/role', [AdminUsersController::class, 'updateRole']);
            $router->post('/users/deactivate', [AdminUsersController::class, 'deactivate']);
        }, [AdminMiddleware::class]);
    }, [AuthMiddleware::class, ResourceAuthorizationMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);

// API REST (TP webservice) : routes dans app/api/routes.php
require __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'routes.php';
