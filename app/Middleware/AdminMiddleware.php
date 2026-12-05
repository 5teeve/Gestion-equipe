<?php
declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AdminMiddleware
{
    private $app;
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function before(array $params): bool
    {
        if ($this->session->get('role') === 'admin') {
            return true;
        }

        $this->app->response()->status(403);
        $url = (string) ($this->app->request()->url ?? '');
        if (strpos($url, '/api/') === 0 || $url === '/api') {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->response()->write('{"error":"forbidden"}');
        } else {
            $this->app->response()->write('Accès interdit.');
        }

        return false;
    }
}
