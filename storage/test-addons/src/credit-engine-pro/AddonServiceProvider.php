<?php

declare(strict_types=1);

namespace Addons\CreditEnginePro;

use AAF\Events\HookManager;

final class AddonServiceProvider
{
    public function register(HookManager $hooks): void
    {
        $hooks->addAction('aaf.admin.menu', static function (array &$menu): void {
            $menu[] = ['label' => 'Credit Engine Pro', 'url' => '/admin/addons/credit-engine-pro', 'icon' => 'credits'];
        });
        $hooks->addFilter('aaf.tool.access_check', static function (mixed $access, mixed $context = null): mixed {
            if ($access === false) {
                return false;
            }
            if (!is_array($context) || !isset($context['pdo']) || !($context['pdo'] instanceof \PDO)) {
                return $access === null ? true : $access;
            }
            $pdo = $context['pdo'];
            $userId = (int) ($context['user_id'] ?? 0);
            $cost = max(1, (int) ($context['cost'] ?? 1));
            if ($userId < 1) {
                return false;
            }
            $statement = $pdo->prepare('SELECT balance FROM addon_credit_wallets WHERE user_id = ?');
            $statement->execute([$userId]);
            $balance = $statement->fetchColumn();
            if ($balance === false || (int) $balance < $cost) {
                return false;
            }
            $deduct = $pdo->prepare('UPDATE addon_credit_wallets SET balance = balance - ? WHERE user_id = ? AND balance >= ?');
            $deduct->execute([$cost, $userId, $cost]);
            if ($deduct->rowCount() !== 1) {
                return false;
            }
            $transaction = $pdo->prepare(
                'INSERT INTO addon_credit_transactions (user_id, amount, type, reference) VALUES (?, ?, ?, ?)'
            );
            $transaction->execute([$userId, -$cost, 'tool_usage', (string) ($context['tool_slug'] ?? '')]);
            return true;
        });
    }

    public function settings(): array
    {
        return [
            'credits_per_tool' => 1,
            'allow_negative_balance' => false,
            'low_balance_warning' => 10,
        ];
    }
}
