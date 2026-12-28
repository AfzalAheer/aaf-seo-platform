<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

/** Admin controls for the public maintenance state. */
final class OperationsController extends AdminControllerBase
{
    private const DEFAULT_MESSAGE = 'We expect to be back within the hour. Sorry for the inconvenience.';

    public function index(Request $request): Response
    {
        $basePath = dirname(__DIR__, 3);
        $lockPath = $basePath . '/storage/maintenance.lock';
        $state = is_file($lockPath) ? json_decode((string) @file_get_contents($lockPath), true) : [];
        $enabled = is_file($lockPath);
        $message = is_array($state) && isset($state['message']) && is_string($state['message'])
            ? $state['message']
            : self::DEFAULT_MESSAGE;
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include $basePath . '/resources/views/admin/maintenance-mode.php';
        return $this->html('Maintenance Mode', 'maintenance-mode', (string) ob_get_clean());
    }

    public function saveMaintenance(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $enabled = filter_var($request->input('maintenance_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $message = trim((string) $request->input('maintenance_message', self::DEFAULT_MESSAGE));
        $message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $message) ?? '';
        if ($message === '') $message = self::DEFAULT_MESSAGE;
        if (strlen($message) > 2000) {
            return (new Response())->status(422)->json(['error' => 'Maintenance message must be 2000 bytes or fewer.']);
        }

        $basePath = dirname(__DIR__, 3);
        $storage = $basePath . '/storage';
        if (is_link($storage)) return (new Response())->status(500)->json(['error' => 'Operational storage is not available.']);
        if (!is_dir($storage) && !@mkdir($storage, 0700, true) && !is_dir($storage)) {
            return (new Response())->status(500)->json(['error' => 'Unable to prepare operational storage.']);
        }
        $target = $storage . '/maintenance.lock';
        if (is_link($target)) return (new Response())->status(500)->json(['error' => 'Maintenance state file is not safe.']);

        if ($enabled) {
            $payload = json_encode(['message' => $message, 'updated_at' => gmdate(DATE_ATOM)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (!is_string($payload)) return (new Response())->status(500)->json(['error' => 'Unable to encode maintenance settings.']);
            $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
            $written = @file_put_contents($temporary, $payload . "\n", LOCK_EX);
            if ($written === false || !@chmod($temporary, 0600) || !@rename($temporary, $target)) {
                if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
                return (new Response())->status(500)->json(['error' => 'Unable to save maintenance settings.']);
            }
        } elseif (is_file($target) && !@unlink($target)) {
            return (new Response())->status(500)->json(['error' => 'Unable to disable maintenance mode.']);
        }

        $this->audit($enabled ? 'enable' : 'disable', 'maintenance');
        $_SESSION['_flash'] = $enabled ? 'Maintenance mode enabled.' : 'Maintenance mode disabled. Site is online.';
        return (new Response())->header('Location', '/admin/maintenance-mode')->status(303);
    }

    public function recovery(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $enabled = filter_var($request->input('enabled', false), FILTER_VALIDATE_BOOLEAN);
        $basePath = dirname(__DIR__, 3);
        $storage = $basePath . '/storage';
        if (is_link($storage)) return (new Response())->status(500)->json(['error' => 'Operational storage is not available.']);
        if (!is_dir($storage) && !@mkdir($storage, 0700, true) && !is_dir($storage)) {
            return (new Response())->status(500)->json(['error' => 'Unable to prepare operational storage.']);
        }
        $target = $storage . '/recovery.lock';
        if (is_link($target)) return (new Response())->status(500)->json(['error' => 'Operational state file is not safe.']);
        if ($enabled) {
            $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
            $written = @file_put_contents($temporary, gmdate(DATE_ATOM) . "\n", LOCK_EX);
            if ($written === false || !@chmod($temporary, 0600) || !@rename($temporary, $target)) {
                if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
                return (new Response())->status(500)->json(['error' => 'Unable to update recovery state.']);
            }
        } elseif (is_file($target) && !@unlink($target)) {
            return (new Response())->status(500)->json(['error' => 'Unable to clear recovery state.']);
        }
        $this->audit($enabled ? 'enable' : 'disable', 'recovery');
        return (new Response())->json(['status' => 'updated', 'recovery' => $enabled]);
    }
}
