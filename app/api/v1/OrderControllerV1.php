<?php
declare(strict_types=1);

namespace App\api\v1;

use App\api\Reponse;
use App\Models\Order;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;

/**
 * API v1 des commandes (parties 2 à 4 du TP).
 * Aucun SQL ici : tout passe par le modèle Order, partagé avec les pages web.
 * L'authentification et le contrôle des droits sont faits par les middlewares du groupe /api/v1.
 */
class OrderControllerV1
{
    private Engine $app;
    private Order $order;
    private Reponse $reponse;
    private Session $session;
    private RoleAuthorization $authorization;

    public function __construct(
        Engine $app,
        Order $order,
        Reponse $reponse,
        Session $session,
        RoleAuthorization $authorization
    ) {
        $this->app = $app;
        $this->order = $order;
        $this->reponse = $reponse;
        $this->session = $session;
        $this->authorization = $authorization;
    }

    /** GET /api/v1/orders */
    public function lister(): void
    {
        $role = (string) $this->session->get('role');
        // Un utilisateur ne voit que ses commandes ; gestionnaire et administrateur voient tout.
        $ownerId = $this->authorization->allows('order.view_all', $role)
            ? null
            : (int) $this->session->get('user_id');

        $this->reponse->ok($this->order->listAll($ownerId));
    }

    /**
     * GET /api/v1/orders/@id
     *
     * @param mixed $id
     */
    public function lire($id): void
    {
        $id = (int) $id;
        $commande = $this->order->findDetail($id);
        if ($commande === null) {
            $this->reponse->erreur('Commande introuvable.', 404);
            return;
        }

        $commande['lignes'] = $this->order->linesWithProducts($id);
        $this->reponse->ok($commande);
    }

    /** POST /api/v1/commandes */
    public function creer(): void
    {
        $body = $this->lireJson();
        if ($body === null) {
            $this->reponse->erreur('Corps JSON invalide ou commande mal formée.', 400);
            return;
        }

        $errors = Order::valider($body);
        if ($errors) {
            $this->reponse->erreur($this->messageErreurs($errors), 400);
            return;
        }

        $data = $this->normaliserCorps($body, true);
        if ($data === null) {
            $this->reponse->erreur('Lignes de commande invalides.', 400);
            return;
        }

        $result = $this->order->createOrder(
            $data['customer_id'],
            (int) $this->session->get('user_id'),
            $data['date_commande'],
            $data['lines'] ?? []
        );
        if (isset($result['errors'])) {
            $this->reponse->erreur(implode(' ', array_values($result['errors'])), 400);
            return;
        }

        $id = (int) ($result['order_id'] ?? 0);
        $this->reponse->cree(['id' => $id], '/api/v1/commandes/' . $id);
    }

    /** @param mixed $id */
    public function modifier($id): void
    {
        $id = (int) $id;
        $existing = $id > 0 ? $this->order->findDetail($id) : null;
        if ($existing === null || $existing['deleted_at'] !== null) {
            $this->reponse->erreur('Commande introuvable.', 404);
            return;
        }

        $body = $this->lireJson();
        if ($body === null) {
            $this->reponse->erreur('Corps JSON invalide ou commande mal formée.', 400);
            return;
        }

        $errors = Order::valider($body);
        if ($errors) {
            $this->reponse->erreur($this->messageErreurs($errors), 400);
            return;
        }

        $data = $this->normaliserCorps($body, false);
        if ($data === null) {
            $this->reponse->erreur('Commande mal formée.', 400);
            return;
        }

        if (!$this->order->updateOrder($id, $data['customer_id'], $data['date_commande'])) {
            $this->reponse->erreur('Le client choisi est invalide ou la commande ne peut plus être modifiée.', 400);
            return;
        }

        $commande = $this->order->findDetail($id);
        if ($commande === null) {
            $this->reponse->erreur('Commande introuvable.', 404);
            return;
        }
        $this->reponse->ok($commande);
    }

    /** @param mixed $id */
    public function supprimer($id): void
    {
        $id = (int) $id;
        if ($id < 1 || !$this->order->softDelete($id, (int) $this->session->get('user_id'))) {
            $this->reponse->erreur('Commande introuvable.', 404);
            return;
        }

        $this->reponse->sansContenu();
    }

    /** @return array<string, mixed>|null */
    private function lireJson(): ?array
    {
        $body = json_decode($this->app->request()->getBody(), true);
        return is_array($body) ? $body : null;
    }

    /**
     * @param array<string, mixed> $body
     * @return array{customer_id: int, date_commande: string, lines?: array<int, array{product_id: int, quantity: int}>}|null
     */
    private function normaliserCorps(array $body, bool $avecLignes): ?array
    {
        $customerId = filter_var($body['customer_id'] ?? null, FILTER_VALIDATE_INT);
        $date = $body['date_commande'] ?? null;
        if (!is_int($customerId) || !is_string($date)) {
            return null;
        }

        $commande = [
            'customer_id' => $customerId,
            'date_commande' => $date . ' 00:00:00',
        ];
        if (!$avecLignes) {
            return $commande;
        }

        $rawLines = $body['lines'] ?? null;
        if (!is_array($rawLines) || $rawLines === [] || count($rawLines) > 30) {
            return null;
        }

        $lines = [];
        foreach ($rawLines as $line) {
            if (!is_array($line)) {
                return null;
            }
            $productId = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($line['quantity'] ?? null, FILTER_VALIDATE_INT);
            if (!is_int($productId) || $productId < 1 || !is_int($quantity) || $quantity < 1) {
                return null;
            }
            $lines[] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        $commande['lines'] = $lines;
        return $commande;
    }

    /** @param array<string, string> $errors */
    private function messageErreurs(array $errors): string
    {
        $messages = [];
        foreach ($errors as $field => $message) {
            $messages[] = $field . ' : ' . $message;
        }
        return implode('; ', $messages);
    }
}
