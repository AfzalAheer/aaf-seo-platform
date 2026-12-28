<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use Throwable;

/** Self-service account details, password and administrator avatar. */
final class AdminAccountController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $adminId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $statement = $this->pdo->prepare('SELECT id, name, email, avatar, created_at FROM users WHERE id = ? AND status = ? LIMIT 1');
        $statement->execute([$adminId, 'active']);
        $admin = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($admin)) {
            return (new Response())->status(404)->body('Administrator account not found.');
        }
        $adminAvatarUrl = (string) ($admin['avatar'] ?? '');
        if (!preg_match('~^/uploads/admin-avatars/[a-f0-9]{40}\\.webp$~', $adminAvatarUrl)) {
            $adminAvatarUrl = '';
        } else {
            $adminAvatarUrl = self::withApplicationPathPrefix($adminAvatarUrl);
        }
        $adminBasePath = self::applicationPathPrefix();
        $adminPath = static fn(string $path): string => $adminBasePath . $path;

        $page = max(1, (int) $request->query('page', 1));
        $tab = (string) $request->query('tab', 'overview');
        if (!in_array($tab, ['overview', 'credentials', 'avatar'], true)) {
            $tab = 'overview';
        }
        $perPage = 10;
        $history = [];
        $historyTotal = 0;
        $historyError = false;
        $lastLoginAt = 'Not available';
        try {
            $count = $this->pdo->prepare(
                "SELECT COUNT(DISTINCT e.id) FROM admin_auth_events e
                 INNER JOIN users u ON u.id = e.user_id
                 INNER JOIN role_permissions rp ON rp.role_id = u.role_id
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE e.user_id = ? AND p.slug IN ('dashboard.view', 'admin.*')"
            );
            $count->execute([$adminId]);
            $historyTotal = (int) $count->fetchColumn();
            $pages = max(1, (int) ceil($historyTotal / $perPage));
            $page = min($page, $pages);
            $offset = ($page - 1) * $perPage;
            $rows = $this->pdo->prepare(
                "SELECT event_type, auth_method, browser_family, occurred_at
                 FROM admin_auth_events
                 WHERE user_id = ?
                 ORDER BY occurred_at DESC, id DESC
                 LIMIT {$perPage} OFFSET {$offset}"
            );
            $lastLogin = $this->pdo->prepare("SELECT occurred_at FROM admin_auth_events WHERE user_id = ? AND event_type = 'login_success' ORDER BY occurred_at DESC, id DESC LIMIT 1");
            $lastLogin->execute([$adminId]);
            $lastLoginAt = (string) ($lastLogin->fetchColumn() ?: 'No successful sign-in recorded');
            $rows->execute([$adminId]);
            $history = $rows->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Throwable $exception) {
            $historyError = true;
            error_log('[AAF admin account] Login history unavailable: ' . $exception->getMessage());
        }

        $pages = max(1, (int) ceil($historyTotal / $perPage));
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $notice = (string) ($_SESSION['_admin_account_notice'] ?? '');
        unset($_SESSION['_admin_account_notice']);
        $error = (string) ($_SESSION['_admin_account_error'] ?? '');
        unset($_SESSION['_admin_account_error']);

        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/account.php';
        return $this->html('Admin Account', 'account', (string) ob_get_clean());
    }

    public function updateCredentials(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $adminId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $currentPassword = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('new_password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        if ($name === '' || strlen($name) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190 || $currentPassword === '') {
            return $this->accountError('Enter a valid display name and email, plus your current password.', 'credentials');
        }
        if ($newPassword !== '' && (strlen($newPassword) < 12 || !hash_equals($newPassword, $confirmation))) {
            return $this->accountError('A new password must contain at least 12 characters and match its confirmation.', 'credentials');
        }

        $statement = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = ? AND status = ? LIMIT 1');
        $statement->execute([$adminId, 'active']);
        $storedHash = $statement->fetchColumn();
        if (!is_string($storedHash) || !password_verify($currentPassword, $storedHash)) {
            return $this->accountError('Current password is incorrect.', 'credentials');
        }
        $duplicate = $this->pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$email, $adminId]);
        if ($duplicate->fetchColumn() !== false) {
            return $this->accountError('That email address is already assigned to another account.', 'credentials');
        }

        try {
            if ($newPassword !== '') {
                $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
                $options = defined('PASSWORD_ARGON2ID')
                    ? ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]
                    : ['cost' => 12];
                $hash = password_hash($newPassword, $algorithm, $options);
                if (!is_string($hash)) {
                    throw new \RuntimeException('Password hashing failed.');
                }
                $update = $this->pdo->prepare('UPDATE users SET name = ?, email = ?, password_hash = ? WHERE id = ?');
                $update->execute([$name, $email, $hash, $adminId]);
                $this->pdo->prepare('UPDATE user_sessions SET revoked_at = CURRENT_TIMESTAMP WHERE user_id = ? AND session_id_hash <> ? AND revoked_at IS NULL')
                    ->execute([$adminId, hash('sha256', session_id())]);
            } else {
                $update = $this->pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
                $update->execute([$name, $email, $adminId]);
            }
            $this->audit('update', 'admin_account', $adminId);
            $_SESSION['_admin_account_notice'] = 'Account details saved successfully.';
        } catch (Throwable $exception) {
            error_log('[AAF admin account] Credential update failed: ' . $exception->getMessage());
            return $this->accountError('Unable to save account details. Please try again.', 'credentials');
        }

        return $this->redirectToTab('credentials');
    }

    public function uploadAvatar(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $file = $_FILES['avatar'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || (int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 2 * 1024 * 1024
            || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return $this->accountError('Choose an image up to 2 MB.', 'avatar');
        }

        $info = @getimagesize((string) $file['tmp_name']);
        if (!is_array($info) || !isset($info['mime'], $info[0], $info[1])
            || (int) $info[0] < 1 || (int) $info[1] < 1
            || (int) $info[0] > 4096 || (int) $info[1] > 4096
            || ((int) $info[0] * (int) $info[1]) > 4_000_000) {
            return $this->accountError('The uploaded file is not a supported image.', 'avatar');
        }
        $mime = (string) $info['mime'];
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)
            || !function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
            return $this->accountError('Image processing is unavailable or the image format is unsupported.', 'avatar');
        }
        $imageBytes = @file_get_contents((string) $file['tmp_name']);
        $image = is_string($imageBytes) ? @imagecreatefromstring($imageBytes) : false;
        if (!$image instanceof \GdImage) {
            return $this->accountError('The uploaded image could not be decoded.', 'avatar');
        }

        $basePath = dirname(__DIR__, 3);
        $publicPath = $basePath . '/public';
        $publicRoot = realpath($publicPath);
        if ($publicRoot === false || is_link($publicPath)) {
            imagedestroy($image);
            return $this->accountError('Avatar storage is unavailable.', 'avatar');
        }
        $uploadsPath = $publicRoot . '/uploads';
        $directory = $uploadsPath . '/admin-avatars';
        foreach ([$uploadsPath, $directory] as $storagePath) {
            if (is_link($storagePath)) {
                imagedestroy($image);
                return $this->accountError('Avatar storage path is not trusted.', 'avatar');
            }
            if (!is_dir($storagePath) && !@mkdir($storagePath, 0750) && !is_dir($storagePath)) {
                imagedestroy($image);
                return $this->accountError('Avatar storage is unavailable.', 'avatar');
            }
            $resolvedStoragePath = realpath($storagePath);
            if ($resolvedStoragePath === false || $resolvedStoragePath !== $storagePath || is_link($storagePath)) {
                imagedestroy($image);
                return $this->accountError('Avatar storage path is not trusted.', 'avatar');
            }
        }
        try {
            $filename = bin2hex(random_bytes(20)) . '.webp';
        } catch (Throwable $exception) {
            imagedestroy($image);
            error_log('[AAF admin account] Avatar filename generation failed: ' . $exception->getMessage());
            return $this->accountError('Unable to prepare this image. Please try again.', 'avatar');
        }
        $destination = $directory . '/' . $filename;
        if (file_exists($destination) || is_link($destination)) {
            imagedestroy($image);
            return $this->accountError('Unable to prepare this image. Please try again.', 'avatar');
        }
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $scale = min(1, 512 / max($sourceWidth, $sourceHeight));
        if ($scale < 1) {
            $targetWidth = max(1, (int) round($sourceWidth * $scale));
            $targetHeight = max(1, (int) round($sourceHeight * $scale));
            $resized = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefilledrectangle($resized, 0, 0, $targetWidth, $targetHeight, $transparent);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
            imagedestroy($image);
            $image = $resized;
        }
        $written = @imagewebp($image, $destination, 82);
        imagedestroy($image);
        if (!$written || !is_file($destination)) {
            @unlink($destination);
            return $this->accountError('Unable to process this image.', 'avatar');
        }

        $adminId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        try {
            $old = $this->pdo->prepare('SELECT avatar FROM users WHERE id = ? LIMIT 1');
            $old->execute([$adminId]);
            $oldPath = (string) ($old->fetchColumn() ?: '');
            $this->pdo->beginTransaction();
            $this->pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute(['/uploads/admin-avatars/' . $filename, $adminId]);
            $this->audit('update_avatar', 'admin_account', $adminId);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if (is_file($destination) && !is_link($destination)) {
                @unlink($destination);
            }
            error_log('[AAF admin account] Avatar update failed: ' . $exception->getMessage());
            return $this->accountError('Unable to save this avatar. Please try again.', 'avatar');
        }
        if (preg_match('~^/uploads/admin-avatars/([a-f0-9]{40})\\.webp$~', $oldPath, $oldMatch)) {
            $oldFile = $directory . '/' . $oldMatch[1] . '.webp';
            if (is_file($oldFile) && !is_link($oldFile)) {
                @unlink($oldFile);
            }
        }
        $_SESSION['_admin_account_notice'] = 'Profile avatar updated successfully.';
        return $this->redirectToTab('avatar');
    }

    private function accountError(string $message, string $tab): Response
    {
        $_SESSION['_admin_account_error'] = $message;
        return $this->redirectToTab($tab);
    }

    private function redirectToTab(string $tab): Response
    {
        return (new Response())->header('Location', self::withApplicationPathPrefix('/admin/account?tab=' . rawurlencode($tab)))->status(303)->body('');
    }

    private function redirectToOverview(): Response
    {
        return (new Response())->header('Location', self::withApplicationPathPrefix('/admin/account'))->status(303)->body('');
    }

    private static function applicationPathPrefix(): string
    {
        $appUrl = trim((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')));
        $path = parse_url($appUrl, PHP_URL_PATH);
        if (!is_string($path) || $path === '' || $path === '/') {
            return '';
        }
        $segments = explode('/', trim($path, '/'));
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..'
                || preg_match('/^[A-Za-z0-9._~-]+$/D', $segment) !== 1) {
                return '';
            }
        }
        return '/' . implode('/', $segments);
    }

    private static function withApplicationPathPrefix(string $path): string
    {
        return self::applicationPathPrefix() . '/' . ltrim($path, '/');
    }
}
