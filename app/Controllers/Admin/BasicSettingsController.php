<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class BasicSettingsController extends AdminControllerBase
{
    private const GROUP = 'site';
    private const DEFAULTS = [
        'title' => '',
        'description' => '',
        'keywords' => '',
        'site_name' => '',
        'email' => '',
        'copyright' => '',
        'google_analytics_id' => '',
        'force_https' => '0',
        'force_www' => '0',
        'social_links' => '{}',
    ];

    /** @return array<string,string> */
    private function readSettings(): array
    {
        $settings = self::DEFAULTS;
        $statement = $this->pdo->prepare('SELECT `key`, `value` FROM settings WHERE `group` = ?');
        $statement->execute([self::GROUP]);
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $key = (string) ($row['key'] ?? '');
            if (array_key_exists($key, $settings)) {
                $settings[$key] = (string) ($row['value'] ?? '');
            }
        }
        return $settings;
    }

    public function index(Request $request): Response
    {
        $settings = $this->readSettings();
        $socialLinks = json_decode($settings['social_links'], true);
        if (!is_array($socialLinks)) {
            $socialLinks = [];
        }
        $token = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/basic-settings.php';
        return $this->html('Basic Site Settings', 'basic-settings', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }

        $input = $request->input('site', []);
        if (!is_array($input)) {
            return (new Response())->status(422)->body('Invalid settings payload.');
        }

        $limits = [
            'title' => 160,
            'description' => 500,
            'keywords' => 1000,
            'site_name' => 120,
            'email' => 254,
            'copyright' => 200,
            'google_analytics_id' => 32,
        ];
        $values = [];
        foreach ($limits as $key => $max) {
            $value = trim((string) ($input[$key] ?? ''));
            if (strlen($value) > $max) {
                return (new Response())->status(422)->body('The ' . $key . ' field is too long.');
            }
            $values[$key] = $value;
        }

        if ($values['email'] !== '' && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            return (new Response())->status(422)->body('Enter a valid site contact email address.');
        }
        if ($values['google_analytics_id'] !== '' && !preg_match('/^(G-[A-Z0-9]{4,20}|GT-[A-Z0-9]{4,20}|UA-[0-9]{4,}-[0-9]+)$/i', $values['google_analytics_id'])) {
            return (new Response())->status(422)->body('Enter a valid Google Analytics measurement ID, not a script or HTML snippet.');
        }

        $socialInput = $input['social'] ?? [];
        if (!is_array($socialInput)) {
            return (new Response())->status(422)->body('Invalid social links.');
        }
        $social = [];
        foreach (['facebook', 'x', 'instagram', 'youtube', 'linkedin', 'github'] as $network) {
            $url = trim((string) ($socialInput[$network] ?? ''));
            if ($url === '') {
                $social[$network] = '';
                continue;
            }
            if (strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false
                || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
                return (new Response())->status(422)->body('Social links must be valid HTTPS URLs.');
            }
            $social[$network] = $url;
        }

        $values['force_https'] = (string) ($input['force_https'] ?? '') === '1' ? '1' : '0';
        $values['force_www'] = (string) ($input['force_www'] ?? '') === '1' ? '1' : '0';
        $values['social_links'] = json_encode($social, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        try {
            $this->pdo->beginTransaction();
            $statement = $this->pdo->prepare(
                'INSERT INTO settings (`group`, `key`, `value`, is_encrypted, autoload)
                 VALUES (?, ?, ?, 0, 1)
                 ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), is_encrypted = 0, autoload = 1'
            );
            foreach ($values as $key => $value) {
                $statement->execute([self::GROUP, $key, $value]);
            }
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AAF basic site settings] ' . $exception->getMessage());
            return (new Response())->status(500)->body('Unable to save site settings. Please check the application log.');
        }

        $this->audit('update', 'site_settings');
        $_SESSION['_flash'] = 'Basic site settings saved successfully.';
        return (new Response())->header('Location', '/admin/basic-settings')->status(302)->body('');
    }
}
