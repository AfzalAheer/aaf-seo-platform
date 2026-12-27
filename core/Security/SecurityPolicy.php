<?php

declare(strict_types=1);

namespace AAF\Security;

use InvalidArgumentException;
use PDO;
use Throwable;

final class SecurityPolicy
{
    /** @var array<string,array{default:int,min:int,max:int,label:string,window:string}> */
    public const DEFINITIONS = [
        'login_ip_attempts' => ['default' => 20, 'min' => 5, 'max' => 100, 'label' => 'Login attempts per IP', 'window' => '15 minutes'],
        'login_email_ip_attempts' => ['default' => 5, 'min' => 1, 'max' => 20, 'label' => 'Login attempts per email and IP', 'window' => '15 minutes'],
        'registration_per_hour' => ['default' => 5, 'min' => 1, 'max' => 20, 'label' => 'Registrations per IP', 'window' => '1 hour'],
        'password_reset_per_hour' => ['default' => 5, 'min' => 1, 'max' => 20, 'label' => 'Password reset requests per IP', 'window' => '1 hour'],
        'two_factor_attempts' => ['default' => 5, 'min' => 1, 'max' => 20, 'label' => 'Two-factor attempts per account and IP', 'window' => '15 minutes'],
    ];

    public function getInt(PDO $pdo, string $key): int
    {
        $definition = self::DEFINITIONS[$key] ?? throw new InvalidArgumentException('Unknown security policy.');
        try {
            $statement = $pdo->prepare('SELECT policy_value FROM security_policies WHERE policy_key = ? LIMIT 1');
            $statement->execute([$key]);
            $value = $statement->fetchColumn();
        } catch (Throwable) {
            return $definition['default'];
        }
        if (!is_numeric($value)) return $definition['default'];
        return max($definition['min'], min($definition['max'], (int) $value));
    }

    /** @return array<string,int> */
    public function all(PDO $pdo): array
    {
        $values = [];
        foreach (self::DEFINITIONS as $key => $definition) $values[$key] = $this->getInt($pdo, $key);
        return $values;
    }

    /** @param array<string,int> $values */
    public function save(PDO $pdo, array $values): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO security_policies (policy_key, policy_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE policy_value = VALUES(policy_value)'
        );
        foreach (self::DEFINITIONS as $key => $definition) {
            $value = $values[$key] ?? null;
            if (!is_int($value) || $value < $definition['min'] || $value > $definition['max']) {
                throw new InvalidArgumentException('A security policy value is outside its allowed range.');
            }
            $statement->execute([$key, $value]);
        }
    }
}
