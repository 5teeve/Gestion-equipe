<?php
declare(strict_types=1);

namespace App\Models;

use App\Utils\SoftDeleteHelper;
use flight\ActiveRecord;
use PDO;

class Customer extends ActiveRecord
{
    private PDO $db;
    private SoftDeleteHelper $softDelete;

    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'orders' => [self::HAS_MANY, Order::class, 'customer_id'],
    ];

    public function __construct(PDO $databaseConnection, SoftDeleteHelper $softDelete)
    {
        $this->db = $databaseConnection;
        $this->softDelete = $softDelete;
        parent::__construct($databaseConnection, 'customers');
    }

    /**
     * @param array{
     *   page?: int, per_page?: int, search?: string,
     *   status?: string, sort?: string, direction?: string
     * } $f
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int}
     */
    public function paginate(array $f = []): array
    {
        $page = max(1, (int) ($f['page'] ?? 1));
        $perPage = min(100, max(5, (int) ($f['per_page'] ?? 10)));
        $search = trim((string) ($f['search'] ?? ''));
        $status = (string) ($f['status'] ?? 'active');
        $sort = (string) ($f['sort'] ?? 'nom');
        $dir = strtoupper((string) ($f['direction'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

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

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $columns = ['nom' => 'nom', 'telephone' => 'telephone', 'email' => 'email', 'adresse' => 'adresse'];
        $orderBy = $columns[$sort] ?? 'nom';

        $statement = $this->db->prepare(
            'SELECT id, nom, telephone, email, adresse, deleted_at FROM customers' . $where
            . ' ORDER BY ' . $orderBy . ' ' . $dir . ', id ASC'
            . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
        ];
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

    public function softDelete(int $id, int $userId): bool
    {
        return $this->softDelete->softDelete('customers', $id, $userId, 'customer');
    }

    public function restore(int $id, int $userId): bool
    {
        return $this->softDelete->restore('customers', $id, $userId, 'customer');
    }

    public function forceDelete(int $id, int $userId): bool
    {
        return $this->softDelete->forceDelete(
            'customers',
            $id,
            $userId,
            'customer.force_delete',
            'NOT EXISTS (SELECT 1 FROM orders WHERE customer_id = :order_customer_id)',
            [':order_customer_id' => $id]
        );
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
