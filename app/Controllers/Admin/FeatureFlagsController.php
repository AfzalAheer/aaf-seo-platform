<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\FeatureFlagService;
use InvalidArgumentException;

final class FeatureFlagsController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $definitions = FeatureFlagService::DEFINITIONS;
        $values = (new FeatureFlagService())->all($this->pdo);
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/feature-flags.php';
        return $this->html('Feature Controls', 'feature-flags', (string)ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $values = [];
        foreach (FeatureFlagService::DEFINITIONS as $name => $_definition) {
            $value = (string)$request->input($name, '0');
            if (!in_array($value, ['0', '1'], true)) return (new Response())->status(422)->json(['error' => 'Feature flags accept only enabled or disabled values.']);
            $values[$name] = (int)$value;
        }
        try {
            (new FeatureFlagService())->save($this->pdo, $values);
        } catch (InvalidArgumentException $exception) {
            return (new Response())->status(422)->json(['error' => $exception->getMessage()]);
        }
        $this->audit('update', 'feature_flags');
        return (new Response())->header('Location', '/admin/features?saved=1')->status(302)->body('');
    }
}
