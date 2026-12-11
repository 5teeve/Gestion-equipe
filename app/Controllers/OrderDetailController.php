<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Order;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;
use PDO;

class OrderDetailController
{
    private Engine $app;
    private Order $order;
    private RoleAuthorization $authorization;
    private Session $session;
    private PDO $db;

    public function __construct(Engine $app, Order $order, RoleAuthorization $authorization, Session $session, PDO $db)
    {
        $this->app = $app;
        $this->order = $order;
        $this->authorization = $authorization;
        $this->session = $session;
        $this->db = $db;
    }

    public function show($id): void
    {
        $id = (int) $id;
        $order = $this->order->findDetail($id);
        if ($order === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        // One joined query loads all lines and product/category information.
        $lines = $this->order->linesWithProducts($id);
        $history = $this->order->statusHistory($id);
        $role = (string) $this->session->get('role');
        $transitions = $this->statusTransitionsForRole($role);
        $currentStatus = (string) $order['statut'];
        $visibleStatuses = array_merge([$currentStatus], $transitions[$currentStatus] ?? []);
        $statuses = array_values(array_filter(
            $this->order->statuses(),
            static function (array $status) use ($visibleStatuses): bool {
                return in_array((string) $status['val'], $visibleStatuses, true);
            }
        ));
        $returnTo = $this->safeReturnTo((string) ($this->app->request()->query->return ?? '/orders'));

        $this->app->render('orders/show.php', [
            'order' => $order,
            'lines' => $lines,
            'history' => $history,
            'statuses' => $statuses,
            'can_update' => $this->authorization->canAccessOrder(
                $this->db, $id, (int) $this->session->get('user_id'), $role, 'update'
            ),
            'can_delete' => $order['deleted_at'] === null && $this->authorization->allows('order.delete', $role),
            'can_restore' => $order['deleted_at'] !== null && $this->authorization->allows('order.restore', $role),
            'can_force_delete' => $order['deleted_at'] !== null && $this->authorization->allows('order.force_delete', $role),
            'csrf_token' => $this->csrfToken(),
            'flash' => (string) ($this->session->get('order_flash') ?? ''),
            'return_to' => $returnTo,
        ]);
        $this->session->delete('order_flash');
    }

    /** @param mixed $id */
    public function update($id): void
    {
        $id = (int) $id;
        if (!$this->validCsrf($this->app->request()->data->csrf_token ?? null)) {
            $this->app->response()->status(403);
            $this->app->response()->write('Votre session a expiré.');
            return;
        }
        $order = $this->order->findDetail($id);
        if ($order === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $newStatus = (int) ($this->app->request()->data->id_statut ?? 0);
        $role = (string) $this->session->get('role');
        $updated = $this->order->changeStatus(
            $id,
            (int) $this->session->get('user_id'),
            $newStatus,
            $this->statusTransitionsForRole($role)
        );
        $this->session->set('order_flash', $updated ? 'Statut de la commande mis à jour.' : 'Le statut n’a pas pu être modifié.');
        $returnTo = $this->safeReturnTo((string) ($this->app->request()->data->return_to ?? '/orders'));
        $this->app->redirect('/orders/' . $id . '?return=' . rawurlencode($returnTo));
    }

    /** @return array<string, array<int, string>> */
    private function statusTransitionsForRole(string $role): array
    {
        if ($role === RoleAuthorization::USER) {
            return ['en cours' => ['annulée']];
        }

        if ($this->authorization->allows('order.manage_all', $role)) {
            return ['en cours' => ['payée', 'annulée']];
        }

        return [];
    }

    /** @param mixed $id */
    public function delete($id): void
    {
        $id = (int) $id;
        if (!$this->validCsrf($this->app->request()->data->csrf_token ?? null)) {
            $this->app->response()->status(403);
            $this->app->response()->write('Votre session a expiré.');
            return;
        }
        if ($this->order->findDetail($id) === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $deleted = $this->order->softDelete($id, (int) $this->session->get('user_id'));
        $this->session->set('order_flash', $deleted ? 'Commande déplacée dans la corbeille.' : 'La commande n’a pas pu être supprimée.');
        $this->app->redirect($this->safeReturnTo((string) ($this->app->request()->data->return_to ?? '/orders')));
    }

    /** @param mixed $id */
    public function restore($id): void
    {
        $this->changeState((int) $id, 'restore');
    }

    /** @param mixed $id */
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
        if ($action === 'restore') {
            $done = $this->order->restore($id, $userId);
            $message = $done ? 'Commande restaurée.' : 'Cette commande est déjà active ou introuvable.';
        } else {
            $done = $this->order->forceDelete($id, $userId);
            $message = $done ? 'Commande supprimée définitivement.' : 'La commande doit être dans la corbeille avant suppression.';
        }
        $this->session->set('order_flash', $message);
        $returnTo = $this->safeReturnTo((string) ($this->app->request()->data->return_to ?? '/orders?deleted=deleted'));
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
        if ((strpos($url, '/orders') === 0 || strpos($url, '/customers') === 0)
            && strpos($url, '//') !== 0 && strpos($url, "\r") === false && strpos($url, "\n") === false) {
            return $url;
        }
        return '/orders';
    }

}
