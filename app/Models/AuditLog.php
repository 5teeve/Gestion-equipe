<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class AuditLog extends ActiveRecord
{
    /** @var PDO */
    private $db;

    public function __construct(PDO $databaseConnection)
    {
        parent::__construct($databaseConnection, 'audit_log');
        $this->db = $databaseConnection;
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(
        int $page,
        int $perPage,
        string $action = '',
        ?int $userId = null,
        string $dateFrom = '',
        string $dateToExclusive = ''
    ): array {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $filters = [];
        $params = [];

        if ($action !== '') {
            $filters[] = 'l.action = :action';
            $params[':action'] = $action;
        }
        if ($userId !== null && $userId > 0) {
            $filters[] = 'l.user_id = :user_id';
            $params[':user_id'] = $userId;
        }
        if ($dateFrom !== '') {
            $filters[] = 'l.created_at >= :date_from';
            $params[':date_from'] = $dateFrom . ' 00:00:00';
        }
        if ($dateToExclusive !== '') {
            $filters[] = 'l.created_at < :date_to';
            $params[':date_to'] = $dateToExclusive . ' 00:00:00';
        }

        $where = $filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters);
        $count = $this->db->prepare('SELECT COUNT(*) FROM audit_log l' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT l.id, l.user_id, l.action, l.cible, l.created_at, u.nom AS utilisateur, u.email AS email_utilisateur
             FROM audit_log l
             LEFT JOIN users u ON u.id = l.user_id' . $where . '
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        /** @var array<int, array<string, mixed>> $items */
        $items = $statement->fetchAll(PDO::FETCH_ASSOC);
        return ['items' => $items, 'total' => $total];
    }

    /** @return array<int, string> */
    public function actions(): array
    {
        $statement = $this->db->query('SELECT DISTINCT action FROM audit_log ORDER BY action');
        if ($statement === false) {
            return [];
        }

        /** @var array<int, string> $actions */
        $actions = $statement->fetchAll(PDO::FETCH_COLUMN);
        return $actions;
    }

    /** @return array<int, array{id: int, nom: string, email: string}> */
    public function users(): array
    {
        $statement = $this->db->query('SELECT id, nom, email FROM users ORDER BY nom, id');
        if ($statement === false) {
            return [];
        }

        /** @var array<int, array{id: int, nom: string, email: string}> $users */
        $users = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $users;
    }
}
