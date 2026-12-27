<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

final class FeatureFlagService
{
    /** @var array<string,array{default:int,label:string,description:string}> */
    public const DEFINITIONS = [
        'user_registration' => ['default' => 1, 'label' => 'Public registration', 'description' => 'Allow new public accounts to register.'],
        'guest_tool_access' => ['default' => 1, 'label' => 'Guest tool access', 'description' => 'Allow visitors to execute tools marked public without signing in.'],
        'premium_tools_enabled' => ['default' => 1, 'label' => 'Premium tools', 'description' => 'Allow eligible subscribers to use premium tools.'],
    ];

    public function isEnabled(PDO $pdo, string $name): bool
    {
        $definition = self::DEFINITIONS[$name] ?? null;
        if ($definition === null) return false;
        try {
            $statement = $pdo->prepare('SELECT enabled FROM feature_flags WHERE name = ? LIMIT 1');
            $statement->execute([$name]);
            $value = $statement->fetchColumn();
            return $value === false ? (bool)$definition['default'] : (int)$value === 1;
        } catch (Throwable) {
            return (bool)$definition['default'];
        }
    }

    /** @return array<string,int> */
    public function all(PDO $pdo): array
    {
        $values = [];
        foreach (self::DEFINITIONS as $name => $definition) {
            $values[$name] = $this->isEnabled($pdo, $name) ? 1 : 0;
        }
        return $values;
    }

    /** @param array<string,int> $values */
    public function save(PDO $pdo, array $values): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO feature_flags (name, enabled) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE enabled = VALUES(enabled)'
        );
        foreach (self::DEFINITIONS as $name => $_definition) {
            if (!isset($values[$name]) || !in_array($values[$name], [0, 1], true)) {
                throw new \InvalidArgumentException('Feature flag values must be 0 or 1.');
            }
            $statement->execute([$name, $values[$name]]);
        }
    }
}
