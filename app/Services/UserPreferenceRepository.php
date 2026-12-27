<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class UserPreferenceRepository
{
    /** @return array<string,string> */
    public function getForUser(PDO $pdo, int $userId): array
    {
        $statement = $pdo->prepare('SELECT preference_key, preference_value FROM user_preferences WHERE user_id = ?');
        $statement->execute([$userId]);
        $preferences = [];
        foreach ($statement->fetchAll(PDO::FETCH_KEY_PAIR) as $key => $value) {
            $preferences[(string)$key] = (string)$value;
        }
        return $preferences;
    }

    /** @param array<string,string> $preferences */
    public function save(PDO $pdo, int $userId, array $preferences): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO user_preferences (user_id, preference_key, preference_value) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE preference_value = VALUES(preference_value)'
        );
        foreach ($preferences as $key => $value) $statement->execute([$userId, $key, $value]);
    }
}
