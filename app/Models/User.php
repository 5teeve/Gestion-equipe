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

    public function activeIdByEmail(string $email): ?int
    {
        $statement = $this->db->prepare(
            'SELECT id FROM users WHERE email = :email AND disabled_at IS NULL'
        );
        $statement->execute([':email' => $email]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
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

    public function updateRole(int $id, string $role, int $actorId): bool
    {
        if ($id < 1 || $actorId < 1
            || !in_array($role, [self::ROLE_UTILISATEUR, self::ROLE_GESTIONNAIRE, self::ROLE_ADMINISTRATEUR], true)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $current = $this->db->prepare('SELECT role FROM users WHERE id = :id');
            $current->execute([':id' => $id]);
            $oldRole = $current->fetchColumn();
            if (!is_string($oldRole)) {
                $this->db->rollBack();
                return false;
            }

            if ($oldRole === $role) {
                $this->db->commit();
                return true;
            }

            $statement = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
            $statement->execute([':role' => $role, ':id' => $id]);

            $audit = $this->db->prepare(
                'INSERT INTO audit_log (user_id, action, cible) VALUES (:user_id, :action, :target)'
            );
            $audit->execute([
                ':user_id' => $actorId,
                ':action' => 'user.role_changed',
                ':target' => 'users#' . $id . ':' . $oldRole . '->' . $role,
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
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
