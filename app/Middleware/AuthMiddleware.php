<?php
declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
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
        $userId = $this->session->get('user_id');
        $role = $this->session->get('role');
        if (is_numeric($userId) && (int) $userId > 0 && in_array($role, ['admin', 'membre'], true)) {
            return true;
        }

        $url = (string) ($this->app->request()->url ?? '');
        if (strpos($url, '/api/') === 0 || $url === '/api') {
            $this->app->response()->status(401);
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->response()->write('{"error":"authentication_required"}');
        } else {
            $this->app->redirect('/login');
        }

        return false;
    }
}
