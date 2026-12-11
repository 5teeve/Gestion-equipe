<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

class PasswordResetToken
{
    public const VALID = 'valid';
    public const EXPIRED = 'expired';
    public const USED = 'used';
    public const INVALID = 'invalid';

    /** @var PDO */
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function inspect(string $token): string
    {
        $row = $this->findToken($token);
        if ($row === null) {
            return self::INVALID;
        }

        return $this->statusForRow($row);
    }

    public function issueForUser(int $userId): string
    {
        if ($userId < 1) {
            throw new \InvalidArgumentException('A positive user ID is required.');
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 3600);
        $statement = $this->db->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)'
        );
        $statement->execute([
            ':user_id' => $userId,
            ':token_hash' => hash('sha256', $token),
            ':expires_at' => $expiresAt,
        ]);

        return $token;
    }

    public function revoke(string $token): void
    {
        $hash = $this->hashToken($token);
        if ($hash === null) {
            return;
        }

        $statement = $this->db->prepare(
            'DELETE FROM password_reset_tokens WHERE token_hash = :token_hash AND used_at IS NULL'
        );
        $statement->execute([':token_hash' => $hash]);
    }

    public function resetPassword(string $token, string $newPassword): string
    {
        $hash = $this->hashToken($token);
        if ($hash === null) {
            return self::INVALID;
        }

        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'SELECT id, user_id, expires_at, used_at FROM password_reset_tokens WHERE token_hash = :token_hash'
            );
            $statement->execute([':token_hash' => $hash]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                $this->db->rollBack();
                return self::INVALID;
            }

            $status = $this->statusForRow($row);
            if ($status !== self::VALID) {
                $this->db->rollBack();
                return $status;
            }

            $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            $consume = $this->db->prepare(
                'UPDATE password_reset_tokens SET used_at = :used_at
                 WHERE id = :id AND used_at IS NULL AND expires_at > :now'
            );
            $consume->execute([':used_at' => $now, ':id' => (int) $row['id'], ':now' => $now]);
            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return $this->inspect($token);
            }

            $update = $this->db->prepare('UPDATE users SET mdp = :password WHERE id = :user_id');
            $update->execute([
                ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':user_id' => (int) $row['user_id'],
            ]);
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return self::INVALID;
            }

            $this->db->commit();
            return self::VALID;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /** @return array<string, mixed>|null */
    private function findToken(string $token): ?array
    {
        $hash = $this->hashToken($token);
        if ($hash === null) {
            return null;
        }

        $statement = $this->db->prepare(
            'SELECT id, user_id, expires_at, used_at FROM password_reset_tokens WHERE token_hash = :token_hash'
        );
        $statement->execute([':token_hash' => $hash]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /** @param array<string, mixed> $row */
    private function statusForRow(array $row): string
    {
        if ($row['used_at'] !== null) {
            return self::USED;
        }

        $expiresAt = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            (string) $row['expires_at'],
            new DateTimeZone('UTC')
        );
        $errors = DateTimeImmutable::getLastErrors();
        if ($expiresAt === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return self::INVALID;
        }

        return $expiresAt->getTimestamp() <= time() ? self::EXPIRED : self::VALID;
    }

    private function hashToken(string $token): ?string
    {
        if (preg_match('/^[a-f0-9]{64}$/iD', $token) !== 1) {
            return null;
        }

        return hash('sha256', $token);
    }
}
