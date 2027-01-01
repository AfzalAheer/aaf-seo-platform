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
        $activeFile = $this->basePath() . '/storage/active-theme';
        $active = is_file($activeFile) ? trim((string) file_get_contents($activeFile)) : 'aaf-default';
        $settingsFile = $this->themeSettingsPath($active);
        if (!is_file($settingsFile)) $settingsFile = $this->basePath() . '/storage/theme-settings.json';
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
        file_put_contents($this->basePath() . '/storage/active-theme', $slug);
        $this->audit('activate', 'theme');
        return (new Response())->header('Location', '/admin/themes')->status(302)->body('');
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
        $settingsFile = $this->themeSettingsPath($active);
        $existing = is_file($settingsFile) ? json_decode((string) file_get_contents($settingsFile), true) : [];
        $settings = array_merge(is_array($existing) ? $existing : [], [
            'brand_color' => (string) $request->input('brand_color', '#185abd'),
            'logo' => (string) $request->input('logo', ''),
            'custom_css' => (string) $request->input('custom_css', ''),
            'custom_js' => (string) $request->input('custom_js', ''),
        ]);
        $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
        file_put_contents($settingsFile, json_encode($manager->sanitizeSettings($settings), JSON_PRETTY_PRINT));
        $this->audit('customize', 'theme');
        return (new Response())->header('Location', '/admin/themes')->status(302)->body('');
    }

    /** Clone an installed theme into a new independent theme directory. */
    public function clone(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        try {
            $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
            $manager->cloneTheme(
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
            return (new Response())->header('Location', '/admin/themes?cloned=1')->status(302)->body('');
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
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return (new Response())->status(422)->json(['error' => 'Theme ZIP upload required']);
        try {
            $manager = new ThemeManager($this->basePath() . '/themes', $this->basePath() . '/storage/theme-backups');
            $manifest = $manager->validateZip((string) $upload['tmp_name']);
            $slug = (string) $manifest['slug'];
            $target = $this->basePath() . '/themes/' . $slug;
            if (is_dir($target)) throw new \RuntimeException('Theme already exists');
            mkdir($target, 0700, true);
            $zip = new \ZipArchive();
            $zip->open((string) $upload['tmp_name']);
            $zip->extractTo($target);
            $zip->close();
            $this->audit('upload', 'theme');
            return (new Response())->header('Location', '/admin/themes')->status(302)->body('');
        } catch (\Throwable $e) {
            return (new Response())->status(422)->json(['error' => $e->getMessage()]);
        }
    }
}
