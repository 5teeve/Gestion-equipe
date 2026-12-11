<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;

class PasswordResetAttempt
{
    public const MAX_REQUESTS = 3;
    public const WINDOW_SECONDS = 900;
    public const LOCKOUT_SECONDS = 900;

    /** @var PDO */
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function allowRequest(string $email, string $ip): bool
    {
        $now = time();
        $key = hash('sha256', "password-reset\0" . mb_strtolower(trim($email)) . "\0" . trim($ip));

        $this->db->beginTransaction();
        try {
            $cleanup = $this->db->prepare(
                'DELETE FROM password_reset_attempts
                 WHERE window_started_at <= :cutoff AND (locked_until IS NULL OR locked_until <= :now)'
            );
            $cleanup->execute([':cutoff' => $now - self::WINDOW_SECONDS, ':now' => $now]);

            $lockClause = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $statement = $this->db->prepare(
                'SELECT attempts, window_started_at, locked_until
                 FROM password_reset_attempts WHERE attempt_key = :attempt_key' . $lockClause
            );
            $statement->execute([':attempt_key' => $key]);
            $record = $statement->fetch(PDO::FETCH_ASSOC);

            if ($record === false) {
                $insert = $this->db->prepare(
                    'INSERT INTO password_reset_attempts (attempt_key, attempts, window_started_at, locked_until)
                     VALUES (:attempt_key, 1, :started_at, NULL)'
                );
                $insert->execute([':attempt_key' => $key, ':started_at' => $now]);
                $this->db->commit();
                return true;
            }

            if ($record['locked_until'] !== null && (int) $record['locked_until'] > $now) {
                $this->db->commit();
                return false;
            }

            $expired = (int) $record['window_started_at'] <= $now - self::WINDOW_SECONDS
                || $record['locked_until'] !== null;
            if ($expired) {
                $update = $this->db->prepare(
                    'UPDATE password_reset_attempts
                     SET attempts = 1, window_started_at = :started_at, locked_until = NULL
                     WHERE attempt_key = :attempt_key'
                );
                $update->execute([':started_at' => $now, ':attempt_key' => $key]);
                $this->db->commit();
                return true;
            }

            $attempts = (int) $record['attempts'];
            if ($attempts >= self::MAX_REQUESTS) {
                $this->lock($key, $now);
                $this->db->commit();
                return false;
            }

            $attempts++;
            $lockedUntil = $attempts >= self::MAX_REQUESTS ? $now + self::LOCKOUT_SECONDS : null;
            $update = $this->db->prepare(
                'UPDATE password_reset_attempts
                 SET attempts = :attempts, locked_until = :locked_until
                 WHERE attempt_key = :attempt_key'
            );
            $update->execute([
                ':attempts' => $attempts,
                ':locked_until' => $lockedUntil,
                ':attempt_key' => $key,
            ]);
            $this->db->commit();
            return true;
        } catch (PDOException $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($this->isDuplicateKey($error)) {
                return $this->allowRequest($email, $ip);
            }
            throw $error;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function lock(string $key, int $now): void
    {
        $statement = $this->db->prepare(
            'UPDATE password_reset_attempts SET locked_until = :locked_until WHERE attempt_key = :attempt_key'
        );
        $statement->execute([
            ':locked_until' => $now + self::LOCKOUT_SECONDS,
            ':attempt_key' => $key,
        ]);
    }

    private function isDuplicateKey(PDOException $error): bool
    {
        return (string) $error->getCode() === '23000';
    }
}
