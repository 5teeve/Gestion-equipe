<?php
declare(strict_types=1);

namespace App\Utils;

use PDO;

/**
 * Soft-delete / restore / force-delete + audit log.
 * Remplace le code copié-collé dans Order, Product, Customer.
 */
class SoftDeleteHelper
{
    public function __construct(private PDO $db)
    {
    }

    public function softDelete(string $table, int $id, int $userId, string $actionPrefix): bool
    {
        return $this->changeDeletedState($table, $id, $userId, $actionPrefix, false);
    }

    public function restore(string $table, int $id, int $userId, string $actionPrefix): bool
    {
        return $this->changeDeletedState($table, $id, $userId, $actionPrefix, true);
    }

    /**
     * @param array<string, mixed> $extraParams
     */
    public function forceDelete(
        string $table,
        int $id,
        int $userId,
        string $action,
        ?string $extraWhere = null,
        array $extraParams = []
    ): bool {
        $this->db->beginTransaction();
        try {
            $sql = "DELETE FROM {$table} WHERE id = :id AND deleted_at IS NOT NULL";
            if ($extraWhere !== null && $extraWhere !== '') {
                $sql .= ' AND ' . $extraWhere;
            }
            $st = $this->db->prepare($sql);
            $st->execute(array_merge([':id' => $id], $extraParams));
            if ($st->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $this->log($userId, $action, $table . '#' . $id);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function changeDeletedState(
        string $table,
        int $id,
        int $userId,
        string $actionPrefix,
        bool $restore
    ): bool {
        $this->db->beginTransaction();
        try {
            $deletedAt = $restore ? 'NULL' : 'CURRENT_TIMESTAMP';
            $condition = $restore ? 'IS NOT NULL' : 'IS NULL';
            $st = $this->db->prepare(
                "UPDATE {$table} SET deleted_at = {$deletedAt} WHERE id = :id AND deleted_at {$condition}"
            );
            $st->execute([':id' => $id]);
            if ($st->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $action = $restore ? $actionPrefix . '.restore' : $actionPrefix . '.delete';
            $this->log($userId, $action, $table . '#' . $id);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function log(int $userId, string $action, string $target): void
    {
        $st = $this->db->prepare(
            'INSERT INTO audit_log (user_id, action, cible) VALUES (:user_id, :action, :target)'
        );
        $st->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':target' => $target,
        ]);
    }
}
