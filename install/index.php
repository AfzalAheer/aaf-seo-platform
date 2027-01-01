<?php

/**
 * install/index.php component for the AAF platform.
 */

declare(strict_types=1);

$basePath = dirname(__DIR__);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['_aaf_csrf']) || !is_string($_SESSION['_aaf_csrf'])) {
    $_SESSION['_aaf_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = htmlspecialchars($_SESSION['_aaf_csrf'], ENT_QUOTES, 'UTF-8');
require $basePath . '/vendor/autoload.php';

$step = max(1, min(4, (int) ($_POST['step'] ?? $_GET['step'] ?? 1)));
$installationLogs = $_SESSION['aaf_install_logs'] ?? [];
$installationComplete = false;
$errors = [];
$success = [];
if (empty($_SESSION['aaf_installation_id'])) {
    $_SESSION['aaf_installation_id'] = bin2hex(random_bytes(16));
}
$installationId = (string) $_SESSION['aaf_installation_id'];
$hostHeader = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
$appUrlDefault = \App\Services\InstallerEnvironment::detectApplicationUrl($_SERVER);
$installDomain = strtolower((string) (parse_url('https://' . $hostHeader, PHP_URL_HOST) ?: ''));
$licenseApiUrl = (string) (getenv('AAF_LICENSE_API_URL') ?: '');
$licensePublicKey = (string) (getenv('AAF_LICENSE_PUBLIC_KEY') ?: '');
$appEnvironment = strtolower((string) (getenv('APP_ENV') ?: 'local'));
$remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
$requestHost = strtolower((string) (parse_url('http://' . $hostHeader, PHP_URL_HOST) ?: ''));
$isLoopbackAddress = in_array($remoteAddress, ['127.0.0.1', '::1'], true);
$isLoopbackHost = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
$localInstallModeSetting = getenv('AAF_LOCAL_INSTALL_MODE');
$localDevelopmentMode = $appEnvironment === 'local'
    && ($localInstallModeSetting === false || filter_var($localInstallModeSetting, FILTER_VALIDATE_BOOLEAN))
    && $isLoopbackAddress
    && $isLoopbackHost;

$requiredExtensions = ['pdo', 'mbstring', 'openssl', 'json', 'curl', 'fileinfo'];
$missingExtensions = array_values(array_filter($requiredExtensions, static fn(string $extension): bool => !extension_loaded($extension)));
$pdoMysql = in_array('mysql', PDO::getAvailableDrivers(), true);

// Auto-create required storage subdirectories if missing
foreach (['/storage', '/storage/cache', '/storage/logs', '/storage/sessions'] as $subDir) {
    if (!is_dir($basePath . $subDir)) {
        @mkdir($basePath . $subDir, 0755, true);
    }
}

$writableDirectories = array_filter([
    $basePath . '/storage',
    $basePath . '/storage/cache',
    $basePath . '/storage/logs',
    $basePath . '/storage/sessions',
    $basePath . '/addons',
    $basePath . '/themes',
], static fn(string $directory): bool => is_dir($directory) && is_writable($directory));

$requiredWritablePaths = [
    $basePath,
    $basePath . '/storage',
    $basePath . '/storage/cache',
    $basePath . '/storage/logs',
    $basePath . '/storage/sessions',
    $basePath . '/addons',
    $basePath . '/themes',
];
$permissionsPass = true;
$writeCheckByPath = [];
$writeCheckFailures = [];
foreach ($requiredWritablePaths as $requiredPath) {
    if (!is_dir($requiredPath) || !is_writable($requiredPath)) {
        $permissionsPass = false;
        $writeCheckByPath[$requiredPath] = false;
        $writeCheckFailures[] = $requiredPath . ' (missing or is_writable() returned false)';
        continue;
    }
    $writeCheck = \App\Services\InstallerEnvironment::probeWritableDirectory($requiredPath);
    $writeCheckByPath[$requiredPath] = $writeCheck['success'];
    if (!$writeCheck['success']) {
        $permissionsPass = false;
        $writeCheckFailures[] = $requiredPath . ' (' . $writeCheck['message'] . ')';
    }
}
$requirementsPass = version_compare(PHP_VERSION, '8.2.0', '>=')
    && $pdoMysql
    && $missingExtensions === []
    && $permissionsPass;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['_csrf'] ?? '');
    if ($submittedToken === '' || !hash_equals((string) $_SESSION['_aaf_csrf'], $submittedToken)) {
        http_response_code(419);
        exit('Invalid CSRF token. Reload the installer and try again.');
    }
    if (!$requirementsPass && $step > 1) {
        // A direct POST to a later step cannot bypass the requirements gate.
        $step = 1;
        $errors[] = 'Server requirements or directory permissions are not satisfied. Fix every failed check before continuing.';
    } elseif ($step === 1) {
        if (!$requirementsPass) {
            $errors[] = 'Server requirements or directory permissions are not satisfied. Fix every failed check before continuing.';
        } else {
            $step = 2;
            $success[] = 'Server requirements checked. Continue with database and license setup.';
        }
    } elseif ($step === 2) {
        $hasLocalInstallState = $localDevelopmentMode;
        if ($hasLocalInstallState) {
            $_SESSION['aaf_install_local_mode'] = true;
            $_SESSION['aaf_install_license'] = ['token' => '', 'signature' => ''];
            $_SESSION['aaf_install_authorization_mode'] = 'owner_loopback';
        } else {
            try {
                if ($licenseApiUrl === '' || $licensePublicKey === '') {
                    throw new RuntimeException('The vendor licensing service is not configured yet. Contact the product author before installing this build.');
                }
                $licenseInput = trim((string) ($_POST['purchase_code'] ?? ''));
                if ($licenseInput === '') {
                    throw new RuntimeException('Enter a CodeCanyon purchase code, SeoXTools.com license key, or signed Owner Token.');
                }

                // Owner tokens are issued by the publisher CLI and verified locally.
                // They are never sent to the vendor API and never create customer records.
                $ownerPayload = json_decode($licenseInput, true);
                if (is_array($ownerPayload) && isset($ownerPayload['token'], $ownerPayload['signature'])) {
                    $ownerClaims = \App\Services\EntitlementVerifier::verify(
                        (string) $ownerPayload['token'],
                        (string) $ownerPayload['signature'],
                        $licensePublicKey,
                        $installDomain
                    );
                    if (!is_array($ownerClaims) || ($ownerClaims['type'] ?? '') !== 'owner') {
                        throw new RuntimeException('Signed Owner Token is invalid, expired, or bound to another domain.');
                    }
                    $_SESSION['aaf_install_license'] = [
                        'token' => (string) $ownerPayload['token'],
                        'signature' => (string) $ownerPayload['signature'],
                        'claims' => $ownerClaims,
                    ];
                    $_SESSION['aaf_install_authorization_mode'] = 'owner_signed';
                } else {
                    $licenseClient = new \App\Services\LicenseClient($licenseApiUrl, $licensePublicKey);
                    $_SESSION['aaf_install_license'] = $licenseClient->verifyPurchaseCode($licenseInput, $installationId, $installDomain);
                    $_SESSION['aaf_install_authorization_mode'] = 'customer_codecanyon';
                }
            } catch (Throwable $exception) {
                $errors[] = $exception->getMessage();
            }
        }
        $hasLicense = is_array($_SESSION['aaf_install_license'] ?? null)
            && ($hasLocalInstallState || !empty($_SESSION['aaf_install_license']['token']));
        if (!$hasLicense) {
            $errors[] = 'Verify a valid CodeCanyon purchase code before database setup.';
        } else {
        $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $port = (int) ($_POST['db_port'] ?? 3306);
        $database = trim((string) ($_POST['db_database'] ?? ''));
        $username = (string) ($_POST['db_username'] ?? '');
        $password = (string) ($_POST['db_password'] ?? '');
        if (!$pdoMysql) {
            $errors[] = 'PDO MySQL driver is not available.';
        } elseif ($database === '' || preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $database) !== 1) {
            $errors[] = 'Database name must contain only letters, numbers, underscores, dollar signs or hyphens (maximum 64 characters).';
        } elseif ($host === '' || preg_match('/^[A-Za-z0-9._:\[\]-]{1,255}$/', $host) !== 1 || $port < 1 || $port > 65535) {
            $errors[] = 'Database host or port is invalid.';
        } elseif (str_contains($username, "\0") || str_contains($password, "\0")) {
            $errors[] = 'Database credentials contain an unsupported null byte.';
        } else {
            try {
                new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $appUrl = trim((string) ($_POST['app_url'] ?? ''));
                $appUrlParts = parse_url($appUrl);
                if (filter_var($appUrl, FILTER_VALIDATE_URL) === false
                    || !is_array($appUrlParts)
                    || !in_array(strtolower((string) ($appUrlParts['scheme'] ?? '')), ['http', 'https'], true)
                    || empty($appUrlParts['host'])
                    || isset($appUrlParts['user'])
                    || isset($appUrlParts['pass'])
                ) {
                    throw new RuntimeException('Enter a valid website URL beginning with http:// or https://, without embedded credentials.');
                }
                $_SESSION['aaf_install_db'] = compact('host', 'port', 'database', 'username', 'password');
                $_SESSION['aaf_install_app_url'] = rtrim($appUrl, '/');
                $success[] = 'Database connection succeeded and authorization was verified.';
                $step = 3;
            } catch (Throwable $exception) {
                $errors[] = 'Database connection failed: ' . $exception->getMessage();
            }
        }
        }
    } elseif ($step === 3) {
        $adminName = trim((string) ($_POST['admin_name'] ?? ''));
        $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
        $adminPassword = (string) ($_POST['admin_password'] ?? '');
        if ($adminName === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPassword) < 12) {
            $errors[] = 'A valid administrator name/email and 12-character password are required.';
        } else {
            $_SESSION['aaf_install_admin'] = compact('adminName', 'adminEmail', 'adminPassword');
            $step = 4;
        }
    } elseif ($step === 4) {
        $db = $_SESSION['aaf_install_db'] ?? null;
        $admin = $_SESSION['aaf_install_admin'] ?? null;
        $license = $_SESSION['aaf_install_license'] ?? null;
        $localInstall = $localDevelopmentMode && ($_SESSION['aaf_install_local_mode'] ?? false) === true;
        if (!is_array($db) || !is_array($admin) || !is_array($license) || (!$localInstall && empty($license['token']))) {
            $errors[] = 'Installation state is incomplete.';
        } else {
            try {
                $pdo = new PDO(
                    "mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset=utf8mb4",
                    $db['username'],
                    $db['password'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
                );
                $migrator = new AAF\Database\Migrator($pdo, $basePath . '/database/migrations');
                $ranMigrations = $migrator->migrate();
                $installationLogs = ['Database connection verified.', 'Migration tracking tables ready.'];
                $tableNames = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                foreach ($tableNames as $tableName) { $installationLogs[] = 'Database table ready: ' . (string) $tableName; }
                foreach ($ranMigrations as $migrationId) { $installationLogs[] = 'Migration applied: ' . $migrationId; }
                if ($ranMigrations === []) { $installationLogs[] = 'Database schema already up to date.'; }

                // Safe fallback from Argon2id to Bcrypt (PASSWORD_DEFAULT) if Argon2id is unsupported
                $hashAlgo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
                $passwordHash = password_hash((string) $admin['adminPassword'], $hashAlgo);
                if (!is_string($passwordHash)) {
                    throw new RuntimeException('Password hashing failed.');
                }

                (new Database\Seeds\InitialSeeder())->run($pdo, (string) $admin['adminName'], (string) $admin['adminEmail'], $passwordHash);
                $envValue = static fn(string $value): string => json_encode(
                    $value,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                );
                $env = [
                    'APP_NAME=' . $envValue('AAF SEO Platform'),
                    'APP_ENV=' . $envValue($localInstall ? 'local' : 'production'),
                    'APP_DEBUG=' . ($localInstall ? 'true' : 'false'),
                    'AAF_LOCAL_INSTALL_MODE=' . ($localInstall ? 'true' : 'false'),
                    'APP_URL=' . $envValue((string) ($_SESSION['aaf_install_app_url'] ?? 'http://localhost')),
                    'DB_HOST=' . $envValue((string) $db['host']),
                    'DB_PORT=' . (int) $db['port'],
                    'DB_DATABASE=' . $envValue((string) $db['database']),
                    'DB_USERNAME=' . $envValue((string) $db['username']),
                    'DB_PASSWORD=' . $envValue((string) $db['password']),
                    'SESSION_SAVE_PATH=' . $envValue('storage/sessions'),
                    'APP_KEY=' . $envValue(bin2hex(random_bytes(32))),
                    'APP_INSTALLATION_ID=' . $envValue($installationId),
                    'APP_LICENSE_TOKEN=' . $envValue((string) $license['token']),
                    'APP_LICENSE_SIGNATURE=' . $envValue((string) $license['signature']),
                    'AAF_LICENSE_PUBLIC_KEY=' . $envValue($licensePublicKey),
                    'AAF_LICENSE_API_URL=' . $envValue($licenseApiUrl),
                    'AAF_LICENSE_ENFORCEMENT=' . ($localInstall ? 'false' : 'true'),
                ];
                // Keep public routes gated while the newly written environment
                // is being boot-verified. Existing installs without this marker
                // continue to use their current .env-based activation behavior.
                $rootWriteCheck = \App\Services\InstallerEnvironment::probeWritableDirectory($basePath);
                if (!$rootWriteCheck['success']) {
                    throw new RuntimeException('The application root is not writable by PHP (' . $basePath . '): ' . $rootWriteCheck['message'] . ' Check hosting file ownership/permissions; both .env and the installation marker must be written here.');
                }
                $statusWrite = \App\Services\InstallerEnvironment::writeFile($basePath . '/.installation_status', 'installing' . PHP_EOL);
                if (!$statusWrite['success']) {
                    throw new RuntimeException('Unable to write ' . $basePath . '/.installation_status: ' . $statusWrite['message']);
                }
                $envWrite = \App\Services\InstallerEnvironment::writeFile($basePath . '/.env', implode(PHP_EOL, $env) . PHP_EOL);
                if (!$envWrite['success']) {
                    throw new RuntimeException('Unable to write ' . $basePath . '/.env: ' . $envWrite['message']);
                }
                $installationLogs[] = 'Administrator account initialized.';
                $installationLogs[] = 'Application environment configuration saved.';

                // Verify through the real application bootstrap/router in-process.
                // This avoids shared-hosting loopback restrictions and does not
                // depend on cURL requests to the site's own public hostname.
                $bootVerification = (new \App\Services\PostInstallBootVerifier())->verifyApplication(
                    $basePath,
                    (string) ($_SESSION['aaf_install_app_url'] ?? 'http://localhost')
                );

                if (!$bootVerification['success']) {
                    throw new RuntimeException($bootVerification['message']);
                }
                $completeWrite = \App\Services\InstallerEnvironment::writeFile($basePath . '/.installation_status', 'complete' . PHP_EOL);
                if (!$completeWrite['success']) {
                    throw new RuntimeException('Both application routes booted, but ' . $basePath . '/.installation_status could not be updated: ' . $completeWrite['message'] . ' Installation is not marked complete.');
                }

                $installationLogs[] = 'Public homepage boot verified (HTTP 200).';
                $installationLogs[] = 'Administrator sign-in form boot verified (HTTP 200).';
                $installationLogs[] = 'Installation completed successfully.';
                $_SESSION['aaf_install_logs'] = $installationLogs;
                // Clear sensitive wizard state only after both live routes pass.
                unset(
                    $_SESSION['aaf_install_admin'],
                    $_SESSION['aaf_install_db'],
                    $_SESSION['aaf_install_license'],
                    $_SESSION['aaf_install_local_mode'],
                    $_SESSION['aaf_install_authorization_mode'],
                    $_SESSION['aaf_install_app_url']
                );
                session_regenerate_id(true);
                $success[] = 'Installation completed.';
            } catch (Throwable $exception) {
                $errors[] = 'Installation failed: ' . $exception->getMessage();
            }
        }
    }
}

