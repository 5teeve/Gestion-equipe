<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Models\User;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;

class GuestMiddleware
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
                $this->app->redirect('/');
                return false;
            }
            $this->session->clear()->regenerate(true);
        }

        return true;
    }
}
