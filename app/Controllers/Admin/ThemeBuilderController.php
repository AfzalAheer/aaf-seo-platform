<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Theme\ThemeManager;
use App\Services\ThemeContentBuilder;
use App\Services\ThemePresetRegistry;
use RuntimeException;
use Throwable;

final class ThemeBuilderController extends AdminControllerBase
{
    private function basePath(): string
    {
        return dirname(__DIR__, 3);
    }

    private function activeThemeSlug(): string
    {
        $activeFile = $this->basePath() . '/storage/active-theme';
        return is_file($activeFile) ? trim((string) file_get_contents($activeFile)) : 'aaf-default';
    }

    private function themeSettingsPath(?string $slug = null): string
    {
        $base = $this->basePath();
        $slug = $slug ?? $this->activeThemeSlug();
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new RuntimeException('Theme identifier is invalid.');
        }
        $manager = new ThemeManager($base . '/themes', $base . '/storage/theme-backups');
        if ($manager->find($slug) === null) {
            throw new RuntimeException('Selected theme is not installed.');
        }
        $root = realpath($base . '/themes');
        $theme = realpath($base . '/themes/' . $slug);
        if ($root === false || $theme === false || !str_starts_with($theme, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Theme directory is not available.');
        }
        return $theme . '/theme-settings.json';
    }

    public function index(Request $request): Response
    {
        $activeThemeSlug = $this->activeThemeSlug();
        $requestedThemeSlug = trim((string) $request->query('theme_slug', $request->query('edit', '')));
        $themeManager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
        $editingThemeSlug = $requestedThemeSlug !== '' && $themeManager->find($requestedThemeSlug) !== null ? $requestedThemeSlug : $activeThemeSlug;
        $scriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
        $appBasePath = '';
        if (is_string($scriptPath) && preg_match('~^(.*?)/index\\.php$~D', $scriptPath, $matches) === 1) {
            $appBasePath = rtrim((string) $matches[1], '/');
        } else {
            $appBasePath = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
        }
        if ($appBasePath !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $appBasePath) !== 1) $appBasePath = '';
        $appUrl = $appBasePath;
        $themePreviewUrl = $appUrl . '/theme-preview?slug=' . rawurlencode($editingThemeSlug);
        $settingsFile = $this->themeSettingsPath($editingThemeSlug);
        $settings = is_file($settingsFile) ? json_decode((string) file_get_contents($settingsFile), true) : [];
        $settings = is_array($settings) ? $settings : [];
        try {
            $sections = (new ThemeContentBuilder())->sanitize($settings['sections'] ?? []);
        } catch (Throwable $exception) {
            error_log('[AAF theme builder] Invalid saved section data: ' . $exception->getMessage());
            $sections = [];
        }
        $sectionsJson = json_encode($sections, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $presets = (new ThemePresetRegistry())->all();
        ob_start();
        include $this->basePath() . '/resources/views/admin/theme-builder.php';
        return $this->html('Theme Builder', 'theme-builder', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $raw = (string) $request->input('sections_json', '[]');
        if (strlen($raw) > 30000) {
            return (new Response())->status(422)->json(['error' => 'Theme sections exceed the allowed size.']);
        }

        try {
            $decoded = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            $sections = (new ThemeContentBuilder())->sanitize($decoded);
        } catch (Throwable $exception) {
            return (new Response())->status(422)->json(['error' => 'Invalid theme section data: ' . $exception->getMessage()]);
        }

        $basePath = $this->basePath();
        $storage = $basePath . '/storage';
        $targetSlug = trim((string) $request->input('theme_slug', $this->activeThemeSlug()));
        $target = $this->themeSettingsPath($targetSlug);
        if (is_link($storage) || is_link($target)) {
            throw new RuntimeException('Theme settings storage path is not safe.');
        }
        $existing = is_file($target) ? json_decode((string) file_get_contents($target), true) : [];
        if ($targetSlug === $this->activeThemeSlug() && !is_file($target)) {
            $legacySettingsFile = $storage . '/theme-settings.json';
            if (is_link($legacySettingsFile)) throw new RuntimeException('Legacy theme settings file cannot be a symbolic link.');
            if (is_file($legacySettingsFile)) $existing = json_decode((string) file_get_contents($legacySettingsFile), true);
        }
        $existing = is_array($existing) ? $existing : [];
        $manager = new ThemeManager($basePath . '/themes', $storage . '/theme-backups');
        $settings = $manager->sanitizeSettings(array_merge($existing, ['sections' => $sections]));
        $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (@file_put_contents($temporary, $json . "\n", LOCK_EX) === false
            || !@chmod($temporary, 0600)
            || !@rename($temporary, $target)) {
            if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
            return (new Response())->status(503)->json(['error' => 'Unable to save theme sections.']);
        }
        $this->audit('save_sections', 'theme');
        return (new Response())->header('Location', '/admin/themes/builder?theme_slug=' . rawurlencode($targetSlug) . '&saved=1')->status(302)->body('');
    }

    public function applyPreset(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $presetKey = trim((string)$request->input('preset', ''));
        try {
            $sections = (new ThemePresetRegistry())->get($presetKey);
        } catch (Throwable $exception) {
            return (new Response())->status(422)->json(['error' => 'Select one of the available safe presets.']);
        }

        $basePath = $this->basePath();
        $storage = $basePath . '/storage';
        $targetSlug = trim((string) $request->input('theme_slug', $this->activeThemeSlug()));
        $target = $this->themeSettingsPath($targetSlug);
        if (is_link($storage) || is_link($target)) {
            throw new RuntimeException('Theme settings storage path is not safe.');
        }
        $existing = is_file($target) ? json_decode((string) file_get_contents($target), true) : [];
        if ($targetSlug === $this->activeThemeSlug() && !is_file($target)) {
            $legacySettingsFile = $storage . '/theme-settings.json';
            if (is_link($legacySettingsFile)) throw new RuntimeException('Legacy theme settings file cannot be a symbolic link.');
            if (is_file($legacySettingsFile)) $existing = json_decode((string) file_get_contents($legacySettingsFile), true);
        }
        $existing = is_array($existing) ? $existing : [];
        $manager = new ThemeManager($basePath . '/themes', $storage . '/theme-backups');
        $settings = $manager->sanitizeSettings(array_merge($existing, ['sections' => $sections]));
        $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (@file_put_contents($temporary, $json . "\n", LOCK_EX) === false
            || !@chmod($temporary, 0600)
            || !@rename($temporary, $target)) {
            if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
            return (new Response())->status(503)->json(['error' => 'Unable to apply the selected theme preset.']);
        }
        $this->audit('apply_preset', 'theme');
        return (new Response())->header('Location', '/admin/themes/builder?saved=1')->status(302)->body('');
    }

}
