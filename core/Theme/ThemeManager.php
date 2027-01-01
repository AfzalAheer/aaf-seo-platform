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
        return $this->inspectThemeZip($zipPath)['manifest'];
    }

    /** Validate and install a theme archive through private staging and atomic publication. */
    public function installZip(string $zipPath): array
    {
        $inspection = $this->inspectThemeZip($zipPath);
        $manifest = $inspection['manifest'];
        $slug = (string) $manifest['slug'];
        $target = rtrim($this->themesDirectory, '/') . '/' . $slug;
        if ($this->find($slug) !== null || file_exists($target) || is_link($target)) {
            throw new RuntimeException('Theme already exists.');
        }
        $root = realpath($this->themesDirectory);
        if ($root === false) throw new RuntimeException('Theme directory is unavailable.');
        $stage = $root . '/.' . $slug . '.import-' . bin2hex(random_bytes(8));
        if (!mkdir($stage, 0700, true)) throw new RuntimeException('Unable to create private theme import staging directory.');

        $zip = new ZipArchive();
        try {
            if ($zip->open($zipPath) !== true) throw new RuntimeException('Theme ZIP could not be reopened.');
            foreach ($inspection['entries'] as $entry) {
                $destination = $stage . '/' . $entry['name'];
                if ($entry['directory']) {
                    if (!is_dir($destination) && !mkdir($destination, 0700, true) && !is_dir($destination)) {
                        throw new RuntimeException('Unable to create a theme package directory.');
                    }
                    continue;
                }
                $parent = dirname($destination);
                if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
                    throw new RuntimeException('Unable to create a theme package directory.');
                }
                $stream = $zip->getStream($entry['archive_name']);
                if (!is_resource($stream)) throw new RuntimeException('A theme package file could not be read.');
                $output = @fopen($destination, 'xb');
                if (!is_resource($output)) {
                    fclose($stream);
                    throw new RuntimeException('A theme package destination could not be created.');
                }
                $written = stream_copy_to_stream($stream, $output, $entry['size'] + 1);
                fclose($stream);
                fclose($output);
                if ($written === false || $written !== $entry['size']) {
                    throw new RuntimeException('A theme package file was incomplete or exceeded its declared size.');
                }
                @chmod($destination, 0640);
            }
            $zip->close();
            $stagedManifest = json_decode((string) file_get_contents($stage . '/theme.json'), true);
            if (!is_array($stagedManifest) || ($stagedManifest['slug'] ?? null) !== $slug) {
                throw new RuntimeException('Theme manifest changed during import.');
            }
            if (file_exists($target) || is_link($target) || !rename($stage, $target)) {
                throw new RuntimeException('Unable to publish theme package; target may already exist.');
            }
            return ['slug' => $slug, 'name' => (string) ($manifest['name'] ?? $slug), 'path' => $target];
        } catch (\Throwable $error) {
            @$zip->close();
            $this->removeTree($stage);
            throw $error;
        }
    }

    /** Inspect a theme ZIP without extracting it. */
    private function inspectThemeZip(string $zipPath): array
    {
        $archiveSize = is_file($zipPath) ? filesize($zipPath) : false;
        if ($archiveSize === false || $archiveSize < 1 || $archiveSize > 50 * 1024 * 1024) {
            throw new RuntimeException('Theme ZIP is missing or exceeds 50 MB.');
        }
        if (!class_exists(ZipArchive::class)) throw new RuntimeException('ZIP support is unavailable.');
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) throw new RuntimeException('Invalid theme ZIP.');
        try {
            if ($zip->numFiles < 1 || $zip->numFiles > 1000) {
                throw new RuntimeException('Theme ZIP must contain between 1 and 1,000 entries.');
            }
            $entries = [];
            $seen = [];
            $totalSize = 0;
            $manifestName = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $rawName = $zip->getNameIndex($i);
                if (!is_array($stat) || !is_string($rawName) || $rawName === '') {
                    throw new RuntimeException('Theme ZIP contains an unreadable entry.');
                }
                $directory = str_ends_with($rawName, '/');
                $name = str_replace('\\', '/', $rawName);
                if (str_starts_with($name, '/') || str_contains($name, "\0") || preg_match('/^[A-Za-z]:/', $name)) {
                    throw new RuntimeException('Theme ZIP contains an unsafe absolute path.');
                }
                $segments = explode('/', rtrim($name, '/'));
                if ($segments === [] || in_array('', $segments, true) || in_array('.', $segments, true) || in_array('..', $segments, true)) {
                    throw new RuntimeException('Theme ZIP contains an unsafe path segment.');
                }
                foreach ($segments as $segment) {
                    if (preg_match('/[\x00-\x1F\x7F]/', $segment)) throw new RuntimeException('Theme ZIP contains invalid path characters.');
                }
                $normalized = implode('/', $segments);
                if (isset($seen[$normalized])) throw new RuntimeException('Theme ZIP contains duplicate paths.');
                $seen[$normalized] = true;

                $opsys = 0;
                $attributes = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX) {
                    if (((($attributes >> 16) & 0170000) === 0120000)) {
                        throw new RuntimeException('Theme ZIP contains a symbolic link.');
                    }
                }
                $size = (int) ($stat['size'] ?? 0);
                $compressed = (int) ($stat['comp_size'] ?? 0);
                if ($size < 0 || $size > 20 * 1024 * 1024) throw new RuntimeException('A theme ZIP file exceeds the 20 MB per-file limit.');
                $totalSize += $size;
                if ($totalSize > 100 * 1024 * 1024) throw new RuntimeException('Theme ZIP exceeds the 100 MB uncompressed limit.');
                if (!$directory && $size > 1024 * 1024 && ($compressed < 1 || $size / max(1, $compressed) > 100)) {
                    throw new RuntimeException('Theme ZIP contains a suspicious compression ratio.');
                }
                if (!$directory && $normalized === 'theme.json') {
                    $manifestName = $rawName;
                    if ($size > 64 * 1024) throw new RuntimeException('Theme manifest exceeds 64 KB.');
                }
                $entries[] = ['name' => $normalized, 'archive_name' => $rawName, 'directory' => $directory, 'size' => $size];
            }
            if ($manifestName === null) throw new RuntimeException('A root-level theme.json manifest is required.');
            $manifest = json_decode((string) $zip->getFromName($manifestName), true);
            if (!is_array($manifest) || empty($manifest['slug'])
                || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $manifest['slug'])) {
                throw new RuntimeException('Theme manifest slug is invalid.');
            }
            return ['manifest' => $manifest, 'entries' => $entries];
        } finally {
            $zip->close();
        }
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
        $logoHtml = (string) ($settings['logo_html'] ?? '');
        $logoHtml = preg_replace('#<(script|style|iframe)\b[^>]*>.*?</\1>#is', '', $logoHtml) ?? '';
        $logoHtml = strip_tags($logoHtml, '<strong><em><b><i><span><br>');
        $logoHtml = preg_replace('/<(\\/?)(strong|em|b|i|span|br)\\b[^>]*>/i', '<$1$2>', $logoHtml) ?? '';
        $logoHtml = mb_substr($logoHtml, 0, 500, 'UTF-8');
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
            'logo_mode' => in_array(($settings['logo_mode'] ?? 'image'), ['text', 'html'], true) ? (string) $settings['logo_mode'] : 'image',
            'logo_text' => mb_substr(trim((string) ($settings['logo_text'] ?? '')), 0, 80),
            'logo_html' => $logoHtml,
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
