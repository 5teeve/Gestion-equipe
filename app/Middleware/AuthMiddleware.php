<?php
declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;
use App\Models\User;
use App\Utils\RoleAuthorization;

class AuthMiddleware
{
    /** @var Engine */
    private $app;
    /** @var Session */
    private $session;
    /** @var User */
    private $user;
    /** @var RoleAuthorization */
    private $authorization;

    public function __construct(Engine $app, Session $session, User $user, RoleAuthorization $authorization)
    {
        $this->app = $app;
        $this->session = $session;
        $this->user = $user;
        $this->authorization = $authorization;
    }

    /** @param array<string, mixed> $params */
    public function before(array $params): bool
    {
        $userId = $this->session->get('user_id');
        if ((is_int($userId) || (is_string($userId) && ctype_digit($userId))) && (int) $userId > 0) {
            $user = $this->user->findById((int) $userId);
            if ($user !== null && $this->authorization->isRole((string) $user['role'])) {
                $this->session->set('role', $user['role']);
                return true;
            }
        }

        $this->session->clear()->regenerate(true);

        $url = (string) ($this->app->request()->url ?? '');
        if (strpos($url, '/api/') === 0 || $url === '/api') {
            // halt() envoie la réponse tout de suite : si on retournait false, Flight la
            // remplacerait par un « 403 Forbidden » en texte.
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->halt(401, (string) json_encode(['erreur' => 'Authentification requise.'], JSON_UNESCAPED_UNICODE));
        } else {
            $this->app->redirect('/login');
        }

        return false;
    }
}
