<?php

declare(strict_types=1);

namespace App\\Services;

use PDO;

final class SiteSettingsRepository
{
    private const DEFAULTS = [
        'title' => '',
        'description' => '',
        'keywords' => '',
        'site_name' => '',
        'email' => '',
        'copyright' => '',
        'google_analytics_id' => '',
        'force_https' => '0',
        'force_www' => '0',
        'social_links' => '{}',
    ];

    /** @return array<string,string> */
    public static function read(PDO $pdo): array
    {
        $settings = self::DEFAULTS;
        $statement = $pdo->prepare('SELECT `key`, `value` FROM settings WHERE `group` = ?');
        $statement->execute(['site']);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = (string) ($row['key'] ?? '');
            if (array_key_exists($key, $settings)) {
                $settings[$key] = (string) ($row['value'] ?? '');
            }
        }
        return $settings;
    }

    /** @return array<string,string> */
    public static function socialLinks(array $settings): array
    {
        $decoded = json_decode((string) ($settings['social_links'] ?? '{}'), true);
        if (!is_array($decoded)) {
            return [];
        }
        $allowed = ['facebook', 'x', 'instagram', 'youtube', 'linkedin', 'github'];
        $links = [];
        foreach ($allowed as $network) {
            $url = trim((string) ($decoded[$network] ?? ''));
            if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false
                && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https') {
                $links[$network] = $url;
            }
        }
        return $links;
    }
}
