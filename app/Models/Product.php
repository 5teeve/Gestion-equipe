<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class Product extends ActiveRecord
{
    private PDO $db;

    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'category' => [self::BELONGS_TO, Category::class, 'category_id'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'products');
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(int $page, int $perPage, string $search, int $categoryId, string $status, string $sort, string $direction): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(5, $perPage));
        $filters = [];
        $params = [];
        if ($search !== '') {
            $filters[] = '(p.nom LIKE :search OR c.nom LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        if ($categoryId > 0) {
            $filters[] = 'p.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }
        if ($status === 'active') {
            $filters[] = 'p.deleted_at IS NULL';
        } elseif ($status === 'deleted') {
            $filters[] = 'p.deleted_at IS NOT NULL';
        }
        $where = $filters ? ' WHERE ' . implode(' AND ', $filters) : '';
        $from = ' FROM products p INNER JOIN categories c ON c.id = p.category_id';
        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $columns = ['nom' => 'p.nom', 'categorie' => 'c.nom', 'prix' => 'p.prix', 'stock' => 'p.stock'];
        $orderBy = $columns[$sort] ?? 'p.nom';
        $order = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $statement = $this->db->prepare(
            'SELECT p.id, p.nom, p.category_id, c.nom AS categorie, p.prix, p.stock, p.deleted_at'
            . $from . $where . ' ORDER BY ' . $orderBy . ' ' . $order . ', p.id ASC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function categories(): array
    {
        $statement = $this->db->query('SELECT id, nom FROM categories ORDER BY nom');
        if ($statement === false) {
            return [];
        }
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
