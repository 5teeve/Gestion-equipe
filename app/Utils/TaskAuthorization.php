<?php
declare(strict_types=1);

namespace App\Utils;

use PDO;

/** Central server-side policy for task operations. */
class TaskAuthorization
{
    /** @var PDO */
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function allows(string $action, string $role, int $userId, ?int $taskId = null): bool
    {
        if ($userId < 1 || !in_array($role, ['admin', 'membre'], true)) {
            return false;
        }

        if ($action === 'create') {
            return true;
        }
        if ($action === 'force_delete') {
            return $role === 'admin';
        }
        if (!in_array($action, ['view', 'update', 'delete', 'restore'], true) || $taskId === null || $taskId < 1) {
            return false;
        }
        if ($role === 'admin') {
            return $this->taskExists($taskId);
        }

        $statement = $this->db->prepare('SELECT 1 FROM tasks WHERE id = :id AND proprietaire_id = :user_id');
        $statement->execute([':id' => $taskId, ':user_id' => $userId]);
        return $statement->fetchColumn() !== false;
    }

    private function taskExists(int $taskId): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM tasks WHERE id = :id');
        $statement->execute([':id' => $taskId]);
        return $statement->fetchColumn() !== false;
    }
}
