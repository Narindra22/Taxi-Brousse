<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class UserPreference
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{language:string,notifications_enabled:int} */
    public function forUser(int $userId): array
    {
        $statement = $this->db->prepare('SELECT language, notifications_enabled FROM user_preferences WHERE user_id = :id');
        $statement->execute(['id' => $userId]);
        $row = $statement->fetch();

        return $row === false
            ? ['language' => 'fr', 'notifications_enabled' => 1]
            : ['language' => $row['language'], 'notifications_enabled' => (int) $row['notifications_enabled']];
    }

    public function save(int $userId, string $language, bool $notificationsEnabled): void
    {
        $statement = $this->db->prepare(
            "INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
             VALUES (:id, :language, :enabled, datetime('now'))
             ON CONFLICT(user_id) DO UPDATE SET
                language = excluded.language,
                notifications_enabled = excluded.notifications_enabled,
                updated_at = datetime('now')"
        );
        $statement->execute([
            'id' => $userId,
            'language' => $language,
            'enabled' => $notificationsEnabled ? 1 : 0,
        ]);
    }
}
