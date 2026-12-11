<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class UserRoleAuditTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE users (id INTEGER PRIMARY KEY, role TEXT NOT NULL);
             CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                action TEXT NOT NULL,
                cible TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
             );
             INSERT INTO users (id, role) VALUES
                (1, "administrateur"),
                (2, "utilisateur");'
        );
    }

    public function testRoleChangeIsAuditedWithActorAndOldAndNewRoles(): void
    {
        $user = new User($this->db);

        self::assertTrue($user->updateRole(2, User::ROLE_GESTIONNAIRE, 1));

        self::assertSame(User::ROLE_GESTIONNAIRE, $this->fetchColumn('SELECT role FROM users WHERE id = 2'));
        self::assertSame(1, (int) $this->fetchColumn('SELECT user_id FROM audit_log'));
        self::assertSame('user.role_changed', $this->fetchColumn('SELECT action FROM audit_log'));
        self::assertSame('users#2:utilisateur->gestionnaire', $this->fetchColumn('SELECT cible FROM audit_log'));
    }

    public function testUnchangedRoleDoesNotCreateAnAuditEntry(): void
    {
        $user = new User($this->db);

        self::assertTrue($user->updateRole(2, User::ROLE_UTILISATEUR, 1));
        self::assertSame(0, (int) $this->fetchColumn('SELECT COUNT(*) FROM audit_log'));
    }

    private function fetchColumn(string $query): mixed
    {
        $statement = $this->db->query($query);
        if ($statement === false) {
            throw new RuntimeException('Could not query the test database.');
        }

        return $statement->fetchColumn();
    }
}
