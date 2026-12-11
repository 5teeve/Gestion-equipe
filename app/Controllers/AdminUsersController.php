<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;

class AdminUsersController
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

    public function index(): void
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $flash = $this->session->get('admin_users_flash');
        $this->session->delete('admin_users_flash');
        $query = $this->app->request()->query;
        $search = trim((string) ($query->search ?? ''));
        $sort = (string) ($query->sort ?? 'nom');
        if (!in_array($sort, ['nom', 'email', 'role', 'etat'], true)) {
            $sort = 'nom';
        }
        $direction = strtolower((string) ($query->dir ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int) ($query->page ?? 1));
        $result = $this->user->paginate($page, 20, $search, $sort, $direction);
        $pages = max(1, (int) ceil($result['total'] / 20));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->user->paginate($page, 20, $search, $sort, $direction);
        }

        $this->app->render('admin/users.php', [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'csrf_token' => $token,
            'flash' => is_array($flash) ? $flash : [],
            'current_user_id' => (int) $this->session->get('user_id'),
            'roles' => [User::ROLE_UTILISATEUR, User::ROLE_GESTIONNAIRE, User::ROLE_ADMINISTRATEUR],
        ]);
    }

    public function updateRole(): void
    {
        $data = $this->app->request()->data;
        $csrf = $data->csrf_token ?? null;
        $stored = $this->session->get('csrf_token');
        if (!is_string($csrf) || !is_string($stored) || !hash_equals($stored, $csrf)) {
            $this->app->response()->status(403);
            $this->session->set('admin_users_flash', ['type' => 'error', 'message' => 'Le formulaire a expiré.']);
            $this->index();
            return;
        }

        $actorId = (int) $this->session->get('user_id');
        $targetId = filter_var($data->user_id ?? null, FILTER_VALIDATE_INT);
        $role = (string) ($data->role ?? '');
        $currentRole = (string) $this->session->get('role');

        if (!is_int($targetId)
            || !$this->authorization->canChangeRole($currentRole, $actorId, $targetId, $role)
            || !$this->user->updateRole($targetId, $role, $actorId)) {
            $this->session->set('admin_users_flash', [
                'type' => 'error',
                'message' => 'Ce changement de rôle est refusé.',
            ]);
            $this->app->redirect('/admin/users');
            return;
        }

        $this->session->set('admin_users_flash', ['type' => 'success', 'message' => 'Rôle mis à jour.']);
        $this->app->redirect('/admin/users');
    }

    public function deactivate(): void
    {
        $data = $this->app->request()->data;
        $csrf = $data->csrf_token ?? null;
        $stored = $this->session->get('csrf_token');
        $actorId = (int) $this->session->get('user_id');
        $targetId = filter_var($data->user_id ?? null, FILTER_VALIDATE_INT);
        $role = (string) $this->session->get('role');

        if (!is_string($csrf) || !is_string($stored) || !hash_equals($stored, $csrf)
            || !is_int($targetId)
            || !$this->authorization->canDeactivateAccount($role, $actorId, $targetId)
            || !$this->user->deactivate($targetId, $actorId)) {
            $this->app->response()->status(403);
            $this->session->set('admin_users_flash', [
                'type' => 'error',
                'message' => 'La désactivation de ce compte est refusée.',
            ]);
            $this->index();
            return;
        }

        $this->session->set('admin_users_flash', ['type' => 'success', 'message' => 'Compte désactivé.']);
        $this->app->redirect('/admin/users');
    }
}
