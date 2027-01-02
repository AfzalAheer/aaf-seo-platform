<?php

/**
 * app/Controllers/Admin/ThemeController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Theme\ThemeManager;

/**
 * ThemeController class implementation.
 */
final class ThemeController extends AdminControllerBase
{
    /**
     * Execute the basePath operation.
     *
     * @return mixed
     */
    private function basePath(): string { return dirname(__DIR__, 3); }

    private function themeSettingsPath(string $slug): string
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new \RuntimeException('Active theme identifier is invalid.');
        }
        $root = realpath($this->basePath() . '/themes');
        $theme = realpath($this->basePath() . '/themes/' . $slug);
        if ($root === false || $theme === false || !str_starts_with($theme, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            throw new \RuntimeException('Active theme directory is not available.');
        }
        return $theme . '/theme-settings.json';
    }

    /**
     * Execute the index operation.
     *
     * @return mixed
     */
    public function index(Request $request): Response
    {
        $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
        $themes = $manager->available();
        $toolOptions = [];
        try {
            $toolOptions = $this->pdo->query('SELECT slug, name FROM tools WHERE is_active = 1 AND maintenance_mode = 0 ORDER BY sort_order ASC, name ASC')->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $exception) {
            error_log('[AAF theme tool picker] ' . $exception->getMessage());
        }
        $activeFile = $this->basePath() . '/storage/active-theme';
        $active = is_file($activeFile) ? trim((string) file_get_contents($activeFile)) : 'aaf-default';
        $requestedEdit = trim((string) $request->query('edit', ''));
        $editingThemeSlug = $requestedEdit !== '' && $manager->find($requestedEdit) !== null ? $requestedEdit : $active;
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
        if ($editingThemeSlug === $active && !is_file($settingsFile)) $settingsFile = $this->basePath() . '/storage/theme-settings.json';
        $settings = is_file($settingsFile) ? (json_decode((string) file_get_contents($settingsFile), true) ?: []) : [];
        $token = $this->security?->csrfToken() ?? '';
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/themes.php';
        return $this->html('Theme Manager', 'themes', (string) ob_get_clean());
    }

    /**
     * Execute the activate operation.
     *
     * @return mixed
     */
    public function activate(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $slug = (string) $request->input('slug', '');
        $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
        if ($manager->find($slug) === null) return (new Response())->status(422)->json(['error' => 'Theme not found']);
        $storage = $this->basePath() . '/storage';
        $activeFile = $storage . '/active-theme';
        if (is_link($storage) || is_link($activeFile) || !is_dir($storage)) {
            return (new Response())->status(503)->json(['error' => 'Active theme storage path is unavailable or unsafe.']);
        }
        $temporary = $activeFile . '.' . bin2hex(random_bytes(8)) . '.tmp';
        if (@file_put_contents($temporary, $slug . "\n", LOCK_EX) === false
            || !@chmod($temporary, 0600)
            || !@rename($temporary, $activeFile)) {
            if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
            return (new Response())->status(503)->json(['error' => 'Unable to activate the selected theme.']);
        }
        $this->audit('activate', 'theme');
        return (new Response())->header('Location', '/admin/themes?edit=' . rawurlencode($slug) . '#theme-edit')->status(302)->body('');
    }

    /**
     * Execute the customize operation.
     *
     * @return mixed
     */
    public function customize(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $activeFile = $this->basePath() . '/storage/active-theme';
        $active = is_file($activeFile) ? trim((string) file_get_contents($activeFile)) : 'aaf-default';
        $targetSlug = trim((string) $request->input('theme_slug', $active));
        $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
        if ($manager->find($targetSlug) === null) return (new Response())->status(422)->json(['error' => 'Select an installed theme to edit.']);
        $settingsFile = $this->themeSettingsPath($targetSlug);
        if (is_link($settingsFile)) return (new Response())->status(503)->json(['error' => 'Theme settings file cannot be a symbolic link.']);
        $existing = is_file($settingsFile) ? json_decode((string) file_get_contents($settingsFile), true) : [];
        if ($targetSlug === $active && !is_file($settingsFile)) {
            $legacySettingsFile = $this->basePath() . '/storage/theme-settings.json';
            if (is_link($legacySettingsFile)) return (new Response())->status(503)->json(['error' => 'Legacy theme settings file cannot be a symbolic link.']);
            if (is_file($legacySettingsFile)) $existing = json_decode((string) file_get_contents($legacySettingsFile), true);
        }
        $existing = is_array($existing) ? $existing : [];
        $uploadedPaths = [];
        $uploadImage = function (string $field) use ($targetSlug, &$uploadedPaths): ?string {
            $file = $_FILES[$field] ?? null;
            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))
                || (int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 2 * 1024 * 1024) {
                throw new \RuntimeException('Theme image must be a valid upload under 2 MB.');
            }
            $tmp = (string) $file['tmp_name'];
            $info = @getimagesize($tmp);
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $types = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
            if (!is_array($info) || !isset($types[$mime])
                || (int) ($info[0] ?? 0) < 1 || (int) ($info[1] ?? 0) < 1
                || (int) $info[0] > 8192 || (int) $info[1] > 8192
                || ((int) $info[0] * (int) $info[1]) > 25000000) {
                throw new \RuntimeException('Only valid PNG, JPEG, WEBP or GIF images up to 25 megapixels are accepted.');
            }

            $themesRoot = realpath($this->basePath() . '/themes');
            $themeRoot = realpath($this->basePath() . '/themes/' . $targetSlug);
            if ($themesRoot === false || $themeRoot === false
                || !str_starts_with($themeRoot, rtrim($themesRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                throw new \RuntimeException('Active theme upload directory is not safe.');
            }
            $assets = $themeRoot . '/assets';
            if (is_link($assets) || (!is_dir($assets) && !mkdir($assets, 0750, true) && !is_dir($assets))) {
                throw new \RuntimeException('Theme assets directory is unavailable or unsafe.');
            }
            $assetsReal = realpath($assets);
            if ($assetsReal === false || !str_starts_with($assetsReal, rtrim($themeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                throw new \RuntimeException('Theme assets directory is outside the active theme.');
            }
            $directory = $assetsReal . '/uploads';
            if (is_link($directory) || (file_exists($directory) && !is_dir($directory))) {
                throw new \RuntimeException('Theme upload directory is not safe.');
            }
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
                throw new \RuntimeException('Unable to create theme upload directory.');
            }
            $directoryReal = realpath($directory);
            if ($directoryReal === false || !str_starts_with($directoryReal, rtrim($themeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                throw new \RuntimeException('Theme upload directory is outside the active theme.');
            }
            $filename = $field . '-' . bin2hex(random_bytes(12)) . '.' . $types[$mime];
            $destination = $directoryReal . '/' . $filename;
            if (!move_uploaded_file($tmp, $destination)) {
                throw new \RuntimeException('Unable to store theme image.');
            }
            @chmod($destination, 0644);
            $uploadedPaths[] = $destination;
            return '/themes/' . $targetSlug . '/assets/uploads/' . $filename;
        };
        try {
            $uploadedLogo = $uploadImage('logo_file');
            $uploadedFavicon = $uploadImage('favicon_file');
        } catch (\Throwable $error) {
            foreach ($uploadedPaths as $uploadedPath) if (is_file($uploadedPath) && !is_link($uploadedPath)) @unlink($uploadedPath);
            return (new Response())->status(422)->json(['error' => $error->getMessage()]);
        }
        $popularToolsInput = $request->input('popular_tools', []);
        $footerToolsInput = $request->input('footer_tools', []);
        if (!is_array($popularToolsInput)) $popularToolsInput = explode(',', (string) $popularToolsInput);
        if (!is_array($footerToolsInput)) $footerToolsInput = explode(',', (string) $footerToolsInput);
        $settings = array_merge($existing, [
            'brand_color' => (string) $request->input('brand_color', '#10b981'),
            'secondary_color' => (string) $request->input('secondary_color', '#059669'),
            'widget_title_color' => (string) $request->input('widget_title_color', '#064e3b'),
            'footer_color_start' => (string) $request->input('footer_color_start', '#0f172a'),
            'footer_color_end' => (string) $request->input('footer_color_end', '#064e3b'),
            'logo' => $uploadedLogo ?? (string) $request->input('logo', ($existing['logo'] ?? '')),
            'favicon' => $uploadedFavicon ?? (string) $request->input('favicon', ($existing['favicon'] ?? '')),
            'logo_mode' => (string) $request->input('logo_mode', 'image'),
            'logo_text' => (string) $request->input('logo_text', ''),
            'logo_html' => (string) $request->input('logo_html', ''),
            'sidebar_position' => (string) $request->input('sidebar_position', 'left'),
            'show_language_switcher' => $request->input('show_language_switcher', '') === '1',
            'show_home_search' => $request->input('show_home_search', '') === '1',
            'show_sidebar_search' => $request->input('show_sidebar_search', '') === '1',
            'show_browse_more' => $request->input('show_browse_more', '') === '1',
            'popular_tools' => $popularToolsInput,
            'footer_tools' => $footerToolsInput,
            'about_us' => (string) $request->input('about_us', ''),
            'direction' => (string) $request->input('direction', 'ltr'),
            'mode' => (string) $request->input('mode', 'light'),
            'custom_css' => (string) $request->input('custom_css', ''),
        ]);
        $json = json_encode($manager->sanitizeSettings($settings), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $temporary = $settingsFile . '.' . bin2hex(random_bytes(8)) . '.tmp';
        if (@file_put_contents($temporary, $json . "\n", LOCK_EX) === false
            || !@chmod($temporary, 0600)
            || !@rename($temporary, $settingsFile)) {
            if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
            foreach ($uploadedPaths as $uploadedPath) if (is_file($uploadedPath) && !is_link($uploadedPath)) @unlink($uploadedPath);
            return (new Response())->status(503)->json(['error' => 'Unable to save theme appearance settings.']);
        }
        $this->audit('customize', 'theme');
        return (new Response())->header('Location', '/admin/themes')->status(302)->body('');
    }

    /** Clone an installed theme into a new independent theme directory. */
    public function clone(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        try {
            $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
            $cloned = $manager->cloneTheme(
                trim((string) $request->input('source_slug', '')),
                trim((string) $request->input('name', '')),
                strtolower(trim((string) $request->input('slug', ''))),
                trim((string) $request->input('description', '')),
                [
                    'author' => trim((string) $request->input('author', '')),
                    'author_email' => trim((string) $request->input('author_email', '')),
                    'author_website' => trim((string) $request->input('author_website', '')),
                    'copyright' => trim((string) $request->input('copyright', '')),
                ]
            );
            $this->audit('clone', 'theme');
            return (new Response())->header('Location', '/admin/themes?edit=' . rawurlencode($cloned['slug']) . '#theme-edit')->status(302)->body('');
        } catch (\Throwable $e) {
            return (new Response())->status(422)->json(['error' => $e->getMessage()]);
        }
    }

    /**
     * Execute the upload operation.
     *
     * @return mixed
     */
    public function upload(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $upload = $_FILES['theme'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))
            || (int) ($upload['size'] ?? 0) < 1
            || (int) $upload['size'] > 50 * 1024 * 1024) {
            return (new Response())->status(422)->json(['error' => 'A valid theme ZIP upload under 50 MB is required.']);
        }
        try {
            $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
            $installed = $manager->installZip((string) $upload['tmp_name']);
            $this->audit('upload', 'theme');
            return (new Response())->header('Location', '/admin/themes?installed=' . rawurlencode($installed['slug']))->status(302)->body('');
        } catch (\Throwable $e) {
            return (new Response())->status(422)->json(['error' => $e->getMessage()]);
        }
    }
}
