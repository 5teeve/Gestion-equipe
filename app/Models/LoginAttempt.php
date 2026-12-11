<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

class LoginAttempt
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_SECONDS = 900;
    public const LOCKOUT_SECONDS = 900;

    /** @var PDO */
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function isBlocked(string $email, string $ip): bool
    {
        $statement = $this->db->prepare(
            'SELECT locked_until FROM login_attempts WHERE attempt_key = :attempt_key'
        );
        $statement->execute([':attempt_key' => $this->key($email, $ip)]);
        $lockedUntil = $statement->fetchColumn();

        return $lockedUntil !== false && $lockedUntil !== null && (int) $lockedUntil > time();
    }

    public function recordFailure(string $email, string $ip): void
    {
        $now = time();
        $key = $this->key($email, $ip);

        $cleanup = $this->db->prepare(
            'DELETE FROM login_attempts
             WHERE window_started_at <= :cutoff
                AND (locked_until IS NULL OR locked_until <= :now)'
        );
        $cleanup->bindValue(':cutoff', $now - self::WINDOW_SECONDS, PDO::PARAM_INT);
        $cleanup->bindValue(':now', $now, PDO::PARAM_INT);
        $cleanup->execute();

        $statement = $this->db->prepare(
            'SELECT attempts, window_started_at, locked_until
             FROM login_attempts WHERE attempt_key = :attempt_key'
        );
        $statement->execute([':attempt_key' => $key]);
        $record = $statement->fetch(PDO::FETCH_ASSOC);

        if ($record === false) {
            $statement = $this->db->prepare(
                'INSERT INTO login_attempts (attempt_key, attempts, window_started_at)
                 VALUES (:attempt_key, 1, :started_at)'
            );
            $statement->execute([':attempt_key' => $key, ':started_at' => $now]);
            $this->recordAuditFailure();
            return;
        }

        if ($record['locked_until'] !== null && (int) $record['locked_until'] > $now) {
            $this->recordAuditFailure();
            return;
        }

        $expired = (int) $record['window_started_at'] <= $now - self::WINDOW_SECONDS
            || $record['locked_until'] !== null;
        $attempts = $expired ? 1 : (int) $record['attempts'] + 1;
        $startedAt = $expired ? $now : (int) $record['window_started_at'];
        $lockedUntil = $attempts >= self::MAX_ATTEMPTS ? $now + self::LOCKOUT_SECONDS : null;

        $statement = $this->db->prepare(
            'UPDATE login_attempts
             SET attempts = :attempts, window_started_at = :started_at, locked_until = :locked_until
             WHERE attempt_key = :attempt_key'
        );
        $statement->execute([
            ':attempts' => $attempts,
            ':started_at' => $startedAt,
            ':locked_until' => $lockedUntil,
            ':attempt_key' => $key,
        ]);
        $this->recordAuditFailure();
    }

    private function recordAuditFailure(): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO audit_log (user_id, action, cible) VALUES (NULL, :action, :target)'
        );
        $statement->execute([
            ':action' => 'auth.login_failed',
            ':target' => 'login',
        ]);
    }

    public function clear(string $email, string $ip): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM login_attempts WHERE attempt_key = :attempt_key'
        );
        $statement->execute([':attempt_key' => $this->key($email, $ip)]);
    }

    private function key(string $email, string $ip): string
    {
        return hash('sha256', mb_strtolower(trim($email)) . "\0" . $ip);
    }
}
