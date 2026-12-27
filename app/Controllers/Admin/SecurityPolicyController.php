<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\SecurityPolicy;
use InvalidArgumentException;

final class SecurityPolicyController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $policy = new SecurityPolicy();
        $definitions = SecurityPolicy::DEFINITIONS;
        $values = $policy->all($this->pdo);
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/security-policies.php';
        return $this->html('Security & Rate Limits', 'security-policies', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $values = [];
        foreach (SecurityPolicy::DEFINITIONS as $key => $definition) {
            $value = filter_var($request->input($key, null), FILTER_VALIDATE_INT);
            if ($value === false || $value === null || $value < $definition['min'] || $value > $definition['max']) {
                return (new Response())->status(422)->json(['error' => 'One or more rate limits are outside their permitted ranges.']);
            }
            $values[$key] = $value;
        }
        try {
            (new SecurityPolicy())->save($this->pdo, $values);
        } catch (InvalidArgumentException $exception) {
            return (new Response())->status(422)->json(['error' => $exception->getMessage()]);
        }
        $this->audit('update', 'security_policy');
        return (new Response())->header('Location', '/admin/security/policies?saved=1')->status(302)->body('');
    }
}
