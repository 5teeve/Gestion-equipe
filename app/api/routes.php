<?php

use App\api\Reponse;
use App\api\v1\OrderControllerV1;
use App\Middleware\AuthMiddleware;
use App\Middleware\ResourceAuthorizationMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Engine $app */
/** @var Router $router */
$app->map('notFound', function () use ($app) {
    $path = (string) parse_url((string) $app->request()->url, PHP_URL_PATH);
    if (strpos($path, '/api/') === 0 || $path === '/api') {
        $app->response()->clearBody();
        (new Reponse($app))->erreur('Route introuvable.', 404);
        return;
    }
    $app->_notFound();
});

$router->group('/api/v1', function (Router $router) {
    $router->get('/commandes', [OrderControllerV1::class, 'lister']);
    $router->get('/commandes/@id:[0-9]+', [OrderControllerV1::class, 'lire']);
    $router->post('/commandes', [OrderControllerV1::class, 'creer']);
    $router->put('/commandes/@id:[0-9]+', [OrderControllerV1::class, 'modifier']);
    $router->delete('/commandes/@id:[0-9]+', [OrderControllerV1::class, 'supprimer']);
});
