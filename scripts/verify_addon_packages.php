#!/usr/bin/env php
<?php

declare(strict_types=1);

use AAF\Addons\AddonManager;
use AAF\Addons\ManifestValidator;
use AAF\Addons\SnapshotRollback;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$packages = [
    'credit-engine-pro' => $root . '/storage/test-addons/credit-engine-pro.zip',
    'ai-seo-writer-pro' => $root . '/storage/test-addons/ai-seo-writer-pro.zip',
];
$addonsDirectory = $root . '/storage/test-addons/.verification/addons';
$snapshotDirectory = $root . '/storage/test-addons/.verification/snapshots';
$uploadDirectory = $root . '/storage/test-addons/.verification/uploads';

foreach ([$addonsDirectory, $snapshotDirectory, $uploadDirectory] as $directory) {
    if (!is_dir($directory)) {
        mkdir($directory, 0700, true);
    }
}

$pdo = new PDO('sqlite:' . $root . '/storage/test-addons/.verification/addons.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('DROP TABLE IF EXISTS addon_credit_transactions');
$pdo->exec('DROP TABLE IF EXISTS addon_credit_wallets');
$pdo->exec('DROP TABLE IF EXISTS migrations');

$manager = new AddonManager($addonsDirectory, new ManifestValidator(), new SnapshotRollback($snapshotDirectory));
$passed = 0;
$total = 0;

$check = static function (string $label, bool $condition, string $detail = '') use (&$passed, &$total): void {
    $total++;
    if ($condition) {
        $passed++;
        echo "PASS {$label}\n";
        return;
    }
    echo "FAIL {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
};

foreach ($packages as $slug => $zipPath) {
    try {
        $uploaded = $uploadDirectory . '/' . basename($zipPath);
        copy($zipPath, $uploaded);
        $check($slug . ': upload', is_file($uploaded) && filesize($uploaded) > 0);

        $manifest = $manager->inspectZip($uploaded);
        $check($slug . ': validate', ($manifest['slug'] ?? null) === $slug);

        $manager->install($uploaded);
        $target = $addonsDirectory . '/' . $slug;
        $check($slug . ': install', is_dir($target) && is_file($target . '/addon.json'));

        $ran = $manager->migrate($slug, $pdo);
        if ($slug === 'credit-engine-pro') {
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
            $check($slug . ': migrate', in_array('addon_credit_wallets', $tables, true) && in_array('addon_credit_transactions', $tables, true));
        } else {
            $check($slug . ': migrate', $ran !== [] || is_file($target . '/AddonServiceProvider.php'));
        }

        $manager->activate($slug, true);
        $check($slug . ': activate', is_file($target . '/.active'));

        $manifestFile = json_decode((string) file_get_contents($target . '/manifest.json'), true);
        $addonFile = json_decode((string) file_get_contents($target . '/addon.json'), true);
        $check($slug . ': manifest.json and addon.json', is_array($manifestFile) && is_array($addonFile));

        if ($slug === 'ai-seo-writer-pro') {
            $provider = (string) file_get_contents($target . '/AddonServiceProvider.php');
            $check(
                $slug . ': three dynamic tools',
                str_contains($provider, 'AI Meta Rewriter')
                    && str_contains($provider, 'AI Blog Outline Generator')
                    && str_contains($provider, 'AI FAQ Schema Generator')
                    && str_contains($provider, 'aaf.tools.register')
            );
        } else {
            $provider = (string) file_get_contents($target . '/AddonServiceProvider.php');
            $migration = (string) file_get_contents($target . '/migrations/001_create_credit_tables.php');
            $check(
                $slug . ': hooks and credit tables',
                str_contains($provider, 'aaf.admin.menu')
                    && str_contains($provider, 'aaf.tool.access_check')
                    && str_contains($migration, 'addon_credit_wallets')
                    && str_contains($migration, 'addon_credit_transactions')
            );
        }

        $manager->activate($slug, false);
        $manager->uninstall($slug, $pdo);
        $check($slug . ': uninstall', !is_dir($target));
    } catch (Throwable $exception) {
        $check($slug . ': lifecycle', false, $exception->getMessage());
    }
}

$percent = $total === 0 ? 0 : (int) round(($passed / $total) * 100);
echo "\nPassed: {$passed}/{$total} ({$percent}%)\n";
exit($passed === $total ? 0 : 1);
