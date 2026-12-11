<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

class User
{
    public const ROLE_ADMINISTRATEUR = 'administrateur';
    public const ROLE_GESTIONNAIRE = 'gestionnaire';
    public const ROLE_UTILISATEUR = 'utilisateur';

    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $st = $this->db->prepare('SELECT id, nom, email, pending_email, email_verified_at, role FROM users WHERE id = :id AND disabled_at IS NULL');
        $st->execute([':id' => $id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** @return array<string, mixed>|null */
    private function findByEmailWithHash(string $email): ?array
    {
        $st = $this->db->prepare('SELECT id, nom, email, mdp, role, email_verified_at FROM users WHERE email = :email AND disabled_at IS NULL');
        $st->execute([':email' => $email]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM users WHERE email = :email AND id != :id');
        $st->execute([':email' => $email, ':id' => $exceptId ?? 0]);
        return (bool) $st->fetchColumn();
    }

    public function create(string $nom, string $email, string $password): int
    {
        $st = $this->db->prepare(
            'INSERT INTO users (nom, email, mdp, role) VALUES (:nom, :email, :mdp, :role)'
        );
        $st->execute([
            ':nom'   => $nom,
            ':email' => $email,
            ':mdp'   => password_hash($password, PASSWORD_DEFAULT),
            ':role'  => self::ROLE_UTILISATEUR,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->findByEmailWithHash($email);

        $hash = is_string($user['mdp'] ?? null)
            ? $user['mdp']
            : '$2y$10$hJjsYGrWA2IGeRDmuBLRJeYG4JDmz1zU/EF/Q0qc4j8VRVKo7aLvS';

        if (!password_verify($password, $hash) || $user === null || empty($user['email_verified_at'])) {
            return null;
        }

        unset($user['mdp']);
        return $user;
    }

    public function updateProfile(int $id, string $nom, string $email): bool
    {
        $st = $this->db->prepare('UPDATE users SET nom = :nom, email = :email WHERE id = :id');
        return $st->execute([':nom' => $nom, ':email' => $email, ':id' => $id]);
    }

    public function updateName(int $id, string $nom): bool
    {
        $st = $this->db->prepare('UPDATE users SET nom = :nom WHERE id = :id');
        return $st->execute([':nom' => $nom, ':id' => $id]);
    }

    /** @return array{token: string, email: string}|null */
    public function issueEmailVerification(int $id, ?string $pendingEmail = null): ?array
    {
        $st = $this->db->prepare('SELECT email, email_verified_at, pending_email, email_verification_sent_at FROM users WHERE id = :id AND disabled_at IS NULL');
        $st->execute([':id' => $id]);
        $user = $st->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return null;
        }

        $email = $pendingEmail ?? (string) $user['email'];
        if ($pendingEmail === null && !empty($user['email_verified_at'])) {
            return null;
        }
        if ($pendingEmail !== null && $pendingEmail !== (string) $user['pending_email']) {
            if ($this->emailExists($pendingEmail, $id)) {
                return null;
            }
            $save = $this->db->prepare('UPDATE users SET pending_email = :email WHERE id = :id');
            $save->execute([':email' => $pendingEmail, ':id' => $id]);
            $user['email_verification_sent_at'] = null;
        }

        $sentAt = $user['email_verification_sent_at'] ?? null;
        if (is_string($sentAt) && strtotime($sentAt) > time() - 60) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $update = $this->db->prepare('UPDATE users SET email_verification_token_hash = :token, email_verification_expires_at = :expires, email_verification_sent_at = CURRENT_TIMESTAMP WHERE id = :id');
        $update->execute([':token' => hash('sha256', $token), ':expires' => date('Y-m-d H:i:s', time() + 86400), ':id' => $id]);
        return ['token' => $token, 'email' => $email];
    }

    public function verifyEmail(string $token): bool
    {
        $st = $this->db->prepare('SELECT id, pending_email FROM users WHERE email_verification_token_hash = :token AND email_verification_expires_at > CURRENT_TIMESTAMP AND disabled_at IS NULL');
        $st->execute([':token' => hash('sha256', $token)]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }
        $id = (int) $row['id'];
        $email = $row['pending_email'] ?: null;
        if (is_string($email) && $this->emailExists($email, $id)) {
            return false;
        }
        $update = $this->db->prepare('UPDATE users SET email = COALESCE(:email, email), pending_email = NULL, email_verified_at = CURRENT_TIMESTAMP, email_verification_token_hash = NULL, email_verification_expires_at = NULL, email_verification_sent_at = NULL WHERE id = :id');
        return $update->execute([':email' => $email, ':id' => $id]);
    }

    /** @return array<string, mixed>|null */
    public function findForVerification(string $email): ?array
    {
        $st = $this->db->prepare('SELECT id, email_verified_at FROM users WHERE email = :email AND disabled_at IS NULL');
        $st->execute([':email' => $email]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findForPasswordReset(string $email): ?array
    {
        $st = $this->db->prepare('SELECT id, email, password_reset_requested_at FROM users WHERE email = :email AND disabled_at IS NULL');
        $st->execute([':email' => $email]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** @return array{token: string, email: string}|null */
    public function issuePasswordReset(int $id): ?array
    {
        $st = $this->db->prepare('SELECT email, password_reset_requested_at FROM users WHERE id = :id AND disabled_at IS NULL');
        $st->execute([':id' => $id]);
        $user = $st->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return null;
        }
        $requestedAt = $user['password_reset_requested_at'] ?? null;
        if (is_string($requestedAt) && strtotime($requestedAt) > time() - 60) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $update = $this->db->prepare('UPDATE users SET password_reset_token_hash = :token, password_reset_expires_at = :expires, password_reset_requested_at = CURRENT_TIMESTAMP WHERE id = :id');
        $update->execute([
            ':token' => hash('sha256', $token),
            ':expires' => date('Y-m-d H:i:s', time() + 3600),
            ':id' => $id,
        ]);
        return ['token' => $token, 'email' => (string) $user['email']];
    }

    public function isPasswordResetTokenValid(string $token): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM users WHERE password_reset_token_hash = :token AND password_reset_expires_at > CURRENT_TIMESTAMP AND disabled_at IS NULL');
        $st->execute([':token' => hash('sha256', $token)]);
        return (bool) $st->fetchColumn();
    }

    public function resetPassword(string $token, string $password): bool
    {
        $st = $this->db->prepare('UPDATE users SET mdp = :password, password_reset_token_hash = NULL, password_reset_expires_at = NULL, password_reset_requested_at = NULL WHERE password_reset_token_hash = :token AND password_reset_expires_at > CURRENT_TIMESTAMP AND disabled_at IS NULL');
        $st->execute([
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':token' => hash('sha256', $token),
        ]);
        return $st->rowCount() === 1;
    }

    public function updateRole(int $id, string $role): bool
    {
        if (!in_array($role, [self::ROLE_UTILISATEUR, self::ROLE_GESTIONNAIRE, self::ROLE_ADMINISTRATEUR], true)) {
            return false;
        }

        $statement = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
        return $statement->execute([':role' => $role, ':id' => $id]);
    }

    public function deactivate(int $id, int $actorId): bool
    {
        if ($id < 1 || $actorId < 1 || $id === $actorId) {
            return false;
        }

        $statement = $this->db->prepare(
            'UPDATE users SET disabled_at = CURRENT_TIMESTAMP WHERE id = :id AND disabled_at IS NULL'
        );
        $statement->execute([':id' => $id]);
        return $statement->rowCount() === 1;
    }

    public function changePasswordForUser(int $id, string $ancien, string $nouveau): bool
    {
        $st = $this->db->prepare('SELECT mdp FROM users WHERE id = :id');
        $st->execute([':id' => $id]);
        $hash = $st->fetchColumn();
        if (!is_string($hash) || !password_verify($ancien, $hash)) {
            return false;
        }

        $st = $this->db->prepare('UPDATE users SET mdp = :mdp WHERE id = :id');
        return $st->execute([':mdp' => password_hash($nouveau, PASSWORD_DEFAULT), ':id' => $id]);
    }

    public function changePassword(string $email , string $ancien, string $nouveau): bool
    {
        $st = $this->db->prepare('SELECT mdp FROM users WHERE email = :email AND disabled_at IS NULL');
        $st->execute([':email' => $email]);
        $hash = $st->fetchColumn();

        if (!is_string($hash) || !password_verify($ancien, $hash)) {
            return false;
        }

        $up = $this->db->prepare('UPDATE users SET mdp = :mdp WHERE email = :email');
        return $up->execute([
            ':mdp' => password_hash($nouveau, PASSWORD_DEFAULT),
            ':email'  => $email,
        ]);
    }


    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(int $page = 1, int $perPage = 10, string $search = '', string $sort = 'nom', string $direction = 'asc'): array
    {
        $page    = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $offset  = ($page - 1) * $perPage;
        $like    = '%' . $search . '%';

        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM users WHERE nom LIKE :q OR email LIKE :q'
        );
        $count->execute([':q' => $like]);
        $total = (int) $count->fetchColumn();

        $columns = [
            'nom' => 'nom',
            'email' => 'email',
            'role' => 'role',
            'etat' => 'disabled_at',
        ];
        $orderBy = $columns[$sort] ?? 'nom';
        $order = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $st = $this->db->prepare(
            'SELECT id, nom, email, role, disabled_at FROM users
             WHERE nom LIKE :q OR email LIKE :q
             ORDER BY ' . $orderBy . ' ' . $order . ', id ASC
             LIMIT :limit OFFSET :offset'
        );
        $st->bindValue(':q', $like);
        $st->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $st->bindValue(':offset', $offset, PDO::PARAM_INT);
        $st->execute();

        return ['items' => $st->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }
}
