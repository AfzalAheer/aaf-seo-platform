<?php

declare(strict_types=1);

namespace AAF\Theme;

use RuntimeException;
use ZipArchive;

final class ThemeManager
{
    public function __construct(private readonly string $themesDirectory, private readonly string $backupDirectory)
    {
        foreach ([$themesDirectory, $backupDirectory] as $directory) {
            if (!is_dir($directory)) {
                mkdir($directory, 0700, true);
            }
        }
    }

    public function available(): array
    {
        $themes = [];
        foreach (glob(rtrim($this->themesDirectory, '/') . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $slug = basename($directory);
            $manifest = is_file($directory . '/theme.json') ? json_decode((string) file_get_contents($directory . '/theme.json'), true) : [];
            $themes[] = is_array($manifest) ? array_merge(['slug' => $slug, 'path' => $directory], $manifest) : ['slug' => $slug, 'path' => $directory];
        }
        return $themes;
    }

    public function validateZip(string $zipPath): array
    {
        if (!is_file($zipPath) || filesize($zipPath) === false || filesize($zipPath) > 50 * 1024 * 1024) {
            throw new RuntimeException('Theme ZIP is missing or exceeds 50 MB.');
        }
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZIP support is unavailable.');
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Invalid theme ZIP.');
        }
        $manifestName = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_starts_with($name, '/') || str_contains($name, '../') || str_contains($name, "\0")) {
                $zip->close();
                throw new RuntimeException('Theme ZIP contains unsafe paths.');
            }
            if (preg_match('#(^|/)theme\.json$#', $name)) {
                $manifestName ??= $name;
            }
        }
        if ($manifestName === null) {
            $zip->close();
            throw new RuntimeException('theme.json is required.');
        }
        $manifest = json_decode((string) $zip->getFromName($manifestName), true);
        $zip->close();
        if (!is_array($manifest) || empty($manifest['slug']) || !preg_match('/^[a-z0-9-]+$/', (string) $manifest['slug'])) {
            throw new RuntimeException('Theme manifest slug is invalid.');
        }
        return $manifest;
    }

    public function preview(string $slug, array $settings = []): array
    {
        $theme = $this->find($slug);
        if ($theme === null) {
            throw new RuntimeException('Theme not found.');
        }
        return array_merge($theme, ['preview' => true, 'settings' => $this->sanitizeSettings($settings)]);
    }

    public function sanitizeSettings(array $settings): array
    {
        $brand = (string) ($settings['brand_color'] ?? '#185abd');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $brand)) {
            $brand = '#185abd';
        }
        $safeUrl = static function (mixed $value): ?string {
            $value = trim((string) $value);
            if ($value === '') {
                return null;
            }
            if (preg_match('#^(https?:)?//#', $value) || str_starts_with($value, '/')) {
                return $value;
            }
            return null;
        };
        return [
            'brand_color' => $brand,
            'logo' => $safeUrl($settings['logo'] ?? null),
            'favicon' => $safeUrl($settings['favicon'] ?? null),
            'custom_css' => (string) ($settings['custom_css'] ?? ''),
            'custom_js' => (string) ($settings['custom_js'] ?? ''),
            'header' => (string) ($settings['header'] ?? ''),
            'footer' => (string) ($settings['footer'] ?? ''),
            'sections' => is_array($settings['sections'] ?? null) ? $settings['sections'] : [],
            'direction' => (($settings['direction'] ?? 'ltr') === 'rtl') ? 'rtl' : 'ltr',
            'mode' => (($settings['mode'] ?? 'light') === 'dark') ? 'dark' : 'light',
        ];
    }

    public function brandCss(array $settings): string
    {
        $settings = $this->sanitizeSettings($settings);
        return ':root{--brand:' . $settings['brand_color'] . '}' . $settings['custom_css'];
    }

    public function backup(string $slug): string
    {
        $theme = $this->find($slug);
        if ($theme === null) {
            throw new RuntimeException('Theme not found.');
        }
        $target = rtrim($this->backupDirectory, '/') . '/' . $slug . '-' . gmdate('Ymd-His') . '.json';
        file_put_contents($target, json_encode([
            'slug' => $slug,
            'created_at' => gmdate(DATE_ATOM),
            'manifest' => $theme,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return $target;
    }

    public function restore(string $backupPath): array
    {
        $resolved = realpath($backupPath);
        $backupRoot = realpath($this->backupDirectory);
        if ($resolved === false || $backupRoot === false || !str_starts_with($resolved, rtrim($backupRoot, '/') . '/')) {
            throw new RuntimeException('Backup is outside the theme backup directory.');
        }
        $data = json_decode((string) file_get_contents($resolved), true);
        if (!is_array($data) || empty($data['slug']) || !is_array($data['manifest'])) {
            throw new RuntimeException('Invalid theme backup.');
        }
        return $data;
    }

    public function find(string $slug): ?array
    {
        foreach ($this->available() as $theme) {
            if (($theme['slug'] ?? '') === $slug) {
                return $theme;
            }
        }
        return null;
    }
}
