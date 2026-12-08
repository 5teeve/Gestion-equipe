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
}
