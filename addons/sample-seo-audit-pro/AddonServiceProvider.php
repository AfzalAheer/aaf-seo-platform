<?php

declare(strict_types=1);

namespace Addons\SampleSeoAuditPro;

use AAF\Container\Container;
use AAF\Container\ServiceProvider;
use AAF\Events\HookManager;

/**
 * Demonstration AddonsAF provider using the framework service-provider contract.
 */
final class AddonServiceProvider extends ServiceProvider
{
    public function register(Container $container): void
    {
        $hooks = $container->get(HookManager::class);
        $hooks->addFilter('aaf.seo.meta', static function (array $meta): array {
            $meta['sample_seo_audit'] = 'enabled';
            return $meta;
        });
    }

    public function boot(Container $container): void
    {
        $container->get(HookManager::class)->addAction('aaf.booted', static function (): void {
            // Add-on boot hook: no core or application files are modified.
        });
    }

    public function settings(): array
    {
        return [
            'enabled' => true,
            'audit_mode' => 'basic',
        ];
    }
}
