<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Product;
use PDO;
use PHPUnit\Framework\TestCase;

class ProductDetailDataTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE categories (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE products (id INTEGER PRIMARY KEY, category_id INTEGER, nom TEXT, prix NUMERIC,
                 stock INTEGER, deleted_at TEXT);
             CREATE TABLE audit_log (id INTEGER PRIMARY KEY, user_id INTEGER, action TEXT, cible TEXT,
                 created_at TEXT DEFAULT CURRENT_TIMESTAMP);
             INSERT INTO categories VALUES (1, "Papier");
             INSERT INTO products VALUES (1, 1, "Cahier", 2500, 12, NULL);'
        );
    }

    public function testProductDetailsIncludeItsCategoryPriceAndStock(): void
    {
        $product = (new Product($this->db))->findDetail(1);

        self::assertIsArray($product);
        self::assertSame('Papier', $product['categorie']);
        self::assertSame(2500.0, (float) $product['prix']);
        self::assertSame(12, (int) $product['stock']);
    }

    public function testMissingProductReturnsNull(): void
    {
        self::assertNull((new Product($this->db))->findDetail(999));
    }

    public function testCreateProductStoresCategoryNamePriceAndStock(): void
    {
        $model = new Product($this->db);

        $id = $model->createProduct('Papier quadrillé', 1, 4500, 24);
        $product = $model->findDetail($id);

        self::assertIsArray($product);
        self::assertSame('Papier quadrillé', $product['nom']);
        self::assertSame(1, (int) $product['category_id']);
        self::assertSame(4500.0, (float) $product['prix']);
        self::assertSame(24, (int) $product['stock']);
    }

    public function testManagerActionsUpdateAndSoftDeleteProductWithAuditLog(): void
    {
        $product = new Product($this->db);

        self::assertTrue($product->updateDetails(1, 'Cahier grand format', 1, 3200, 8));
        $updated = $product->findDetail(1);
        self::assertIsArray($updated);
        self::assertSame('Cahier grand format', $updated['nom']);
        self::assertTrue($product->softDelete(1, 3));
        self::assertSame('product.delete', $this->fetchColumn('SELECT action FROM audit_log'));
        $deleted = $product->findDetail(1);
        self::assertIsArray($deleted);
        self::assertNotFalse($deleted['deleted_at']);
    }

    /** @return mixed */
    private function fetchColumn(string $sql)
    {
        $statement = $this->db->query($sql);
        return $statement === false ? false : $statement->fetchColumn();
    }
}
