<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\LicenseClient;
use App\Services\SignedUpdateClient;
use RuntimeException;

final class LicenseController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $config = require dirname(__DIR__, 3) . '/config/license.php';
        $installationId = (string) (getenv('APP_INSTALLATION_ID') ?: '');
        $licenseStatePath = dirname(__DIR__, 3) . '/storage/license-entitlement.json';
        $licenseStateExists = is_file($licenseStatePath);
        $licenseState = $licenseStateExists ? json_decode((string) @file_get_contents($licenseStatePath), true) : null;
        $token = is_array($licenseState) ? (string) ($licenseState['token'] ?? '') : ($licenseStateExists ? '' : (string) (getenv('APP_LICENSE_TOKEN') ?: ''));
        $signature = is_array($licenseState) ? (string) ($licenseState['signature'] ?? '') : ($licenseStateExists ? '' : (string) (getenv('APP_LICENSE_SIGNATURE') ?: ''));
        $domain = strtolower((string) (parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_HOST) ?: ''));
        $valid = LicenseClient::validateStoredToken($token, $signature, (string) ($config['public_key'] ?? ''), $installationId, $domain);
        $claims = [];
        if ($valid) {
            $decoded = base64_decode(strtr($token, '-_', '+/') . str_repeat('=', (4 - strlen($token) % 4) % 4), true);
            $claims = is_string($decoded) ? (array) json_decode($decoded, true) : [];
        }
        $appConfig = require dirname(__DIR__, 3) . '/config/app.php';
        $currentVersion = (string) ($appConfig['version'] ?? '0.0.0');
        $update = null;
        $updateError = '';
        try {
            $manifestUrl = preg_replace('~/v1/licenses/verify/?$~', '/v1/releases/latest', (string) ($config['verification_url'] ?? ''));
            if (is_string($manifestUrl) && $manifestUrl !== '' && $manifestUrl !== (string) ($config['verification_url'] ?? '')) {
                $client = new SignedUpdateClient($manifestUrl, (string) ($config['public_key'] ?? ''), dirname(__DIR__, 3) . '/storage/updates');
                $update = $client->check($currentVersion, 'stable');
            }
        } catch (\Throwable $e) {
            $updateError = $e->getMessage();
        }
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $authorizationMode = 'Not Authorized';
        if (!$valid && !($config['enforce'] ?? true)
            && strtolower((string) (getenv('APP_ENV') ?: '')) === 'local') {
            $authorizationMode = 'Owner Mode (Loopback Local)';
        } elseif ($valid && ($claims['type'] ?? 'customer') === 'owner') {
            $authorizationMode = 'Owner Mode (Signed Entitlement)';
        } elseif ($valid && ($claims['channel'] ?? 'codecanyon') === 'seoxtools') {
            $authorizationMode = 'Licensed Customer (SeoXTools.com)';
        } elseif ($valid) {
            $authorizationMode = 'Licensed Customer (CodeCanyon)';
        }
        $isOwnerEntitlement = $valid && ($claims['type'] ?? 'customer') === 'owner';
        $status = ($valid || $authorizationMode === 'Owner Mode (Loopback Local)') ? 'Active' : 'Invalid or expired';
        $licenseId = htmlspecialchars((string) ($claims['license_id'] ?? ($isOwnerEntitlement ? 'Publisher owner entitlement' : '—')), ENT_QUOTES, 'UTF-8');
        $expiryTimestamp = (int) ($claims['expires_at'] ?? $claims['exp'] ?? 0);
        $expires = $expiryTimestamp > 0 ? gmdate('Y-m-d H:i:s', $expiryTimestamp) . ' UTC' : 'No signed expiry';
        $updateVersion = htmlspecialchars((string) ($update['manifest']['version'] ?? '—'), ENT_QUOTES, 'UTF-8');
        $updateNotes = nl2br(htmlspecialchars((string) ($update['manifest']['notes'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $updateAvailable = (bool) ($update['available'] ?? false);
        $updateErrorHtml = htmlspecialchars($updateError, ENT_QUOTES, 'UTF-8');
        ob_start();
        ?>
        <section class="page-header"><div><h1>License & Updates</h1><p>Manage this installation's verified license and securely check signed product releases.</p></div></section>
        <div class="grid-2">
            <section class="card">
                <h2>Purchase license</h2>
                <p><strong>Authorization mode:</strong> <?= htmlspecialchars($authorizationMode, ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Status:</strong> <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>License ID:</strong> <?= $licenseId ?></p>
                <p><strong>Bound domain:</strong> <?= htmlspecialchars($domain ?: 'Not configured', ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Entitlement expires:</strong> <?= htmlspecialchars($expires, ENT_QUOTES, 'UTF-8') ?></p>
                <p class="muted">The original purchase code and vendor secrets are never displayed here.</p>
                <?php if ($isOwnerEntitlement): ?>
                    <p class="muted">This publisher-issued owner entitlement is verified offline and is not renewed through the customer licensing API.</p>
                <?php else: ?>
                    <form method="post" action="/admin/license/refresh">
                        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                        <button class="primary" type="submit" <?= $valid ? '' : 'disabled' ?>>Refresh license status</button>
                    </form>
                <?php endif; ?>
            </section>
            <section class="card">
                <h2>Product updates</h2>
                <p><strong>Current version:</strong> <?= htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Latest stable:</strong> <?= $updateVersion ?></p>
                <p><strong>Status:</strong> <?= $updateAvailable ? 'Update available' : 'No newer signed release found' ?></p>
                <?php if ($updateNotes !== ''): ?><p><?= $updateNotes ?></p><?php endif; ?>
                <?php if ($updateErrorHtml !== ''): ?><p class="muted"><?= $updateErrorHtml ?></p><?php endif; ?>
                <?php if ($updateAvailable): ?>
                <form method="post" action="/admin/license/stage">
                    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                    <button class="primary" type="submit">Download and verify update package</button>
                </form>
                <p class="muted">This only stages a verified package. It does not overwrite active website files.</p>
                <?php endif; ?>
            </section>
        </div>
        <?php
        return $this->html('License & Updates', 'license', (string) ob_get_clean());
    }

    public function refresh(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $config = require dirname(__DIR__, 3) . '/config/license.php';
        $client = new LicenseClient((string) ($config['verification_url'] ?? ''), (string) ($config['public_key'] ?? ''));
        try {
            $licenseStatePath = dirname(__DIR__, 3) . '/storage/license-entitlement.json';
            $licenseStateExists = is_file($licenseStatePath);
            $licenseState = $licenseStateExists ? json_decode((string) @file_get_contents($licenseStatePath), true) : null;
            $oldToken = is_array($licenseState) ? (string) ($licenseState['token'] ?? '') : ($licenseStateExists ? '' : (string) (getenv('APP_LICENSE_TOKEN') ?: ''));
            $oldSignature = is_array($licenseState) ? (string) ($licenseState['signature'] ?? '') : ($licenseStateExists ? '' : (string) (getenv('APP_LICENSE_SIGNATURE') ?: ''));
            $result = $client->refreshEntitlement(
                $oldToken,
                $oldSignature,
                (string) (getenv('APP_INSTALLATION_ID') ?: ''),
                strtolower((string) (parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_HOST) ?: ''))
            );
            $path = dirname(__DIR__, 3) . '/storage/license-entitlement.json';
            $directory = dirname($path);
            if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new RuntimeException('Cannot prepare secure license storage.');
            $temp = $path . '.tmp-' . bin2hex(random_bytes(4));
            if (file_put_contents($temp, json_encode($result, JSON_THROW_ON_ERROR), LOCK_EX) === false) throw new RuntimeException('Cannot persist renewed license.');
            chmod($temp, 0600);
            if (!rename($temp, $path)) { @unlink($temp); throw new RuntimeException('Cannot atomically save renewed license.'); }
            $_SESSION['_flash'] = ['type' => 'success', 'message' => 'License entitlement renewed successfully.'];
        } catch (\DomainException $e) {
            $revokedPath = dirname(__DIR__, 3) . '/storage/license-entitlement.json';
            @file_put_contents($revokedPath, json_encode(['token'=>'','signature'=>'','revoked'=>true]), LOCK_EX);
            @chmod($revokedPath, 0600);
            $_SESSION['_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            $_SESSION['_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }
        return (new Response())->status(302)->header('Location', '/admin/license')->body('');
    }

    public function stage(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $config = require dirname(__DIR__, 3) . '/config/license.php';
        try {
            $manifestUrl = preg_replace('~/v1/licenses/verify/?$~', '/v1/releases/latest', (string) ($config['verification_url'] ?? ''));
            if (!is_string($manifestUrl) || $manifestUrl === (string) ($config['verification_url'] ?? '')) throw new RuntimeException('Update manifest endpoint is not configured.');
            $client = new SignedUpdateClient($manifestUrl, (string) ($config['public_key'] ?? ''), dirname(__DIR__, 3) . '/storage/updates');
            $checked = $client->check((string) ((require dirname(__DIR__, 3) . '/config/app.php')['version'] ?? '0.0.0'), 'stable');
            if (!(bool) ($checked['available'] ?? false)) throw new RuntimeException('No newer signed update is available.');
            $staged = $client->stage((array) $checked['manifest']);
            $_SESSION['_flash'] = ['type' => 'success', 'message' => 'Update package verified and staged (' . $staged['files'] . ' files). Applying it is not enabled until rollback-safe deployment is implemented.'];
        } catch (\Throwable $e) {
            $_SESSION['_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }
        return (new Response())->status(302)->header('Location', '/admin/license')->body('');
    }
}
