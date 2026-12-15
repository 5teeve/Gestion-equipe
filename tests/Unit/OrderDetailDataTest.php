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
             CREATE TABLE products (id INTEGER PRIMARY KEY, category_id INTEGER, nom TEXT, prix NUMERIC, stock INTEGER, deleted_at TEXT);
             CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE statut (id INTEGER PRIMARY KEY, val TEXT);
             CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, user_id INTEGER, id_statut INTEGER,
                 date_commande TEXT, total NUMERIC, deleted_at TEXT);
             CREATE TABLE order_lines (id INTEGER PRIMARY KEY, order_id INTEGER, product_id INTEGER, quantite INTEGER, prix_unitaire NUMERIC);
             CREATE TABLE order_history (id INTEGER PRIMARY KEY, order_id INTEGER, user_id INTEGER,
                 ancien_statut_id INTEGER, nouveau_statut_id INTEGER, created_at TEXT);
             CREATE TABLE audit_log (id INTEGER PRIMARY KEY, user_id INTEGER, action TEXT, cible TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);'
        );
        $this->db->exec("INSERT INTO customers VALUES (1, 'École Test', 'test@example.mg', '0340000000', 'Tana', NULL);
                         INSERT INTO categories VALUES (1, 'Papier');
                         INSERT INTO products VALUES (1, 1, 'Cahier', 2500, 5, NULL);
                         INSERT INTO products VALUES (2, 1, 'Classeur', 3500, 10, NULL);
                         INSERT INTO users VALUES (1, 'Employé');
                         INSERT INTO statut VALUES (1, 'en cours');
                         INSERT INTO statut VALUES (2, 'payée');
                         INSERT INTO statut VALUES (3, 'annulée');
                         INSERT INTO orders VALUES (1, 1, 1, 1, '2026-12-01 10:00:00', 5000, NULL);
                         INSERT INTO order_lines VALUES (1, 1, 1, 2, 2500);
                         INSERT INTO order_history VALUES (1, 1, 1, NULL, 1, CURRENT_TIMESTAMP);");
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
        self::assertSame(5000.0, (float) $detail['total']);
        $history = $orderModel->statusHistory(1);
        self::assertCount(1, $history);
        self::assertSame('en cours', $history[0]['nouveau_statut']);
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

    public function testOrderValidationAcceptsExistingOrderFields(): void
    {
        self::assertSame([], Order::valider([
            'customer_id' => '1',
            'lines' => [['product_id' => '1', 'quantity' => '2']],
            'date_commande' => '2026-12-15',
        ]));
    }

    public function testOrderValidationReportsMissingAndInvalidFields(): void
    {
        $errors = Order::valider([
            'customer_id' => '',
            'lines' => [],
            'statut' => 'inconnu',
            'date_commande' => '15-12-2026',
        ]);

        self::assertSame('obligatoire', $errors['customer_id']);
        self::assertSame('ajoutez au moins une ligne', $errors['lines']);
        self::assertSame('valeur non autorisée', $errors['statut']);
        self::assertSame('format AAAA-MM-JJ attendu', $errors['date_commande']);
    }

    public function testCreateOrderStoresMultipleLinesAndCalculatesTotalOnServer(): void
    {
        $orderModel = new Order($this->db);

        $result = $orderModel->createOrder(1, 1, '2026-12-08 00:00:00', [
            ['product_id' => 1, 'quantity' => 2],
            ['product_id' => 2, 'quantity' => 3],
        ]);

        if (!isset($result['order_id'])) {
            self::fail('The order should have been created.');
        }
        $orderId = $result['order_id'];
        $detail = $orderModel->findDetail($orderId);
        self::assertIsArray($detail);
        self::assertSame(15500.0, (float) $detail['total']);
        self::assertSame('en cours', $detail['statut']);
        self::assertSame('2026-12-08 00:00:00', $detail['date_commande']);
        self::assertCount(2, $orderModel->linesWithProducts($orderId));
        $history = $orderModel->statusHistory($orderId);
        self::assertCount(1, $history);
        self::assertNull($history[0]['ancien_statut']);
        self::assertSame('en cours', $history[0]['nouveau_statut']);
    }

    public function testUpdateOrderChangesCustomerAndDateWithoutChangingLinesOrTotal(): void
    {
        $this->db->exec("INSERT INTO customers VALUES (2, 'Client B', 'b@example.mg', '0340000001', 'Tana', NULL);");
        $updated = (new Order($this->db))->updateOrder(1, 2, '2026-12-15 00:00:00');

        self::assertTrue($updated);
        self::assertSame('Client B', $this->fetchColumn(
            'SELECT c.nom FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.id = 1'
        ));
        self::assertSame('2026-12-15 00:00:00', $this->fetchColumn('SELECT date_commande FROM orders WHERE id = 1'));
        self::assertSame(5000.0, (float) $this->fetchColumn('SELECT total FROM orders WHERE id = 1'));
        self::assertSame(1, (int) $this->fetchColumn('SELECT product_id FROM order_lines WHERE order_id = 1'));
        self::assertSame(2, (int) $this->fetchColumn('SELECT quantite FROM order_lines WHERE order_id = 1'));
    }

    public function testOrderCreationRejectsCombinedQuantitiesAboveAvailableStock(): void
    {
        $orderModel = new Order($this->db);

        $result = $orderModel->createOrder(1, 1, '2026-12-08 00:00:00', [
            ['product_id' => 1, 'quantity' => 3],
            ['product_id' => 1, 'quantity' => 3],
        ]);

        $errors = $result['errors'] ?? [];
        self::assertArrayHasKey('lines.1.quantity', $errors);
        self::assertSame(1, (int) $this->fetchColumn('SELECT COUNT(*) FROM orders'));
        self::assertSame(5, (int) $this->fetchColumn('SELECT stock FROM products WHERE id = 1'));
    }

    public function testChangingStatusAddsAnAuditEntryToTheHistory(): void
    {
        $order = new Order($this->db);

        self::assertTrue($order->changeStatus(1, 1, 2, ['en cours', 'payée', 'annulée']));
        $history = $order->statusHistory(1);

        self::assertCount(2, $history);
        self::assertContains('payée', array_column($history, 'nouveau_statut'));
    }

    public function testUserCannotMarkAnOrderAsPaid(): void
    {
        $order = new Order($this->db);

        self::assertFalse($order->changeStatus(1, 1, 2, ['en cours']));
        self::assertSame(1, (int) $this->fetchColumn('SELECT id_statut FROM orders WHERE id = 1'));
        self::assertSame(1, (int) $this->fetchColumn('SELECT COUNT(*) FROM order_history'));
    }

    public function testStatusChangeIsBlockedWhenCurrentStatusIsNotEditable(): void
    {
        $order = new Order($this->db);
        $this->db->exec('UPDATE orders SET id_statut = 2 WHERE id = 1');

        self::assertFalse($order->changeStatus(1, 1, 3, ['en cours']));
        self::assertSame(2, (int) $this->fetchColumn('SELECT id_statut FROM orders WHERE id = 1'));
    }

    public function testDeleteMovesOrderToTrashAndWritesAuditLog(): void
    {
        $order = new Order($this->db);

        self::assertTrue($order->softDelete(1, 1));
        self::assertNotFalse($this->fetchColumn('SELECT deleted_at FROM orders WHERE id = 1'));
        self::assertSame('order.delete', $this->fetchColumn('SELECT action FROM audit_log'));
    }

    /** @return mixed */
    private function fetchColumn(string $sql)
    {
        $statement = $this->db->query($sql);
        return $statement === false ? false : $statement->fetchColumn();
    }
}
