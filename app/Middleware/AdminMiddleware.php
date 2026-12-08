<?php
declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;
use App\Utils\RoleAuthorization;

class AdminMiddleware
{
    /** @var Engine */
    private $app;
    /** @var Session */
    private $session;
    /** @var RoleAuthorization */
    private $authorization;

    public function __construct(Engine $app, Session $session, RoleAuthorization $authorization)
    {
        $this->app = $app;
        $this->session = $session;
        $this->authorization = $authorization;
    }

    /** @param array<string, mixed> $params */
    public function before(array $params): bool
    {
        if ($this->authorization->allows('account.manage', (string) $this->session->get('role'))) {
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
