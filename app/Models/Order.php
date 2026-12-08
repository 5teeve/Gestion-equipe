<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use DateTimeImmutable;
use PDO;


class Order extends ActiveRecord
{
    private PDO $db;

    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'lines' => [self::HAS_MANY, OrderLine::class, 'order_id'],
        'customer' => [self::BELONGS_TO, Customer::class, 'customer_id'],
        'status' => [self::BELONGS_TO, OrderStatus::class, 'id_statut'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'orders');
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(int $page, int $perPage, string $search, int $statusId, int $customerId, string $from, string $to, string $sort, string $direction, string $deleted): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(5, $perPage));
        $filters = [];
        $params = [];
        if ($search !== '') {
            $filters[] = '(CAST(o.id AS TEXT) LIKE :search OR c.nom LIKE :search OR c.email LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        if ($statusId > 0) {
            $filters[] = 'o.id_statut = :status_id';
            $params[':status_id'] = $statusId;
        }
        if ($customerId > 0) {
            $filters[] = 'o.customer_id = :customer_id';
            $params[':customer_id'] = $customerId;
        }
        if ($from !== '') {
            $filters[] = 'o.date_commande >= :date_from';
            $params[':date_from'] = $from . ' 00:00:00';
        }
        if ($to !== '') {
            $filters[] = 'o.date_commande < :date_to';
            $params[':date_to'] = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        }
        if ($deleted === 'active') {
            $filters[] = 'o.deleted_at IS NULL';
        } elseif ($deleted === 'deleted') {
            $filters[] = 'o.deleted_at IS NOT NULL';
        }

        $where = $filters ? ' WHERE ' . implode(' AND ', $filters) : '';
        $fromSql = ' FROM orders o INNER JOIN customers c ON c.id = o.customer_id'
            . ' INNER JOIN statut s ON s.id = o.id_statut';
        $count = $this->db->prepare('SELECT COUNT(*)' . $fromSql . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $columns = [
            'id' => 'o.id',
            'client' => 'c.nom',
            'date' => 'o.date_commande',
            'total' => 'o.total',
            'statut' => 's.val',
        ];
        $orderBy = $columns[$sort] ?? 'o.date_commande';
        $order = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $statement = $this->db->prepare(
            'SELECT o.id, o.customer_id, c.nom AS client, c.email AS client_email,'
            . ' o.date_commande, o.total, s.val AS statut, o.deleted_at'
            . $fromSql . $where . ' ORDER BY ' . $orderBy . ' ' . $order . ', o.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    /** @return array<int, array{id: int, val: string}> */
    public function statuses(): array
    {
        $statement = $this->db->query('SELECT id, val FROM statut ORDER BY id');
        return $statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function customers(): array
    {
        $statement = $this->db->query('SELECT id, nom FROM customers WHERE deleted_at IS NULL ORDER BY nom');
        return $statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|null */
    public function findDetail(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT o.id, o.customer_id, o.user_id, o.id_statut, o.date_commande, o.total, o.deleted_at,
                    c.nom AS client, c.email AS client_email, c.telephone AS client_telephone,
                    s.val AS statut, u.nom AS employe
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             INNER JOIN statut s ON s.id = o.id_statut
             INNER JOIN users u ON u.id = o.user_id
             WHERE o.id = :id'
        );
        $statement->execute([':id' => $id]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($order) ? $order : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function linesWithProducts(int $orderId): array
    {
        $statement = $this->db->prepare(
            'SELECT ol.id, ol.product_id, ol.quantite, ol.prix_unitaire,
                    p.nom AS produit, c.nom AS categorie
             FROM order_lines ol
             INNER JOIN products p ON p.id = ol.product_id
             INNER JOIN categories c ON c.id = p.category_id
             WHERE ol.order_id = :order_id
             ORDER BY ol.id'
        );
        $statement->execute([':order_id' => $orderId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function statusHistory(int $orderId): array
    {
        $statement = $this->db->prepare(
            'SELECT h.created_at, old_status.val AS ancien_statut,
                    new_status.val AS nouveau_statut, u.nom AS utilisateur
             FROM order_history h
             LEFT JOIN statut old_status ON old_status.id = h.ancien_statut_id
             INNER JOIN statut new_status ON new_status.id = h.nouveau_statut_id
             INNER JOIN users u ON u.id = h.user_id
             WHERE h.order_id = :order_id
             ORDER BY h.created_at DESC, h.id DESC'
        );
        $statement->execute([':order_id' => $orderId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<int, string> $allowedStatuses */
    public function changeStatus(int $orderId, int $userId, int $newStatusId, array $allowedStatuses): bool
    {
        if ($orderId < 1 || $userId < 1 || $newStatusId < 1) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $current = $this->db->prepare(
                'SELECT o.id_statut, s.val FROM orders o INNER JOIN statut s ON s.id = o.id_statut
                 WHERE o.id = :id AND o.deleted_at IS NULL'
            );
            $current->execute([':id' => $orderId]);
            $record = $current->fetch(PDO::FETCH_ASSOC);
            if (!is_array($record) || !in_array((string) $record['val'], $allowedStatuses, true)) {
                $this->db->rollBack();
                return false;
            }
            $valid = $this->db->prepare('SELECT val FROM statut WHERE id = :id');
            $valid->execute([':id' => $newStatusId]);
            if (!is_string($valid->fetchColumn())) {
                $this->db->rollBack();
                return false;
            }
            $update = $this->db->prepare('UPDATE orders SET id_statut = :status WHERE id = :id');
            $update->execute([':status' => $newStatusId, ':id' => $orderId]);
            if ((int) $record['id_statut'] !== $newStatusId) {
                $history = $this->db->prepare(
                    'INSERT INTO order_history (order_id, user_id, ancien_statut_id, nouveau_statut_id)
                     VALUES (:order_id, :user_id, :old_status, :new_status)'
                );
                $history->execute([
                    ':order_id' => $orderId,
                    ':user_id' => $userId,
                    ':old_status' => (int) $record['id_statut'],
                    ':new_status' => $newStatusId,
                ]);
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function softDelete(int $orderId, int $userId): bool
    {
        return $this->changeDeletedState($orderId, $userId, false);
    }

    public function restore(int $orderId, int $userId): bool
    {
        return $this->changeDeletedState($orderId, $userId, true);
    }

    public function forceDelete(int $orderId, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('DELETE FROM orders WHERE id = :id AND deleted_at IS NOT NULL');
            $statement->execute([':id' => $orderId]);
            if ($statement->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $this->logAction($userId, 'order.force_delete', 'orders#' . $orderId);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function changeDeletedState(int $orderId, int $userId, bool $restore): bool
    {
        $this->db->beginTransaction();
        try {
            $deletedAt = $restore ? 'NULL' : 'CURRENT_TIMESTAMP';
            $condition = $restore ? 'IS NOT NULL' : 'IS NULL';
            $statement = $this->db->prepare(
                'UPDATE orders SET deleted_at = ' . $deletedAt . ' WHERE id = :id AND deleted_at ' . $condition
            );
            $statement->execute([':id' => $orderId]);
            if ($statement->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $action = $restore ? 'order.restore' : 'order.delete';
            $this->logAction($userId, $action, 'orders#' . $orderId);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function logAction(int $userId, string $action, string $target): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO audit_log (user_id, action, cible) VALUES (:user_id, :action, :target)'
        );
        $statement->execute([':user_id' => $userId, ':action' => $action, ':target' => $target]);
    }
}
