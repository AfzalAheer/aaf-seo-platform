<?php

declare(strict_types=1);

namespace App\\Controllers\\Admin;

use AAF\\Http\\Request;
use AAF\\Http\\Response;

final class LocalizationController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $locales = $this->pdo->query('SELECT id, locale_code, name, is_default, is_active, updated_at FROM locales ORDER BY is_default DESC, name ASC')->fetchAll(\\PDO::FETCH_ASSOC);
        $localeId = filter_var($request->query('locale_id', null), FILTER_VALIDATE_INT);
        if (!$localeId || !in_array((int) $localeId, array_map(static fn(array $row): int => (int) $row['id'], $locales), true)) {
            $localeId = (int) ($locales[0]['id'] ?? 0);
        }
        $strings = [];
        if ($localeId > 0) {
            $statement = $this->pdo->prepare('SELECT id, message_key, translation, updated_at FROM locale_strings WHERE locale_id = ? ORDER BY message_key ASC');
            $statement->execute([(int) $localeId]);
            $strings = $statement->fetchAll(\\PDO::FETCH_ASSOC);
        }
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/localization.php';
        return $this->html('Language Catalog', 'localization', (string) ob_get_clean());
    }

    public function saveLocale(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $code = trim((string) $request->input('locale_code', ''));
        $name = trim((string) $request->input('name', ''));
        if (!preg_match('/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/', $code) || $name === '' || strlen($name) > 80) {
            return (new Response())->status(422)->json(['error' => 'Enter a valid locale code and display name.']);
        }
        $statement = $this->pdo->prepare('INSERT INTO locales (locale_code, name, is_active) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1');
        $statement->execute([$code, $name]);
        $this->audit('save', 'locale');
        return (new Response())->header('Location', '/admin/localization')->status(302)->body('');
    }

    public function saveString(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $localeId = filter_var($request->input('locale_id', null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $key = trim((string) $request->input('message_key', ''));
        $value = (string) $request->input('translation', '');
        if ($localeId === false || $localeId === null || !preg_match('/^[a-z][a-z0-9_.-]{1,119}$/', $key) || $value === '' || strlen($value) > 4000) {
            return (new Response())->status(422)->json(['error' => 'Check the locale, translation key, and value length.']);
        }
        $statement = $this->pdo->prepare('INSERT INTO locale_strings (locale_id, message_key, translation) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE translation = VALUES(translation)');
        $statement->execute([(int) $localeId, $key, $value]);
        $this->audit('save_string', 'locale');
        return (new Response())->header('Location', '/admin/localization?locale_id=' . (int) $localeId)->status(302)->body('');
    }

    public function removeString(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $id = filter_var($request->input('id', null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $localeId = filter_var($request->input('locale_id', null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null || $localeId === false || $localeId === null) return (new Response())->status(422)->json(['error' => 'A valid translation record is required.']);
        $this->pdo->prepare('DELETE FROM locale_strings WHERE id = ? AND locale_id = ?')->execute([(int) $id, (int) $localeId]);
        $this->audit('remove_string', 'locale');
        return (new Response())->header('Location', '/admin/localization?locale_id=' . (int) $localeId)->status(302)->body('');
    }
}
