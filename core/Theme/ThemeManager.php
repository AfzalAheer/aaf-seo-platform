<?php

/**
 * core/Theme/ThemeManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Theme;

use RuntimeException;
use ZipArchive;

/**
 * ThemeManager class implementation.
 */
final class ThemeManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $themesDirectory, private readonly string $backupDirectory)
    {
        foreach ([$themesDirectory, $backupDirectory] as $directory) {
            if (!is_dir($directory)) {
                mkdir($directory, 0700, true);
            }
        }
    }

    /**
     * Execute the available operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the validateZip operation.
     *
     * @return mixed
     */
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

    /** Create an independent, safely staged copy of an installed theme. */
    public function cloneTheme(string $sourceSlug, string $name, string $slug, string $description = '', array $metadata = []): array
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $sourceSlug)
            || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new RuntimeException('Theme identifier is invalid.');
        }
        $name = trim($name);
        if ($name === '' || strlen($name) > 100 || strlen($description) > 500) {
            throw new RuntimeException('Theme name or description is invalid.');
        }
        $source = $this->find($sourceSlug);
        if ($source === null) {
            throw new RuntimeException('Source theme not found.');
        }
        if ($sourceSlug === $slug || $this->find($slug) !== null) {
            throw new RuntimeException('Choose a different, unused theme slug.');
        }
        $sourcePath = realpath($this->themesDirectory . '/' . $sourceSlug);
        $themesRoot = realpath($this->themesDirectory);
        if ($sourcePath === false || $themesRoot === false
            || !str_starts_with($sourcePath, rtrim($themesRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Source theme path is invalid.');
        }
        $stage = rtrim($this->themesDirectory, '/') . '/.' . $slug . '.stage-' . bin2hex(random_bytes(8));
        $target = rtrim($this->themesDirectory, '/') . '/' . $slug;
        if (!mkdir($stage, 0700, true)) {
            throw new RuntimeException('Unable to create theme staging directory.');
        }
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($sourcePath, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                $sourceItem = $item->getPathname();
                if ($item->isLink()) {
                    throw new RuntimeException('Theme contains a symbolic link and cannot be cloned.');
                }
                $relative = substr($sourceItem, strlen($sourcePath) + 1);
                $destination = $stage . '/' . $relative;
                if ($item->isDir()) {
                    if (!is_dir($destination) && !mkdir($destination, 0700, true)) {
                        throw new RuntimeException('Unable to create cloned theme directory.');
                    }
                } elseif ($item->isFile()) {
                    $parent = dirname($destination);
                    if (!is_dir($parent) && !mkdir($parent, 0700, true)) {
                        throw new RuntimeException('Unable to create cloned theme directory.');
                    }
                    if (!copy($sourceItem, $destination)) {
                        throw new RuntimeException('Unable to copy a theme file.');
                    }
                } else {
                    throw new RuntimeException('Theme contains an unsupported filesystem entry.');
                }
            }
            $manifestPath = $stage . '/theme.json';
            $manifest = is_file($manifestPath) ? json_decode((string) file_get_contents($manifestPath), true) : null;
            if (!is_array($manifest)) {
                throw new RuntimeException('Source theme has no valid theme.json manifest.');
            }
            $manifest['slug'] = $slug;
            $manifest['name'] = $name;
            $manifest['description'] = $description;
            $manifest['cloned_from'] = $sourceSlug;
            $author = trim((string) ($metadata['author'] ?? ''));
            $authorEmail = trim((string) ($metadata['author_email'] ?? ''));
            $authorWebsite = trim((string) ($metadata['author_website'] ?? ''));
            $copyright = trim((string) ($metadata['copyright'] ?? ''));
            if (strlen($author) > 100 || strlen($authorEmail) > 254 || strlen($authorWebsite) > 2048 || strlen($copyright) > 200) {
                throw new RuntimeException('Theme author metadata exceeds the allowed length.');
            }
            if ($authorEmail !== '' && filter_var($authorEmail, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('Theme author email is invalid.');
            }
            if ($authorWebsite !== '') {
                $website = parse_url($authorWebsite);
                if (!is_array($website) || !in_array(strtolower((string) ($website['scheme'] ?? '')), ['http', 'https'], true) || empty($website['host'])) {
                    throw new RuntimeException('Theme author website must be an HTTP or HTTPS URL.');
                }
            }
            if ($author !== '') $manifest['author'] = $author;
            if ($authorEmail !== '') $manifest['author_email'] = $authorEmail;
            if ($authorWebsite !== '') $manifest['author_website'] = $authorWebsite;
            if ($copyright !== '') $manifest['copyright'] = $copyright;
            $manifest['version'] = '1.0.0';
            $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
            if (file_put_contents($manifestPath, $json, LOCK_EX) === false) {
                throw new RuntimeException('Unable to write cloned theme manifest.');
            }
            if (file_exists($target) || !rename($stage, $target)) {
                throw new RuntimeException('Unable to publish cloned theme; target may already exist.');
            }
            return ['slug' => $slug, 'name' => $name, 'path' => $target, 'cloned_from' => $sourceSlug];
        } catch (\Throwable $error) {
            $this->removeTree($stage);
            throw $error;
        }
    }

    /** Remove a private staging tree without following symbolic links. */
    private function removeTree(string $path): void
    {
        if (!is_dir($path) || is_link($path)) {
            if (is_file($path) || is_link($path)) @unlink($path);
            return;
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $item) {
            $item->isDir() && !$item->isLink()
                ? $this->removeTree($item->getPathname())
                : @unlink($item->getPathname());
        }
        @rmdir($path);
    }

    /**
     * Execute the preview operation.
     *
     * @return mixed
     */
    public function preview(string $slug, array $settings = []): array
    {
        $theme = $this->find($slug);
        if ($theme === null) {
            throw new RuntimeException('Theme not found.');
        }
        return array_merge($theme, ['preview' => true, 'settings' => $this->sanitizeSettings($settings)]);
    }

    /**
     * Execute the sanitizeSettings operation.
     *
     * @return mixed
     */
    public function sanitizeSettings(array $settings): array
    {
        $color = static function (mixed $value, string $fallback): string {
            $value = (string) $value;
            return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
        };
        $safeUrl = static function (mixed $value): ?string {
            $value = trim((string) $value);
            if ($value === '') return null;
            if (preg_match('#^https?://#i', $value) || str_starts_with($value, '/')) return $value;
            return null;
        };
        $safeList = static function (mixed $value, int $limit): array {
            if (!is_array($value)) return [];
            $result = [];
            foreach ($value as $item) {
                $slug = strtolower(trim((string) $item));
                if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) && !in_array($slug, $result, true)) {
                    $result[] = $slug;
                    if (count($result) >= $limit) break;
                }
            }
            return $result;
        };
        $css = (string) ($settings['custom_css'] ?? '');
        if (strlen($css) > 20000
            || preg_match('/<\/?style|@import|expression\s*\(|javascript\s*:|behavior\s*:|url\s*\(/i', $css)) {
            $css = '';
        }
        return [
            'brand_color' => $color($settings['brand_color'] ?? null, '#10b981'),
            'secondary_color' => $color($settings['secondary_color'] ?? null, '#059669'),
            'widget_title_color' => $color($settings['widget_title_color'] ?? null, '#064e3b'),
            'footer_color_start' => $color($settings['footer_color_start'] ?? null, '#0f172a'),
            'footer_color_end' => $color($settings['footer_color_end'] ?? null, '#064e3b'),
            'logo' => $safeUrl($settings['logo'] ?? null),
            'favicon' => $safeUrl($settings['favicon'] ?? null),
            'logo_mode' => (($settings['logo_mode'] ?? 'image') === 'text') ? 'text' : 'image',
            'logo_text' => mb_substr(trim((string) ($settings['logo_text'] ?? '')), 0, 80),
            'sidebar_position' => (($settings['sidebar_position'] ?? 'left') === 'right') ? 'right' : 'left',
            'show_language_switcher' => !empty($settings['show_language_switcher']),
            'show_home_search' => array_key_exists('show_home_search', $settings) ? !empty($settings['show_home_search']) : true,
            'show_sidebar_search' => !empty($settings['show_sidebar_search']),
            'show_browse_more' => array_key_exists('show_browse_more', $settings) ? !empty($settings['show_browse_more']) : true,
            'popular_tools' => $safeList($settings['popular_tools'] ?? [], 20),
            'footer_tools' => $safeList($settings['footer_tools'] ?? [], 5),
            'about_us' => mb_substr(trim((string) ($settings['about_us'] ?? '')), 0, 3000),
            'custom_css' => $css,
            'header' => mb_substr((string) ($settings['header'] ?? ''), 0, 2000),
            'footer' => mb_substr((string) ($settings['footer'] ?? ''), 0, 2000),
            'sections' => is_array($settings['sections'] ?? null) ? $settings['sections'] : [],
            'direction' => (($settings['direction'] ?? 'ltr') === 'rtl') ? 'rtl' : 'ltr',
            'mode' => (($settings['mode'] ?? 'light') === 'dark') ? 'dark' : 'light',
        ];
    }

    /**
     * Execute the brandCss operation.
     *
     * @return mixed
     */
    public function brandCss(array $settings): string
    {
        $settings = $this->sanitizeSettings($settings);
        return ':root{--brand:' . $settings['brand_color'] . '}' . $settings['custom_css'];
    }

    /**
     * Execute the backup operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the restore operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the find operation.
     *
     * @return mixed
     */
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
