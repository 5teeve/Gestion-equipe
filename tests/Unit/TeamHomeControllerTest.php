<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\TeamHomeController;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class TeamHomeControllerTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL,
                pending_email TEXT NULL,
                email_verified_at TEXT NULL,
                mdp TEXT NOT NULL,
                role TEXT NOT NULL,
                disabled_at TEXT NULL
             );
             CREATE TABLE customers (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                created_at TEXT NOT NULL,
                deleted_at TEXT NULL
             );
             CREATE TABLE categories (id INTEGER PRIMARY KEY, nom TEXT NOT NULL);
             CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                category_id INTEGER NOT NULL,
                nom TEXT NOT NULL,
                prix REAL NOT NULL,
                stock INTEGER NOT NULL,
                deleted_at TEXT NULL
             );
             CREATE TABLE statut (id INTEGER PRIMARY KEY, val TEXT NOT NULL);
             CREATE TABLE orders (
                id INTEGER PRIMARY KEY,
                customer_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                id_statut INTEGER NOT NULL,
                date_commande TEXT NOT NULL,
                total REAL NOT NULL,
                deleted_at TEXT NULL
             );
             INSERT INTO users VALUES (1, "Admin", "admin@equipe.mg", NULL, "2026-12-01 00:00:00", "hash", "administrateur", NULL);
             INSERT INTO statut VALUES (1, "en cours"), (2, "payée");
             INSERT INTO categories VALUES (1, "Papier");
             INSERT INTO products VALUES (1, 1, "Rame A4", 18000, 3, NULL);'
        );

        $today = new DateTimeImmutable('today');
        $yearStart = $today->modify('first day of january')->format('Y-m-d');
        $lastMonth = $today->modify('first day of -1 month');
        $orderDate = $lastMonth->format('Y') === $today->format('Y')
            ? $lastMonth->format('Y-m-d') . ' 10:00:00'
            : $yearStart . ' 10:00:00';

        $stmtCust = $this->db->prepare('INSERT INTO customers (id, nom, created_at, deleted_at) VALUES (1, "Client A", :created, NULL)');
        $stmtCust->execute([':created' => $today->format('Y-m-d') . ' 09:00:00']);

        $stmtOrder = $this->db->prepare('INSERT INTO orders (id, customer_id, user_id, id_statut, date_commande, total, deleted_at) VALUES (1, 1, 1, 2, :date_cmd, 25000, NULL)');
        $stmtOrder->execute([':date_cmd' => $orderDate]);
    }

    public function testDefaultPeriodFallsBackToYearWhenCurrentMonthHasNoOrders(): void
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('user_id', 1);

        $rendered = [];
        $app = $this->createMockApp((object) [], $rendered);

        $controller = new TeamHomeController(
            $app,
            $session,
            new User($this->db),
            $this->db,
            new Product($this->db),
            new Order($this->db)
        );
        $controller->index();

        self::assertSame('home.php', $rendered['template']);
        $data = $rendered['data'];
        self::assertSame('year', $data['period']);
        self::assertSame(1, $data['order_count']);
        self::assertSame(25000.0, $data['revenue']);
        self::assertSame(1, $data['new_customers']);
        self::assertCount(1, $data['stock_products']);
        self::assertNotEmpty($data['revenue_months']);
        self::assertNotEmpty($data['status_totals']);
    }

    public function testExplicitMonthPeriodIncludesCurrentMonthBarInChart(): void
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('user_id', 1);

        $rendered = [];
        $app = $this->createMockApp((object) ['period' => 'month'], $rendered);

        $controller = new TeamHomeController(
            $app,
            $session,
            new User($this->db),
            $this->db,
            new Product($this->db),
            new Order($this->db)
        );
        $controller->index();

        $data = $rendered['data'];
        self::assertSame('month', $data['period']);
        self::assertCount(1, $data['revenue_months']);
        self::assertSame((new DateTimeImmutable('today'))->format('M y'), $data['revenue_months'][0]['label']);
    }

    /**
     * @param object $query
     * @param array<string, mixed> $rendered
     */
    private function createMockApp($query, array &$rendered): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['query' => $query]);
        $app->method('render')->willReturnCallback(static function (string $template, array $data = []) use (&$rendered): void {
            $rendered = ['template' => $template, 'data' => $data];
        });
        return $app;
    }
}
