<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class UserPreference extends ActiveRecord
{
    private PDO $db;

    public function __construct(PDO $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'user_preferences');
    }

    public function findForUser(int $userId): string
    {
        if ($userId < 1) {
            return 'fr';
        }

        $statement = $this->db->prepare('SELECT language FROM user_preferences WHERE user_id = :user_id');
        $statement->execute([':user_id' => $userId]);
        $language = $statement->fetchColumn();
        return is_string($language) ? $language : 'fr';
    }

    public function saveForUser(int $userId, string $language): bool
    {
        if ($userId < 1 || !in_array($language, ['fr', 'en'], true)) {
            return false;
        }

        $exists = $this->db->prepare('SELECT 1 FROM user_preferences WHERE user_id = :user_id');
        $exists->execute([':user_id' => $userId]);
        if ($exists->fetchColumn() !== false) {
            $statement = $this->db->prepare('UPDATE user_preferences SET language = :language WHERE user_id = :user_id');
        } else {
            $statement = $this->db->prepare(
                'INSERT INTO user_preferences (user_id, language) VALUES (:user_id, :language)'
            );
        }

        return $statement->execute([
            ':user_id' => $userId,
            ':language' => $language,
        ]);
    }
}
