<?php

use App\api\Reponse;
use App\api\v1\OrderControllerV1;
use App\Middleware\AuthMiddleware;
use App\Middleware\ResourceAuthorizationMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * Routes de l'API. Chargé depuis app/config/routes.php, qui fournit $app et $router.
 *
 * @var Engine $app
 * @var Router $router
 */

// Partie 3 : une adresse inconnue sous /api répond en JSON ; les autres adresses
// gardent la page 404 native de Flight.
$app->map('notFound', function () use ($app) {
    $path = (string) parse_url((string) $app->request()->url, PHP_URL_PATH);
    if (strpos($path, '/api/') === 0 || $path === '/api') {
        $app->response()->clearBody();
        (new Reponse($app))->erreur('Route introuvable.', 404);
        return;
    }
    $app->_notFound();
});

// Partie 2 : API v1, lecture. Mêmes middlewares que les pages web (connexion + droits).
$router->group('/api/v1', function (Router $router) {
    $router->get('/orders', [OrderControllerV1::class, 'lister']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV1::class, 'lire']);
}, [AuthMiddleware::class, ResourceAuthorizationMiddleware::class]);
