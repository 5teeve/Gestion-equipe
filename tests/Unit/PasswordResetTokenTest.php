<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\PasswordResetToken;
use App\Controllers\PasswordResetController;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PasswordResetTokenTest extends TestCase
{
    private PDO $db;
    private string $token;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE users (id INTEGER PRIMARY KEY, mdp TEXT NOT NULL);
             CREATE TABLE password_reset_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token_hash CHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
             );'
        );
        $this->db->prepare('INSERT INTO users (id, mdp) VALUES (1, :password)')
            ->execute([':password' => password_hash('AncienMotDePasse1!', PASSWORD_DEFAULT)]);
        $this->token = str_repeat('a', 64);
    }

    public function testExpiredTokenIsRejectedAndPasswordRemainsUnchanged(): void
    {
        $this->insertToken('2000-01-01 00:00:00');
        $tokens = new PasswordResetToken($this->db);

        self::assertSame(PasswordResetToken::EXPIRED, $tokens->inspect($this->token));
        self::assertSame(PasswordResetToken::EXPIRED, $tokens->resetPassword($this->token, 'NouveauMotDePasse1!'));
        self::assertTrue(password_verify('AncienMotDePasse1!', (string) $this->fetchColumn('SELECT mdp FROM users WHERE id = 1')));
        self::assertNull($this->fetchColumn('SELECT used_at FROM password_reset_tokens'));
    }

    public function testValidTokenResetsPasswordAndCannotBeReused(): void
    {
        $this->insertToken(gmdate('Y-m-d H:i:s', time() + 3600));
        $tokens = new PasswordResetToken($this->db);

        self::assertSame(PasswordResetToken::VALID, $tokens->resetPassword($this->token, 'NouveauMotDePasse1!'));
        self::assertTrue(password_verify('NouveauMotDePasse1!', (string) $this->fetchColumn('SELECT mdp FROM users WHERE id = 1')));
        self::assertSame(PasswordResetToken::USED, $tokens->inspect($this->token));
    }

    public function testExpiredTokenPageShowsClearRefusalMessage(): void
    {
        $base_url = '/';
        $csp_nonce = 'test-nonce';
        $csrf_token = 'test-csrf';
        $token = '';
        $can_reset = false;
        $error = 'Ce lien de réinitialisation a expiré. Il ne permet plus de modifier votre mot de passe. Demandez un nouveau lien.';

        ob_start();
        require __DIR__ . '/../../app/views/auth/reset-password.php';
        $html = ob_get_clean();
        if (!is_string($html)) {
            throw new RuntimeException('Could not capture the reset password page.');
        }

        self::assertStringContainsString('Ce lien de réinitialisation a expiré.', $html);
        self::assertStringContainsString('Demandez un nouveau lien.', $html);
        self::assertStringNotContainsString('name="password"', $html);
    }

    public function testExpiredTokenRequestReturnsGoneAndClearMessage(): void
    {
        $this->insertToken('2000-01-01 00:00:00');
        $app = new Engine();
        $app->map('request', function () {
            return (object) ['query' => (object) ['token' => $this->token]];
        });
        /** @var array{template?: string, data?: array<string, mixed>} $rendered */
        $rendered = [];
        $app->map('render', function (string $template, array $data) use (&$rendered): void {
            $rendered = ['template' => $template, 'data' => $data];
        });
        $response = $app->response();
        $controller = new PasswordResetController(
            $app,
            new Session(['start_session' => false, 'test_mode' => true, 'test_session_id' => 'expired-token-test']),
            new PasswordResetToken($this->db)
        );

        $controller->show();

        self::assertSame(410, $response->status());
        self::assertSame('auth/reset-password.php', $rendered['template'] ?? null);
        $viewData = $rendered['data'] ?? [];
        self::assertStringContainsString('Ce lien de réinitialisation a expiré.', (string) ($viewData['error'] ?? ''));
        self::assertFalse((bool) ($viewData['can_reset'] ?? true));
    }

    private function insertToken(string $expiresAt): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (1, :token_hash, :expires_at)'
        );
        $statement->execute([
            ':token_hash' => hash('sha256', $this->token),
            ':expires_at' => $expiresAt,
        ]);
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
