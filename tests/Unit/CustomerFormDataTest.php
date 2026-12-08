<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Customer;
use PDO;
use PHPUnit\Framework\TestCase;

class CustomerFormDataTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                telephone TEXT,
                email TEXT,
                adresse TEXT,
                deleted_at TEXT
            )'
        );
    }

    public function testCreateCustomerStoresContactFields(): void
    {
        $model = new Customer($this->db);

        $id = $model->createCustomer([
            'nom' => 'École Test',
            'telephone' => '0340000000',
            'email' => 'contact@example.mg',
            'adresse' => 'Antananarivo',
        ]);

        self::assertSame(1, $id);
        $customer = $model->findDetail($id);
        self::assertIsArray($customer);
        self::assertSame('École Test', $customer['nom']);
        self::assertSame('contact@example.mg', $customer['email']);
    }

    public function testUpdateCustomerChangesContactFields(): void
    {
        $this->db->exec("INSERT INTO customers (nom) VALUES ('Ancien nom')");
        $model = new Customer($this->db);

        self::assertTrue($model->updateCustomer(1, [
            'nom' => 'Nouveau nom',
            'telephone' => null,
            'email' => 'nouveau@example.mg',
            'adresse' => 'Toamasina',
        ]));

        $customer = $model->findDetail(1);
        self::assertIsArray($customer);
        self::assertSame('Nouveau nom', $customer['nom']);
        self::assertSame('nouveau@example.mg', $customer['email']);
        self::assertSame('Toamasina', $customer['adresse']);
    }
}
