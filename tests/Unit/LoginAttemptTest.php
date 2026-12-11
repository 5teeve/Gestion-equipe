<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\LoginAttempt;
use PDO;
use RuntimeException;
use PHPUnit\Framework\TestCase;

class LoginAttemptTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE login_attempts (
                attempt_key CHAR(64) PRIMARY KEY,
                attempts INTEGER NOT NULL,
                window_started_at INTEGER NOT NULL,
                locked_until INTEGER NULL
            );
            CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL,
                action TEXT NOT NULL,
                cible TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );'
        );
    }

    public function testFailedLoginIsAuditedWithoutStoringCredentialsOrIdentity(): void
    {
        $attempts = new LoginAttempt($this->db);

        $attempts->recordFailure('person@example.com', '192.0.2.1');

        $statement = $this->db->query('SELECT user_id, action, cible FROM audit_log');
        if ($statement === false) {
            throw new RuntimeException('Could not query audit log.');
        }
        $entry = $statement->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($entry);
        self::assertNull($entry['user_id']);
        self::assertSame('auth.login_failed', $entry['action']);
        self::assertSame('login', $entry['cible']);
        self::assertStringNotContainsString('person@example.com', implode(' ', $entry));
        self::assertStringNotContainsString('192.0.2.1', implode(' ', $entry));
    }

    public function testEachRejectedAttemptDuringLockoutIsAudited(): void
    {
        $attempts = new LoginAttempt($this->db);
        $attempts->recordFailure('person@example.com', '192.0.2.1');
        $this->db->exec('UPDATE login_attempts SET locked_until = ' . (time() + 900));

        $attempts->recordFailure('person@example.com', '192.0.2.1');

        self::assertSame(2, (int) $this->fetchColumn('SELECT COUNT(*) FROM audit_log'));
        self::assertSame(1, (int) $this->fetchColumn('SELECT attempts FROM login_attempts'));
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
