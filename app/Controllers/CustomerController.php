<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Customer;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;

class CustomerController
{
    private Engine $app;
    private Customer $customer;
    private Session $session;
    private RoleAuthorization $authorization;

    public function __construct(Engine $app, Customer $customer, Session $session, RoleAuthorization $authorization)
    {
        $this->app = $app;
        $this->customer = $customer;
        $this->session = $session;
        $this->authorization = $authorization;
    }

    public function index(): void
    {
        $role = (string) $this->session->get('role');
        $query = $this->app->request()->query;
        $search = trim((string) ($query->q ?? ''));
        $status = (string) ($query->status ?? 'active');
        if (!in_array($status, ['active', 'deleted', 'all'], true)
            || !$this->authorization->allows('customer.restore', $role)) {
            $status = 'active';
        }
        $sort = (string) ($query->sort ?? 'nom');
        $direction = strtolower((string) ($query->dir ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int) ($query->page ?? 1));
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $result = $this->customer->paginate([
            'page' => $page,
            'per_page' => $perPage,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
        ]);
        $page = $result['page'];
        $pages = max(1, (int) ceil($result['total'] / $perPage));

        $token = $this->csrfToken();
        $flash = (string) ($this->session->get('customer_flash') ?? '');
        $this->session->delete('customer_flash');
        $this->app->render('customers/index.php', [
            'customers' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
            'csrf_token' => $token,
            'flash' => $flash,
            'can_delete' => $this->authorization->allows('customer.delete', $role),
            'can_restore' => $this->authorization->allows('customer.restore', $role),
            'can_force_delete' => $this->authorization->allows('customer.force_delete', $role),
        ]);
    }

    public function delete($id): void
    {
        $this->changeState((int) $id, 'delete');
    }

    public function restore($id): void
    {
        $this->changeState((int) $id, 'restore');
    }

    public function forceDelete($id): void
    {
        $this->changeState((int) $id, 'force-delete');
    }

    private function changeState(int $id, string $action): void
    {
        if (!$this->validCsrf($this->app->request()->data->csrf_token ?? null)) {
            $this->app->response()->status(403);
            $this->app->response()->write('Votre session a expiré.');
            return;
        }

        $userId = (int) $this->session->get('user_id');
        if ($action === 'delete') {
            $done = $this->customer->softDelete($id, $userId);
            $message = $done ? 'Client déplacé dans la corbeille.' : 'Ce client est déjà supprimé ou introuvable.';
        } elseif ($action === 'restore') {
            $done = $this->customer->restore($id, $userId);
            $message = $done ? 'Client restauré.' : 'Ce client est déjà actif ou introuvable.';
        } else {
            $done = $this->customer->forceDelete($id, $userId);
            $message = $done
                ? 'Client supprimé définitivement.'
                : 'Suppression définitive refusée : ce client est lié à des commandes.';
        }
        $this->session->set('customer_flash', $message);
        $returnTo = $this->safeReturnTo((string) ($this->app->request()->data->return_to ?? '/customers?status=deleted'));
        $this->app->redirect($returnTo);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        return $token;
    }

    /** @param mixed $submitted */
    private function validCsrf($submitted): bool
    {
        $stored = $this->session->get('csrf_token');
        return is_string($submitted) && is_string($stored) && hash_equals($stored, $submitted);
    }

    private function safeReturnTo(string $url): string
    {
        if (strpos($url, '/customers') === 0 && strpos($url, '//') !== 0
            && strpos($url, "\r") === false && strpos($url, "\n") === false) {
            return $url;
        }
        return '/customers?status=deleted';
    }
}
