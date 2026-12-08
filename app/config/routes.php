<?php

use App\Controllers\AuthController;
use App\Controllers\AdminUsersController;
use App\Controllers\ProfileController;
use App\Controllers\TeamHomeController;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);

    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);

    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'forgotPassword']);

    $router->group('', function (Router $router) {
        $router->get('/', [TeamHomeController::class, 'index']);
        $router->get('/profile', [ProfileController::class, 'show']);
        $router->post('/profile', [ProfileController::class, 'update']);
        $router->post('/logout', [AuthController::class, 'logout']);

        $router->group('/admin', function (Router $router) {
            $router->get('/users', [AdminUsersController::class, 'index']);
            $router->post('/users/role', [AdminUsersController::class, 'updateRole']);
        }, [AdminMiddleware::class]);
    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
