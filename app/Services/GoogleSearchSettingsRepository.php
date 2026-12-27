<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class GoogleSearchSettingsRepository
{
    public function get(PDO $pdo): ?array
    {
        $row = $pdo->query('SELECT api_key_ciphertext, api_key_nonce, api_key_tag, search_engine_id FROM google_search_settings WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /** @param array{ciphertext:string,nonce:string,tag:string} $secret */
    public function save(PDO $pdo, array $secret, string $searchEngineId): void
    {
        $exists = $pdo->query('SELECT id FROM google_search_settings WHERE id = 1')->fetchColumn();
        if ($exists) {
            $statement = $pdo->prepare(
                'UPDATE google_search_settings SET api_key_ciphertext = ?, api_key_nonce = ?, api_key_tag = ?, search_engine_id = ? WHERE id = 1'
            );
            $statement->execute([$secret['ciphertext'], $secret['nonce'], $secret['tag'], $searchEngineId]);
            return;
        }
        $statement = $pdo->prepare(
            'INSERT INTO google_search_settings (id, api_key_ciphertext, api_key_nonce, api_key_tag, search_engine_id) VALUES (1, ?, ?, ?, ?)'
        );
        $statement->execute([$secret['ciphertext'], $secret['nonce'], $secret['tag'], $searchEngineId]);
    }
}
