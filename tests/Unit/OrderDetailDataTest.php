<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\Order;
use PDO;
use PHPUnit\Framework\TestCase;

class OrderDetailDataTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE customers (id INTEGER PRIMARY KEY, nom TEXT, email TEXT, telephone TEXT, adresse TEXT, deleted_at TEXT);
             CREATE TABLE categories (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE products (id INTEGER PRIMARY KEY, category_id INTEGER, nom TEXT);
             CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE statut (id INTEGER PRIMARY KEY, val TEXT);
             CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, user_id INTEGER, id_statut INTEGER,
                 date_commande TEXT, total NUMERIC, deleted_at TEXT);
             CREATE TABLE order_lines (id INTEGER PRIMARY KEY, order_id INTEGER, product_id INTEGER, quantite INTEGER, prix_unitaire NUMERIC);'
        );
        $this->db->exec("INSERT INTO customers VALUES (1, 'École Test', 'test@example.mg', '0340000000', 'Tana', NULL);
                         INSERT INTO categories VALUES (1, 'Papier');
                         INSERT INTO products VALUES (1, 1, 'Cahier');
                         INSERT INTO users VALUES (1, 'Employé');
                         INSERT INTO statut VALUES (1, 'en cours');
                         INSERT INTO orders VALUES (1, 1, 1, 1, '2026-12-01 10:00:00', 5000, NULL);
                         INSERT INTO order_lines VALUES (1, 1, 1, 2, 2500);");
    }

    public function testOrderDetailsLoadProductsAndCategoriesWithOneJoinedLineQuery(): void
    {
        $orderModel = new Order($this->db);

        $detail = $orderModel->findDetail(1);
        $lines = $orderModel->linesWithProducts(1);

        self::assertIsArray($detail);
        self::assertSame('École Test', $detail['client']);
        self::assertCount(1, $lines);
        self::assertSame('Cahier', $lines[0]['produit']);
        self::assertSame('Papier', $lines[0]['categorie']);
        self::assertSame(2, (int) $lines[0]['quantite']);
    }

    public function testCustomerOrderListCanBeScopedToTheSignedInEmployee(): void
    {
        $this->db->exec("INSERT INTO orders VALUES (2, 1, 2, 1, '2026-12-02 10:00:00', 1000, NULL);");
        $customerModel = new Customer($this->db);

        $orders = $customerModel->ordersForCustomer(1, 1);

        self::assertCount(1, $orders);
        self::assertSame(1, (int) $orders[0]['id']);
    }

    public function testMissingOrderIsReportedAsMissing(): void
    {
        self::assertNull((new Order($this->db))->findDetail(999));
    }
}