// Keep the operator on the completion screen with explicit next steps.
$installationComplete = in_array('Installation completed.', $success, true);

$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>AAF Installation</title>
<style>body{font-family:system-ui;max-width:48rem;margin:2rem auto;padding:1rem}fieldset{margin:1rem 0}label{display:block;margin:.5rem 0}.ok{color:#166534}.error{color:#991b1b}.steps{display:flex;gap:.5rem}
:root{color-scheme:light;--green:#059669;--green-dark:#047857;--ink:#12251f;--muted:#64756e;--line:#dce9e3;--surface:#fff}
*{box-sizing:border-box}
body{max-width:none;min-height:100vh;margin:0;padding:0;display:block;background:radial-gradient(circle at 10% 5%,#d1fae5 0,transparent 34%),radial-gradient(circle at 90% 95%,#ccfbf1 0,transparent 30%),#f3f8f5;color:var(--ink);font:15px/1.6 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
.installer-shell{width:min(1180px,calc(100% - 36px));margin:28px auto 18px;padding:clamp(20px,3vw,36px);background:rgba(255,255,255,.97);border:1px solid #dce9e3;border-radius:18px;box-shadow:0 24px 70px #123c2b18}
.installer-top{background:#10251d;color:#fff;padding:16px max(18px,calc((100% - 1180px)/2));display:flex;justify-content:space-between;align-items:center;font-weight:800}
.installer-top small{color:#a7f3d0;font-weight:600;margin-left:8px}
.installer-layout{display:grid;grid-template-columns:220px minmax(0,1fr);gap:22px}
.installer-side{background:#142a22;color:#e7f5ed;border-radius:13px;padding:20px;min-height:300px}
.installer-side strong{display:block;font-size:18px;margin-bottom:5px}.installer-side small{color:#a9c7b7}
.installer-side nav{margin-top:26px;padding:12px;border-left:3px solid #34d399;background:#1c3a2d;border-radius:7px;font-weight:700}
.installer-main{min-width:0}.installer-footer{text-align:center;color:#718078;font-size:12px;padding:18px}.installer-footer a{color:#047857;font-weight:700}
.status-table{width:100%;border-collapse:collapse;margin:12px 0 20px}.status-table td,.status-table th{padding:10px;border-bottom:1px solid var(--line);text-align:left}
.status-ok,.status-bad{display:inline-block;padding:3px 8px;border-radius:6px;font-size:12px;font-weight:800}.status-ok{color:#166534;background:#dcfce7}.status-bad{color:#991b1b;background:#fee2e2}
.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:20px}.actions a{display:inline-block;padding:12px 18px;border-radius:9px;background:#059669;color:white;text-decoration:none;font-weight:800}.actions a.secondary{background:#1d789c}
@media(max-width:720px){.installer-layout{grid-template-columns:1fr}.installer-side{min-height:0}.installer-side nav{margin-top:12px}.installer-shell{width:calc(100% - 20px);margin:10px auto;padding:16px}.installer-top{padding:14px 12px}.status-table td,.status-table th{padding:8px 5px;font-size:12px}}
.installer-brand{display:flex;align-items:center;gap:13px;padding-bottom:22px;border-bottom:1px solid var(--line);margin-bottom:26px}
.installer-mark{width:48px;height:48px;display:grid;place-items:center;border-radius:15px;background:linear-gradient(135deg,#34d399,#047857);color:white;font-size:19px;font-weight:900;box-shadow:0 8px 20px #05966935}
.installer-brand strong{display:block;font-size:16px;letter-spacing:.02em}.installer-brand small{display:block;color:var(--muted);font-size:12px}
h1{font-size:clamp(25px,5vw,34px);line-height:1.15;letter-spacing:-.04em;margin:0 0 8px}body>h1{display:none}
p{color:var(--muted)}fieldset{border:1px solid var(--line);border-radius:15px;padding:20px;margin:20px 0;background:#fbfefc}legend{padding:0 8px;color:#047857;font-size:13px;font-weight:800}
label{display:block;margin:13px 0;color:#243b32;font-weight:700;font-size:13px}
input{display:block;width:100%;min-height:46px;margin-top:6px;padding:10px 13px;border:1px solid #cbdcd3;border-radius:10px;background:white;color:#12251f;font:inherit;outline:none;transition:border-color .15s,box-shadow .15s}
input:focus{border-color:#10b981;box-shadow:0 0 0 4px #10b98120}
button{min-height:46px;padding:0 20px;border-radius:11px;background:linear-gradient(100deg,#059669,#047857);color:white;font-weight:800;box-shadow:0 8px 18px #0596692b}
button:disabled{opacity:.45;cursor:not-allowed;box-shadow:none}
.steps{display:flex;align-items:center;gap:8px;padding:12px 14px;background:#ecfdf5;border:1px solid #c7f0dc;border-radius:12px;color:#047857;font-size:13px;font-weight:800}
.steps:before{content:"";width:8px;height:8px;border-radius:50%;background:#10b981;box-shadow:0 0 0 4px #10b98122}
.ok{padding:11px 13px;border-radius:10px;background:#ecfdf5;color:#166534}.error{padding:11px 13px;border-radius:10px;background:#fef2f2;color:#991b1b}
@media(max-width:560px){body{padding:14px 10px}.installer-shell{padding:22px 16px;border-radius:18px}fieldset{padding:15px}}
</style></head>
<body>
<div class="installer-top"><span>AAF SEO Platform <small>v1.0.0</small></span><span>Installation Wizard</span></div>
<main class="installer-shell">
<header class="installer-brand"><span class="installer-mark">AAF</span><div><strong>Afzal Aheer Framework</strong><small>Secure setup · SeoXTools.com</small></div></header>
<div class="installer-layout"><aside class="installer-side"><strong>Welcome</strong><small>Administrator</small><nav>⚙ &nbsp;Installer</nav></aside><section class="installer-main">
<h1><?= $installationComplete ? 'Installation Complete!' : 'Let\'s set up your platform' ?></h1>
<div class="steps"><strong>Step <?= $installationComplete ? 4 : $step ?> of 4</strong></div>
<?php foreach ($errors as $error): ?><p class="error"><?= $escape($error) ?></p><?php endforeach; ?>
<?php foreach ($success as $message): ?><p class="ok"><?= $escape($message) ?></p><?php endforeach; ?>
<?php if ($installationComplete): ?>
<fieldset><legend>Database Table Creation Log</legend><div style="max-height:300px;overflow:auto;background:#f3f6f4;border:1px solid var(--line);border-radius:10px;padding:14px;font:13px/1.8 ui-monospace,monospace"><?php foreach ($installationLogs as $line): ?><?= $escape($line) ?><br><?php endforeach; ?></div></fieldset>
<p class="ok">Your AAF SEO Platform installation is complete.</p>
<div class="actions"><a href="/admin/login">Admin Panel</a><a class="secondary" href="/">Index Page</a></div>
<?php elseif ($step === 1): ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= $csrfToken ?>"><input type="hidden" name="step" value="1">
<fieldset><legend>PHP Requirements</legend>
<table class="status-table"><thead><tr><th>#</th><th>Requirement</th><th>Status</th></tr></thead><tbody>
<tr><td>1</td><td>PHP 8.2 or newer</td><td><?= version_compare(PHP_VERSION, '8.2.0', '>=') ? '<span class="status-ok">Available</span>' : '<span class="status-bad">Missing / Unsupported</span>' ?></td></tr>
<?php $checks = ['PDO' => extension_loaded('pdo'), 'PDO MySQL' => $pdoMysql, 'MBstring' => extension_loaded('mbstring'), 'OpenSSL' => extension_loaded('openssl'), 'JSON' => extension_loaded('json'), 'cURL' => extension_loaded('curl'), 'Fileinfo' => extension_loaded('fileinfo')]; $n = 2; foreach ($checks as $label => $available): ?>
<tr><td><?= $n++ ?></td><td><?= $escape($label) ?> Extension</td><td><?= $available ? '<span class="status-ok">Available</span>' : '<span class="status-bad">Missing</span>' ?></td></tr>
<?php endforeach; ?></tbody></table></fieldset>
<fieldset><legend>Directory &amp; Permissions</legend>
<table class="status-table"><thead><tr><th>#</th><th>File / Folder Name</th><th>Status</th></tr></thead><tbody>
<?php $paths = ['Application configuration (.env)' => $basePath, 'Storage directory (/storage/)' => $basePath.'/storage', 'Cache directory (/storage/cache/)' => $basePath.'/storage/cache', 'Logs directory (/storage/logs/)' => $basePath.'/storage/logs', 'Sessions directory (/storage/sessions/)' => $basePath.'/storage/sessions', 'Add-ons directory (/addons/)' => $basePath.'/addons', 'Themes directory (/themes/)' => $basePath.'/themes']; $n = 1; $permissionOk = true; foreach ($paths as $label => $path): $writable = ($writeCheckByPath[$path] ?? false) === true; if ($label === 'Application configuration (.env)' && is_file($basePath.'/.env')) { $writable = is_writable($basePath.'/.env') && $writable; } if (!$writable) $permissionOk = false; ?>
<tr><td><?= $n++ ?></td><td><?= $escape($label) ?></td><td><?= $writable ? '<span class="status-ok">Writeable</span>' : '<span class="status-bad">Not writeable / Missing</span>' ?></td></tr>
<?php endforeach; ?></tbody></table></fieldset>
<?php if ($writeCheckFailures !== []): ?><p class="error">PHP could not write to: <?= $escape(implode('; ', $writeCheckFailures)) ?></p><?php endif; ?>
<?php if ($localDevelopmentMode): ?><p class="ok">Local development mode is active (loopback only). Public installations still require production license verification.</p><?php endif; ?>
<button <?= $requirementsPass ? '' : 'disabled' ?>>Continue</button></form>
<?php elseif ($step === 2): ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= $csrfToken ?>"><input type="hidden" name="step" value="2">
<fieldset><legend>Database Connection</legend>
<label>Database Host <input name="db_host" value="127.0.0.1" required></label>
<label>Database Port <input name="db_port" type="number" value="3306" required></label>
<label>Database Name <input name="db_database" required></label>
<label>Database Username <input name="db_username" required></label>
<label>Database Password <input name="db_password" type="password"></label>
<label>Website URL <input name="app_url" type="url" value="<?= $escape($appUrlDefault) ?>" required></label>
</fieldset>
<?php if ($localDevelopmentMode): ?>
<fieldset><legend>Local Development Mode</legend>
<p class="ok">KSWeb localhost mode is active. License verification is skipped only for this loopback request. Public domains must use a valid vendor license.</p>
</fieldset>
<?php else: ?>
<fieldset><legend>License Verification</legend>
<label>CodeCanyon Purchase Code, SeoXTools.com License Key, or Signed Owner Token <textarea name="purchase_code" rows="4" autocomplete="off" maxlength="6000" required></textarea></label>
<p>Paste a CodeCanyon purchase code, a direct SeoXTools.com license key, or the complete JSON output from the publisher-issued Owner Token CLI. Owner tokens are checked locally and do not create customer records.</p>
<p><a href="https://help.market.envato.com/hc/en-us/articles/202822600-Where-Is-My-Purchase-Code" target="_blank" rel="noopener noreferrer">Where can I find my purchase code?</a> &nbsp;|&nbsp; <a href="https://seoxtools.com" target="_blank" rel="noopener noreferrer">Reset domain name</a></p>
<p>The purchase code is verified by the licensing service and is not saved in the application configuration.</p>
</fieldset>
<?php endif; ?><button>Verify &amp; test database connection</button></form>
<?php elseif ($step === 3): ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= $csrfToken ?>"><input type="hidden" name="step" value="3"><fieldset><legend>Super Admin</legend>
<label>Name <input name="admin_name" required></label>
<label>Email <input name="admin_email" type="email" required></label>
<label>Password <input name="admin_password" type="password" minlength="12" required></label>
</fieldset><button>Continue</button></form>
<?php else: ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= $csrfToken ?>"><input type="hidden" name="step" value="4"><fieldset><legend>Finalize Installation</legend><p>Database connection and administrator details are ready. Continue to create the database schema and initialize your platform.</p><p>Website: <strong><?= $escape($_SESSION['aaf_install_app_url'] ?? '') ?></strong></p></fieldset><button <?= $pdoMysql ? '' : 'disabled' ?>>Install Now</button></form>
<?php endif; ?>
</section></div>
</main><footer class="installer-footer">Powered by <a href="https://seoxtools.com" target="_blank" rel="noopener noreferrer">SeoXTools.com</a> · Afzal Aheer Framework</footer>
</body></html>
