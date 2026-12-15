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

    /** @param array<string, mixed> $data
     *  @return array<string, string>
     */
    public static function valider(array $data): array
    {
        $erreurs = [];
        $customerId = filter_var($data['customer_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($customerId) || $customerId < 1) {
            $erreurs['customer_id'] = 'obligatoire';
        }

        if (array_key_exists('lines', $data)) {
            $lines = $data['lines'];
            if (!is_array($lines) || $lines === []) {
                $erreurs['lines'] = 'ajoutez au moins une ligne';
            }
        }

        $status = $data['statut'] ?? 'en cours';
        if (!is_string($status) || !in_array($status, ['en cours', 'payée', 'annulée'], true)) {
            $erreurs['statut'] = 'valeur non autorisée';
        }

        $date = $data['date_commande'] ?? null;
        if (!is_string($date)) {
            $erreurs['date_commande'] = 'format AAAA-MM-JJ attendu';
        } else {
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if ($parsedDate === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $parsedDate->format('Y-m-d') !== $date) {
                $erreurs['date_commande'] = 'format AAAA-MM-JJ attendu';
            }
        }

        return $erreurs;
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(int $page, int $perPage, string $search, int $statusId, int $customerId, string $from, string $to, string $sort, string $direction, string $deleted, ?string $overdueCutoff = null): array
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
        if ($overdueCutoff !== null) {
            $filters[] = "s.val = 'en cours' AND o.date_commande < :overdue_cutoff";
            $params[':overdue_cutoff'] = $overdueCutoff;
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

    /**
     * Liste complète des commandes actives (sans pagination), pour l'API v1.
     * Si $ownerId est fourni, ne retourne que les commandes saisies par cet utilisateur.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAll(?int $ownerId = null): array
    {
        $sql = 'SELECT o.id, o.customer_id, c.nom AS client, c.email AS client_email,'
            . ' o.date_commande, o.total, s.val AS statut'
            . ' FROM orders o INNER JOIN customers c ON c.id = o.customer_id'
            . ' INNER JOIN statut s ON s.id = o.id_statut'
            . ' WHERE o.deleted_at IS NULL';
        $params = [];
        if ($ownerId !== null) {
            $sql .= ' AND o.user_id = :owner_id';
            $params[':owner_id'] = $ownerId;
        }
        $statement = $this->db->prepare($sql . ' ORDER BY o.id');
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function overdueCount(string $cutoff): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*) FROM orders o INNER JOIN statut s ON s.id = o.id_statut
             WHERE o.deleted_at IS NULL AND s.val = 'en cours' AND o.date_commande < :cutoff"
        );
        $statement->execute([':cutoff' => $cutoff]);
        return (int) $statement->fetchColumn();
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

    /** @return array<int, array{id: int, nom: string, prix: float, stock: int}> */
    public function availableProducts(): array
    {
        $statement = $this->db->query(
            'SELECT id, nom, prix, stock FROM products WHERE deleted_at IS NULL ORDER BY nom'
        );
        return $statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int, array{product_id: int, quantity: int}> $lines
     * @return array{order_id?: int, errors?: array<string, string>}
     */
    public function createOrder(int $customerId, int $userId, string $date, array $lines): array
    {
        $errors = [];
        if ($customerId < 1 || $userId < 1 || $lines === []) {
            return ['errors' => ['form' => 'Vérifiez le client et ajoutez au moins une ligne.']];
        }

        $this->db->beginTransaction();
        try {
            $customerStatement = $this->db->prepare(
                'SELECT 1 FROM customers WHERE id = :id AND deleted_at IS NULL'
            );
            $customerStatement->execute([':id' => $customerId]);
            if ($customerStatement->fetchColumn() === false) {
                $errors['customer_id'] = 'Choisissez un client actif.';
            }

            $statusStatement = $this->db->prepare("SELECT id FROM statut WHERE val = 'en cours'");
            $statusStatement->execute();
            $statusId = $statusStatement->fetchColumn();
            if ($statusId === false) {
                $errors['form'] = 'Le statut « en cours » est introuvable.';
            }

            $productIds = array_values(array_unique(array_map(static function (array $line): int {
                return $line['product_id'];
            }, $lines)));
            $placeholders = implode(', ', array_fill(0, count($productIds), '?'));
            $productsStatement = $this->db->prepare(
                'SELECT id, nom, prix, stock FROM products WHERE deleted_at IS NULL AND id IN (' . $placeholders . ')'
            );
            $productsStatement->execute($productIds);
            $products = [];
            foreach ($productsStatement->fetchAll(PDO::FETCH_ASSOC) as $product) {
                $products[(int) $product['id']] = $product;
            }

            $requestedByProduct = [];
            foreach ($lines as $index => $line) {
                $product = $products[$line['product_id']] ?? null;
                if (!is_array($product)) {
                    $errors['lines.' . $index . '.product_id'] = 'Choisissez un produit actif.';
                    continue;
                }
                $requestedByProduct[$line['product_id']] = ($requestedByProduct[$line['product_id']] ?? 0) + $line['quantity'];
                if ($requestedByProduct[$line['product_id']] > (int) $product['stock']) {
                    $available = (int) $product['stock'];
                    $requested = $requestedByProduct[$line['product_id']];
                    $errors['lines.' . $index . '.quantity'] = 'Stock insuffisant : ' . $available
                        . ' unité(s) disponible(s), ' . $requested . ' demandée(s) au total.';
                }
            }

            if ($errors) {
                $this->db->rollBack();
                return ['errors' => $errors];
            }

            $total = 0.0;
            foreach ($lines as $line) {
                $unitPrice = round((float) $products[$line['product_id']]['prix'], 2);
                $total += round($unitPrice * $line['quantity'], 2);
            }
            $total = round($total, 2);

            $orderStatement = $this->db->prepare(
                'INSERT INTO orders (customer_id, user_id, id_statut, date_commande, total)
                 VALUES (:customer_id, :user_id, :status_id, :order_date, :total)'
            );
            $orderStatement->execute([
                ':customer_id' => $customerId,
                ':user_id' => $userId,
                ':status_id' => (int) $statusId,
                ':order_date' => $date,
                ':total' => $total,
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $lineStatement = $this->db->prepare(
                'INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire)
                 VALUES (:order_id, :product_id, :quantity, :unit_price)'
            );
            foreach ($lines as $line) {
                $lineStatement->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $line['product_id'],
                    ':quantity' => $line['quantity'],
                    ':unit_price' => round((float) $products[$line['product_id']]['prix'], 2),
                ]);
            }

            $historyStatement = $this->db->prepare(
                'INSERT INTO order_history (order_id, user_id, ancien_statut_id, nouveau_statut_id)
                 VALUES (:order_id, :user_id, NULL, :status_id)'
            );
            $historyStatement->execute([
                ':order_id' => $orderId,
                ':user_id' => $userId,
                ':status_id' => (int) $statusId,
            ]);

            $this->db->commit();
            return ['order_id' => $orderId];
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function updateOrder(int $orderId, int $customerId, string $date): bool
    {
        if ($orderId < 1 || $customerId < 1) {
            return false;
        }

        $statement = $this->db->prepare(
            'UPDATE orders
             SET customer_id = :customer_id, date_commande = :date_commande
             WHERE id = :id AND deleted_at IS NULL
               AND EXISTS (
                   SELECT 1 FROM customers
                   WHERE id = :active_customer_id AND deleted_at IS NULL
               )'
        );
        $statement->execute([
            ':customer_id' => $customerId,
            ':active_customer_id' => $customerId,
            ':date_commande' => $date,
            ':id' => $orderId,
        ]);

        return $statement->rowCount() === 1;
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
            $newStatus = $valid->fetchColumn();
            if (!is_string($newStatus) || !in_array($newStatus, $allowedStatuses, true)) {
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
