<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\ResourceAuthorizationMiddleware;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class OrderApiAuthorizationTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->exec(
            "CREATE TABLE orders (id INTEGER PRIMARY KEY, user_id INTEGER, id_statut INTEGER, deleted_at TEXT);
             CREATE TABLE statut (id INTEGER PRIMARY KEY, val TEXT);
             INSERT INTO statut VALUES (1, 'en cours');
             INSERT INTO orders VALUES (1, 7, 1, NULL);"
        );
    }

    public function testAnEmployeeMayUpdateTheirOwnOrderThroughTheVersionedApi(): void
    {
        $middleware = $this->middleware('/api/v1/commandes/1', 'PUT', RoleAuthorization::USER, 7);

        self::assertTrue($middleware->before([]));
    }

    public function testManagerMayDeleteAnActiveOrderThroughTheVersionedApi(): void
    {
        $middleware = $this->middleware('/api/v1/commandes/1', 'DELETE', RoleAuthorization::MANAGER, 3);

        self::assertTrue($middleware->before([]));
    }

    private function middleware(string $url, string $method, string $role, int $userId): ResourceAuthorizationMiddleware
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request'])
            ->getMock();
        $app->method('request')->willReturn((object) ['url' => $url, 'method' => $method]);

        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('role', $role);
        $session->set('user_id', $userId);

        return new ResourceAuthorizationMiddleware($app, $session, new RoleAuthorization(), $this->db);
    }
}
