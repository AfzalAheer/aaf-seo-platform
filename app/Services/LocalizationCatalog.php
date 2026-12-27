<?php

declare(strict_types=1);

namespace App\\Services;

use PDO;

final class LocalizationCatalog
{
    /** @var array<string,string> */
    private array $messages = [];

    public function __construct(PDO $pdo, string $localeCode)
    {
        $defaultId = (int) $pdo->query('SELECT id FROM locales WHERE is_default = 1 LIMIT 1')->fetchColumn();
        if ($defaultId > 0) {
            $fallback = $pdo->prepare('SELECT message_key, translation FROM locale_strings WHERE locale_id = ?');
            $fallback->execute([$defaultId]);
            foreach ($fallback->fetchAll(PDO::FETCH_KEY_PAIR) as $key => $value) {
                $this->messages[(string) $key] = (string) $value;
            }
        }

        $localeCode = preg_match('/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/', $localeCode) ? $localeCode : 'en';
        $statement = $pdo->prepare('SELECT id FROM locales WHERE locale_code = ? AND is_active = 1 LIMIT 1');
        $statement->execute([$localeCode]);
        $localeId = (int) $statement->fetchColumn();
        if ($localeId > 0 && $localeId !== $defaultId) {
            $statement = $pdo->prepare('SELECT message_key, translation FROM locale_strings WHERE locale_id = ?');
            $statement->execute([$localeId]);
            foreach ($statement->fetchAll(PDO::FETCH_KEY_PAIR) as $key => $value) {
                $this->messages[(string) $key] = (string) $value;
            }
        }
    }

    /** @param array<string,string|int|float> $replace */
    public function get(string $key, array $replace = []): string
    {
        $message = $this->messages[$key] ?? $key;
        foreach ($replace as $name => $value) $message = str_replace(':' . $name, (string) $value, $message);
        return $message;
    }

    /** @return array<string,string> */
    public function all(): array
    {
        return $this->messages;
    }
}
