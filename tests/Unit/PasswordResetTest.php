<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use PDO;
use PHPUnit\Framework\TestCase;

class PasswordResetTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            pending_email TEXT NULL,
            email_verified_at DATETIME NULL,
            email_verification_token_hash CHAR(64) NULL,
            email_verification_expires_at DATETIME NULL,
            email_verification_sent_at DATETIME NULL,
            password_reset_token_hash CHAR(64) NULL,
            password_reset_expires_at DATETIME NULL,
            password_reset_requested_at DATETIME NULL,
            mdp TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT "utilisateur",
            disabled_at DATETIME NULL
        )');
    }

    public function testPasswordResetTokenCanBeUsedOnlyOnce(): void
    {
        $user = new User($this->db);
        $id = $user->create('Test', 'test@example.mg', 'old-password');
        $this->db->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP');
        $reset = $user->issuePasswordReset($id);
        self::assertIsArray($reset);
        self::assertNotSame($reset['token'], $this->storedTokenHash());

        self::assertTrue($user->resetPassword($reset['token'], 'new-password'));
        self::assertFalse($user->resetPassword($reset['token'], 'another-password'));
        self::assertNull($user->authenticate('test@example.mg', 'old-password'));
        self::assertNotNull($user->authenticate('test@example.mg', 'new-password'));
    }

    public function testExpiredPasswordResetTokenIsRejected(): void
    {
        $user = new User($this->db);
        $id = $user->create('Test', 'test@example.mg', 'old-password');
        $reset = $user->issuePasswordReset($id);
        self::assertIsArray($reset);
        $this->db->exec("UPDATE users SET password_reset_expires_at = '2000-01-01 00:00:00'");

        self::assertFalse($user->resetPassword($reset['token'], 'new-password'));
    }

    public function testResetRequestsAreRateLimitedForOneMinute(): void
    {
        $user = new User($this->db);
        $id = $user->create('Test', 'test@example.mg', 'old-password');

        self::assertNotNull($user->issuePasswordReset($id));
        self::assertNull($user->issuePasswordReset($id));
    }

    private function storedTokenHash(): string
    {
        $statement = $this->db->query('SELECT password_reset_token_hash FROM users');
        return $statement === false ? '' : (string) $statement->fetchColumn();
    }
}
