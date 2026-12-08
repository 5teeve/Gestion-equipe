<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class Customer extends ActiveRecord
{
    private PDO $db;

    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'orders' => [self::HAS_MANY, Order::class, 'customer_id'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'customers');
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(int $page, int $perPage, string $search, string $status, string $sort, string $direction): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(5, $perPage));
        $filters = [];
        $params = [];
        if ($search !== '') {
            $filters[] = '(nom LIKE :search OR telephone LIKE :search OR email LIKE :search OR adresse LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        if ($status === 'active') {
            $filters[] = 'deleted_at IS NULL';
        } elseif ($status === 'deleted') {
            $filters[] = 'deleted_at IS NOT NULL';
        }
        $where = $filters ? ' WHERE ' . implode(' AND ', $filters) : '';
        $count = $this->db->prepare('SELECT COUNT(*) FROM customers' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $columns = ['nom' => 'nom', 'telephone' => 'telephone', 'email' => 'email', 'adresse' => 'adresse'];
        $orderBy = $columns[$sort] ?? 'nom';
        $order = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $statement = $this->db->prepare(
            'SELECT id, nom, telephone, email, adresse, deleted_at FROM customers' . $where
            . ' ORDER BY ' . $orderBy . ' ' . $order . ', id ASC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    /** @return array<string, mixed>|null */
    public function findDetail(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, telephone, email, adresse, deleted_at FROM customers WHERE id = :id'
        );
        $statement->execute([':id' => $id]);
        $customer = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($customer) ? $customer : null;
    }

    /** @param array{nom: string, telephone: ?string, email: ?string, adresse: ?string} $values */
    public function createCustomer(array $values): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO customers (nom, telephone, email, adresse)
             VALUES (:nom, :telephone, :email, :adresse)'
        );
        $statement->execute([
            ':nom' => $values['nom'],
            ':telephone' => $values['telephone'],
            ':email' => $values['email'],
            ':adresse' => $values['adresse'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** @param array{nom: string, telephone: ?string, email: ?string, adresse: ?string} $values */
    public function updateCustomer(int $id, array $values): bool
    {
        $statement = $this->db->prepare(
            'UPDATE customers SET nom = :nom, telephone = :telephone, email = :email, adresse = :adresse
             WHERE id = :id AND deleted_at IS NULL'
        );
        return $statement->execute([
            ':nom' => $values['nom'],
            ':telephone' => $values['telephone'],
            ':email' => $values['email'],
            ':adresse' => $values['adresse'],
            ':id' => $id,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function ordersForCustomer(int $customerId, ?int $userId = null): array
    {
        $sql = 'SELECT o.id, o.date_commande, o.total, o.deleted_at, s.val AS statut,
                       (SELECT COUNT(*) FROM order_lines ol WHERE ol.order_id = o.id) AS lignes
                FROM orders o
                INNER JOIN statut s ON s.id = o.id_statut
                WHERE o.customer_id = :customer_id AND o.deleted_at IS NULL';
        $params = [':customer_id' => $customerId];
        if ($userId !== null) {
            $sql .= ' AND o.user_id = :user_id';
            $params[':user_id'] = $userId;
        }
        $sql .= ' ORDER BY o.date_commande DESC, o.id DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
