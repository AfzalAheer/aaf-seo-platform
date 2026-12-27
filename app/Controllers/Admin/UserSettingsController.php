<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\UserPreferenceRepository;
use DateTimeZone;

final class UserSettingsController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $users = $this->pdo->query('SELECT id, name, email FROM users ORDER BY id DESC LIMIT 200')->fetchAll(\PDO::FETCH_ASSOC);
        $locales = $this->pdo->query('SELECT locale_code, name FROM locales WHERE is_active = 1 ORDER BY name ASC')->fetchAll(\PDO::FETCH_ASSOC);
        $userId = filter_var($request->query('user_id', null), FILTER_VALIDATE_INT);
        $availableIds = array_map(static fn(array $user): int => (int)$user['id'], $users);
        if (!$userId || !in_array((int)$userId, $availableIds, true)) $userId = (int)($availableIds[0] ?? 0);
        $selectedUser = null;
        foreach ($users as $user) if ((int)$user['id'] === (int)$userId) $selectedUser = $user;
        $preferences = $userId > 0 ? (new UserPreferenceRepository())->getForUser($this->pdo, (int)$userId) : [];
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $timezones = DateTimeZone::listIdentifiers();
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/user-settings.php';
        return $this->html('User Preferences', 'user-settings', (string)ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $userId = filter_var($request->input('user_id', null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false || $userId === null) return (new Response())->status(422)->json(['error' => 'A valid user is required.']);
        $userCheck = $this->pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
        $userCheck->execute([(int)$userId]);
        if (!$userCheck->fetchColumn()) return (new Response())->status(404)->json(['error' => 'User not found.']);

        $themeMode = (string)$request->input('theme_mode', 'system');
        $locale = trim((string)$request->input('locale', 'en'));
        $emailNotifications = (string)$request->input('email_notifications', '0');
        $compactMode = (string)$request->input('compact_mode', '0');
        $timezone = trim((string)$request->input('timezone', 'UTC'));
        if (!in_array($themeMode, ['light', 'dark', 'system'], true)
            || !preg_match('/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/', $locale)
            || !in_array($emailNotifications, ['0', '1'], true)
            || !in_array($compactMode, ['0', '1'], true)
            || !in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return (new Response())->status(422)->json(['error' => 'One or more preference values are invalid.']);
        }

        $localeCheck = $this->pdo->prepare('SELECT id FROM locales WHERE locale_code = ? AND is_active = 1 LIMIT 1');
        $localeCheck->execute([$locale]);
        if (!$localeCheck->fetchColumn()) return (new Response())->status(422)->json(['error' => 'The selected locale is not active.']);

        (new UserPreferenceRepository())->save($this->pdo, (int)$userId, [
            'theme_mode' => $themeMode,
            'locale' => $locale,
            'email_notifications' => $emailNotifications,
            'compact_mode' => $compactMode,
            'timezone' => $timezone,
        ]);
        $this->audit('update_preferences', 'user', (int)$userId);
        return (new Response())->header('Location', '/admin/user-settings?user_id=' . (int)$userId . '&saved=1')->status(302)->body('');
    }
}
