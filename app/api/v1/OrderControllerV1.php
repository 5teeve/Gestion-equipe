<?php
declare(strict_types=1);

namespace App\api\v1;

use App\api\Reponse;
use App\Models\Order;
use App\Utils\RoleAuthorization;
use flight\Session;

/**
 * API v1 des commandes : lecture seule (parties 2 et 3 du TP).
 * Aucun SQL ici : tout passe par le modèle Order, partagé avec les pages web.
 * L'authentification et le contrôle des droits sont faits par les middlewares du groupe /api/v1.
 */
class OrderControllerV1
{
    private Order $order;
    private Reponse $reponse;
    private Session $session;
    private RoleAuthorization $authorization;

    public function __construct(Order $order, Reponse $reponse, Session $session, RoleAuthorization $authorization)
    {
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
}
