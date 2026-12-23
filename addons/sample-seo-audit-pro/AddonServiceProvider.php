<?php

declare(strict_types=1);

namespace Addons\SampleSeoAuditPro;

use AAF\Events\HookManager;

final class AddonServiceProvider
{
    public function register(HookManager $hooks): void
    {
        $hooks->addFilter('aaf.seo.meta', static function (array $meta): array {
            $meta['sample_seo_audit'] = 'enabled';
            return $meta;
        });
        $hooks->addAction('aaf.booted', static function (): void {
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
