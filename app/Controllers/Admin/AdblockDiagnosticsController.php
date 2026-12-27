<?php

declare(strict_types=1);

namespace App\\Controllers\\Admin;

use AAF\\Http\\Request;
use AAF\\Http\\Response;

final class AdblockDiagnosticsController extends AdminControllerBase
{
    private function root(): string
    {
        return dirname(__DIR__, 3);
    }

    /** @return array{enabled:bool,notice:string} */
    private function settings(): array
    {
        $defaults = [
            'enabled' => false,
            'notice' => 'Please consider allowing ads on this website. Advertising helps keep our tools available.',
        ];
        $path = $this->root() . '/storage/adblock-settings.json';
        if (!is_file($path) || !is_readable($path)) {
            return $defaults;
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            return $defaults;
        }
        return [
            'enabled' => ($decoded['enabled'] ?? false) === true,
            'notice' => is_string($decoded['notice'] ?? null)
                ? mb_substr($decoded['notice'], 0, 500)
                : $defaults['notice'],
        ];
    }

    public function index(Request $request): Response
    {
        $settings = $this->settings();
        $token = $this->security?->csrfToken() ?? '';
        ob_start();
        include $this->root() . '/resources/views/admin/adblock-detection.php';
        return $this->html('Adblock Detection', 'adblock-diagnostics', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }

        $notice = trim((string) $request->input('notice', ''));
        if ($notice === '' || mb_strlen($notice) > 500) {
            return (new Response())->status(422)->body('Notice must contain between 1 and 500 characters.');
        }

        $settings = [
            'enabled' => (string) $request->input('enabled', '') === '1',
            'notice' => $notice,
        ];
        $directory = $this->root() . '/storage';
        if (!is_dir($directory) || !is_writable($directory)) {
            return (new Response())->status(500)->body('Settings storage is not writable.');
        }

        $target = $directory . '/adblock-settings.json';
        $temporary = tempnam($directory, '.adblock-');
        if ($temporary === false) {
            return (new Response())->status(500)->body('Unable to prepare settings file.');
        }
        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $written = $json !== false && file_put_contents($temporary, $json . PHP_EOL, LOCK_EX) !== false;
        if (!$written || !rename($temporary, $target)) {
            @unlink($temporary);
            return (new Response())->status(500)->body('Unable to save adblock settings.');
        }

        @chmod($target, 0640);
        $this->audit('update', 'adblock_settings');
        return (new Response())->header('Location', '/admin/adblock-diagnostics')->status(302)->body('');
    }
}
