<?php
declare(strict_types=1);

namespace App\Models;

use App\Utils\SoftDeleteHelper;
use flight\ActiveRecord;
use PDO;

class Product extends ActiveRecord
{
    public const LOW_STOCK_THRESHOLD = 5;

    private PDO $db;
    private SoftDeleteHelper $softDelete;

    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'category' => [self::BELONGS_TO, Category::class, 'category_id'],
    ];

    public function __construct(PDO $databaseConnection, SoftDeleteHelper $softDelete)
    {
        $this->db = $databaseConnection;
        $this->softDelete = $softDelete;
        parent::__construct($databaseConnection, 'products');
    }

    /**
     * @param array{
     *   page?: int, per_page?: int, search?: string,
     *   category_id?: int, status?: string, sort?: string,
     *   direction?: string, low_stock?: bool
     * } $f
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int}
     */
    public function paginate(array $f = []): array
    {
        $page = max(1, (int) ($f['page'] ?? 1));
        $perPage = min(100, max(5, (int) ($f['per_page'] ?? 10)));
        $search = trim((string) ($f['search'] ?? ''));
        $categoryId = max(0, (int) ($f['category_id'] ?? 0));
        $status = (string) ($f['status'] ?? 'active');
        $sort = (string) ($f['sort'] ?? 'nom');
        $dir = strtoupper((string) ($f['direction'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $lowStockOnly = !empty($f['low_stock']);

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
        if ($lowStockOnly) {
            $filters[] = 'p.stock <= ' . self::LOW_STOCK_THRESHOLD;
        }
        if ($status === 'active') {
            $filters[] = 'p.deleted_at IS NULL';
        } elseif ($status === 'deleted') {
            $filters[] = 'p.deleted_at IS NOT NULL';
        }

        $where = $filters ? ' WHERE ' . implode(' AND ', $filters) : '';
        $joins = ' FROM products p INNER JOIN categories c ON c.id = p.category_id';

        $count = $this->db->prepare('SELECT COUNT(*)' . $joins . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $columns = ['nom' => 'p.nom', 'categorie' => 'c.nom', 'prix' => 'p.prix', 'stock' => 'p.stock'];
        $orderBy = $columns[$sort] ?? 'p.nom';

        $statement = $this->db->prepare(
            'SELECT p.id, p.nom, p.category_id, c.nom AS categorie, p.prix, p.stock, p.deleted_at'
            . $joins . $where
            . ' ORDER BY ' . $orderBy . ' ' . $dir . ', p.id ASC'
            . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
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

    /** @return array<int, array{id: int, nom: string, stock: int}> */
    public function lowStockProducts(int $threshold = self::LOW_STOCK_THRESHOLD): array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, stock FROM products WHERE deleted_at IS NULL AND stock <= :threshold ORDER BY stock, nom'
        );
        $statement->bindValue(':threshold', max(0, $threshold), PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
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

    /** @return array<string, mixed>|null */
    public function findDetail(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.id, p.category_id, p.nom, p.prix, p.stock, p.deleted_at,
                    c.nom AS categorie
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id'
        );
        $statement->execute([':id' => $id]);
        $product = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($product) ? $product : null;
    }

    public function updateDetails(int $id, string $name, int $categoryId, float $price, int $stock): bool
    {
        $statement = $this->db->prepare(
            'UPDATE products SET nom = :name, category_id = :category_id, prix = :price, stock = :stock
             WHERE id = :id AND deleted_at IS NULL'
        );
        return $statement->execute([
            ':name' => $name,
            ':category_id' => $categoryId,
            ':price' => $price,
            ':stock' => $stock,
            ':id' => $id,
        ]);
    }

    public function createProduct(string $name, int $categoryId, float $price, int $stock): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO products (category_id, nom, prix, stock)
             VALUES (:category_id, :name, :price, :stock)'
        );
        $statement->execute([
            ':category_id' => $categoryId,
            ':name' => $name,
            ':price' => $price,
            ':stock' => $stock,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function softDelete(int $id, int $userId): bool
    {
        return $this->softDelete->softDelete('products', $id, $userId, 'product');
    }

    public function restore(int $id, int $userId): bool
    {
        return $this->softDelete->restore('products', $id, $userId, 'product');
    }

    public function forceDelete(int $id, int $userId): bool
    {
        return $this->softDelete->forceDelete(
            'products',
            $id,
            $userId,
            'product.force_delete',
            'NOT EXISTS (SELECT 1 FROM order_lines WHERE product_id = :line_product_id)',
            [':line_product_id' => $id]
        );
    }
}
