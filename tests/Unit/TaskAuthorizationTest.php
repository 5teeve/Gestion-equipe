<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\TaskAuthorization;
use PDO;
use PHPUnit\Framework\TestCase;

class TaskAuthorizationTest extends TestCase
{
    /** @var PDO */
    private $db;
    /** @var TaskAuthorization */
    private $authorization;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->exec('CREATE TABLE tasks (id INTEGER PRIMARY KEY, proprietaire_id INTEGER NOT NULL)');
        $this->db->exec('INSERT INTO tasks (id, proprietaire_id) VALUES (10, 2), (11, 3)');
        $this->authorization = new TaskAuthorization($this->db);
    }

    public function testMemberCanAccessOnlyOwnedTasksForEachTaskAction(): void
    {
        foreach (['view', 'update', 'delete', 'restore'] as $action) {
            self::assertTrue($this->authorization->allows($action, 'membre', 2, 10));
            self::assertFalse($this->authorization->allows($action, 'membre', 2, 11));
            self::assertFalse($this->authorization->allows($action, 'membre', 2, 999));
        }
    }

    public function testAdminCanAccessAnyExistingTaskAndPermanentlyDelete(): void
    {
        self::assertTrue($this->authorization->allows('view', 'admin', 1, 11));
        self::assertTrue($this->authorization->allows('force_delete', 'admin', 1, 11));
        self::assertFalse($this->authorization->allows('view', 'admin', 1, 999));
    }

    public function testBothAuthenticatedRolesCanCreateButInvalidIdentityCannot(): void
    {
        self::assertTrue($this->authorization->allows('create', 'admin', 1));
        self::assertTrue($this->authorization->allows('create', 'membre', 2));
        self::assertFalse($this->authorization->allows('create', 'membre', 0));
        self::assertFalse($this->authorization->allows('create', 'superadmin', 1));
        self::assertFalse($this->authorization->allows('unknown', 'admin', 1, 10));
    }
}
