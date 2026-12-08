<?php
declare(strict_types=1);

namespace App\Utils;

use PDO;

class RoleAuthorization
{
    public const VISITOR = 'visiteur';
    public const USER = 'utilisateur';
    public const MANAGER = 'gestionnaire';
    public const ADMIN = 'administrateur';

    /** @var array<string, array<int, string>> */
    private const PERMISSIONS = [
        'customer.view' => [self::USER, self::MANAGER, self::ADMIN],
        'customer.create' => [self::USER, self::MANAGER, self::ADMIN],
        'customer.update' => [self::USER, self::MANAGER, self::ADMIN],
        'customer.delete' => [self::MANAGER, self::ADMIN],
        'customer.restore' => [self::MANAGER, self::ADMIN],
        'customer.force_delete' => [self::ADMIN],
        'catalog.view' => [self::USER, self::MANAGER, self::ADMIN],
        'catalog.manage' => [self::MANAGER, self::ADMIN],
        'catalog.force_delete' => [self::ADMIN],
        'order.create' => [self::USER, self::MANAGER, self::ADMIN],
        'order.view_own' => [self::USER],
        'order.view_all' => [self::MANAGER, self::ADMIN],
        'order.manage_all' => [self::MANAGER, self::ADMIN],
        'order.delete' => [self::MANAGER, self::ADMIN],
        'order.restore' => [self::MANAGER, self::ADMIN],
        'order.force_delete' => [self::ADMIN],
        'dashboard.view' => [self::MANAGER, self::ADMIN],
        'account.manage' => [self::ADMIN],
        'audit.view' => [self::ADMIN],
    ];

    public function allows(string $permission, string $role): bool
    {
        return in_array($role, self::PERMISSIONS[$permission] ?? [], true);
    }

    public function canAccessOrder(PDO $db, int $orderId, int $userId, string $role, string $action): bool
    {
        if ($orderId < 1 || $userId < 1 || !in_array($action, ['view', 'update'], true)) {
            return false;
        }

        if ($action === 'view' && $this->allows('order.view_all', $role)) {
            return $this->orderExists($db, $orderId, true);
        }
        if ($action === 'update' && $this->allows('order.manage_all', $role)) {
            return $this->orderExists($db, $orderId);
        }
        if ($role !== self::USER) {
            return false;
        }

        $sql = 'SELECT 1 FROM orders o JOIN statut s ON s.id = o.id_statut
                WHERE o.id = :id AND o.user_id = :user_id AND o.deleted_at IS NULL';
        if ($action === 'update') {
            $sql .= " AND s.val = 'en cours'";
        }
        $statement = $db->prepare($sql);
        $statement->execute([':id' => $orderId, ':user_id' => $userId]);
        return $statement->fetchColumn() !== false;
    }

    public function canChangeRole(string $currentRole, int $actorId, int $targetId, string $newRole): bool
    {
        if ($actorId < 1 || $targetId < 1 || !$this->allows('account.manage', $currentRole)
            || !in_array($newRole, [self::USER, self::MANAGER, self::ADMIN], true)) {
            return false;
        }

        return $actorId !== $targetId || $newRole === self::ADMIN;
    }

    public function canDeactivateAccount(string $currentRole, int $actorId, int $targetId): bool
    {
        return $actorId > 0 && $targetId > 0 && $actorId !== $targetId
            && $this->allows('account.manage', $currentRole);
    }

    public function isRole(string $role): bool
    {
        return in_array($role, [self::USER, self::MANAGER, self::ADMIN], true);
    }

    private function orderExists(PDO $db, int $orderId, bool $includeDeleted = false): bool
    {
        $sql = 'SELECT 1 FROM orders WHERE id = :id';
        if (!$includeDeleted) {
            $sql .= ' AND deleted_at IS NULL';
        }
        $statement = $db->prepare($sql);
        $statement->execute([':id' => $orderId]);
        return $statement->fetchColumn() !== false;
    }
}
