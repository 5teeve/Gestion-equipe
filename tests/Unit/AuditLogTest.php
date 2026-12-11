<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AuditLog;
use PDO;
use PHPUnit\Framework\TestCase;

class AuditLogTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT NOT NULL, email TEXT NOT NULL);
             CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL,
                action TEXT NOT NULL,
                cible TEXT NOT NULL,
                created_at TEXT NOT NULL
             );
             INSERT INTO users VALUES (1, "Admin", "admin@example.test");
             INSERT INTO users VALUES (2, "Employé", "employe@example.test");
             INSERT INTO audit_log (id, user_id, action, cible, created_at) VALUES
                (1, 1, "auth.login_failed", "login", "2026-12-09 10:00:00"),
                (2, 2, "user.role_changed", "users#3:utilisateur->gestionnaire", "2026-12-10 12:00:00"),
                (3, NULL, "auth.login_failed", "login", "2026-12-11 08:00:00"),
                (4, 1, "auth.login_failed", "login", "2026-12-10 23:59:59");'
        );
    }

    public function testFiltersByActionUserAndInclusiveDateRange(): void
    {
        $result = (new AuditLog($this->db))->paginate(
            1,
            20,
            'auth.login_failed',
            1,
            '2026-12-09',
            '2026-12-11'
        );

        self::assertSame(2, $result['total']);
        self::assertCount(2, $result['items']);
        self::assertSame('Admin', $result['items'][0]['utilisateur']);
        self::assertSame('2026-12-10 23:59:59', $result['items'][0]['created_at']);
    }

    public function testPaginatesNewestFirstAndIncludesAnonymousFailures(): void
    {
        $auditLog = new AuditLog($this->db);
        $firstPage = $auditLog->paginate(1, 3);
        $secondPage = $auditLog->paginate(2, 3);

        self::assertSame(4, $firstPage['total']);
        self::assertCount(3, $firstPage['items']);
        self::assertSame(3, (int) $firstPage['items'][0]['id']);
        self::assertNull($firstPage['items'][0]['utilisateur']);
        self::assertCount(1, $secondPage['items']);
        self::assertSame(1, (int) $secondPage['items'][0]['id']);
    }

    public function testActionAndUserFilterOptionsAreLoaded(): void
    {
        $auditLog = new AuditLog($this->db);

        self::assertSame(['auth.login_failed', 'user.role_changed'], $auditLog->actions());
        self::assertSame('Admin', $auditLog->users()[0]['nom']);
    }
}
