<?php

declare(strict_types=1);

namespace App\\Services;

/**
 * Reads the administrator-managed, privacy-safe public ad-block notice.
 *
 * Detection is performed locally by the visitor's browser. This service never
 * receives or stores individual detection results.
 */
final class AdblockNoticeSettings
{
    public const DEFAULT_NOTICE = 'Please consider allowing ads on this website. Advertising helps keep our tools available.';

    /** @return array{enabled:bool,notice:string} */
    public static function read(?string $root = null): array
    {
        $defaults = ['enabled' => false, 'notice' => self::DEFAULT_NOTICE];
        $root ??= dirname(__DIR__, 2);
        $path = rtrim($root, DIRECTORY_SEPARATOR) . '/storage/adblock-settings.json';
        if (!is_file($path) || !is_readable($path)) {
            return $defaults;
        }

        $raw = file_get_contents($path);
        if (!is_string($raw) || $raw === '' || strlen($raw) > 8192) {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        $notice = is_string($decoded['notice'] ?? null) ? trim($decoded['notice']) : '';
        if ($notice === '' || mb_strlen($notice) > 500) {
            $notice = self::DEFAULT_NOTICE;
        }

        return [
            'enabled' => ($decoded['enabled'] ?? false) === true,
            'notice' => $notice,
        ];
    }
}
