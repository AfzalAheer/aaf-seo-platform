<?php

/**
 * addons/sample-seo-audit-pro/AddonServiceProvider.php component for the AAF platform.
 */

declare(strict_types=1);

namespace Addons\SampleSeoAuditPro;

use AAF\Events\HookManager;

/**
 * AddonServiceProvider class implementation.
 */
final class AddonServiceProvider
{
    /**
     * Execute the register operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the settings operation.
     *
     * @return mixed
     */
    public function settings(): array
    {
        return [
            'enabled' => true,
            'audit_mode' => 'basic',
        ];
    }
}
