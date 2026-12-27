<?php

declare(strict_types=1);

namespace App\\Controllers\\Admin;

use AAF\\Http\\Request;
use AAF\\Http\\Response;

/**
 * Owns privileged operational state changes exposed by the diagnostics area.
 */
final class OperationsController extends AdminControllerBase
{
    public function maintenance(Request $request): Response
    {
        return $this->setOperationalLock($request, 'maintenance.lock', 'maintenance');
    }

    public function recovery(Request $request): Response
    {
        return $this->setOperationalLock($request, 'recovery.lock', 'recovery');
    }

    private function setOperationalLock(Request $request, string $filename, string $operation): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }

        $enabled = filter_var($request->input('enabled', false), FILTER_VALIDATE_BOOLEAN);
        $basePath = dirname(__DIR__, 3);
        $storage = $basePath . '/storage';

        if (is_link($storage)) {
            return (new Response())->status(500)->json(['error' => 'Operational storage is not available.']);
        }

        if (!is_dir($storage) && !@mkdir($storage, 0700, true) && !is_dir($storage)) {
            return (new Response())->status(500)->json(['error' => 'Unable to prepare operational storage.']);
        }

        $target = $storage . '/' . $filename;
        if (is_link($target)) {
            return (new Response())->status(500)->json(['error' => 'Operational state file is not safe.']);
        }

        if ($enabled) {
            $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
            $written = @file_put_contents($temporary, gmdate(DATE_ATOM) . "\\n", LOCK_EX);
            if ($written === false || !@chmod($temporary, 0600) || !@rename($temporary, $target)) {
                if (is_file($temporary) && !is_link($temporary)) {
                    @unlink($temporary);
                }
                return (new Response())->status(500)->json(['error' => 'Unable to update operational state.']);
            }
        } elseif (is_file($target) && !@unlink($target)) {
            return (new Response())->status(500)->json(['error' => 'Unable to clear operational state.']);
        }

        $this->audit($enabled ? 'enable' : 'disable', $operation);
        return (new Response())->json(['status' => 'updated', $operation => $enabled]);
    }
}
