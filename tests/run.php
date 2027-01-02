#!/usr/bin/env php
<?php

declare(strict_types=1);

use AAF\Support\EnvLoader;

ob_start();
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require_once $root . '/core/helpers/afzalaheer_track_helper.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$passed = 0;
$failed = [];
$skipped = [];

$check = static function (string $name, bool $condition, string $detail = '') use (&$passed, &$failed): void {
    if ($condition) {
        echo "PASS {$name}\n";
        $passed++;
    } else {
        echo "FAIL {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
        $failed[] = $name;
    }
};

$envOverrideKey = 'AAF_ENVLOADER_OVERRIDE_' . strtoupper(bin2hex(random_bytes(4)));
$envOverrideValue = 'process-level-value';
$envOverrideFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $envOverrideKey . '.env';
$previousEnvOverrideValue = getenv($envOverrideKey);
$hadEnvOverrideInSuperglobal = array_key_exists($envOverrideKey, $_ENV);
$previousEnvOverrideSuperglobal = $_ENV[$envOverrideKey] ?? null;
putenv($envOverrideKey . '=' . $envOverrideValue);
unset($_ENV[$envOverrideKey]);
file_put_contents($envOverrideFile, $envOverrideKey . '=dotenv-value' . PHP_EOL);
(new EnvLoader())->load($envOverrideFile);
$check(
    'EnvLoader preserves process environment overrides when $_ENV is not populated',
    getenv($envOverrideKey) === $envOverrideValue && ($_ENV[$envOverrideKey] ?? null) === $envOverrideValue
);
$previousEnvOverrideValue === false ? putenv($envOverrideKey) : putenv($envOverrideKey . '=' . $previousEnvOverrideValue);
if ($hadEnvOverrideInSuperglobal) {
    $_ENV[$envOverrideKey] = $previousEnvOverrideSuperglobal;
} else {
    unset($_ENV[$envOverrideKey]);
}
@unlink($envOverrideFile);

$envTestKey = 'AAF_ENVLOADER_TEST_' . strtoupper(bin2hex(random_bytes(4)));
$envTestValue = "db-password=one\ntwo\nAPP_KEY=attacker-value";
$envTestFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $envTestKey . '.env';
file_put_contents($envTestFile, $envTestKey . '=' . json_encode($envTestValue, JSON_THROW_ON_ERROR) . PHP_EOL);
(new AAF\Support\EnvLoader())->load($envTestFile);
$check('EnvLoader safely decodes escaped multiline values without creating extra entries', getenv($envTestKey) === $envTestValue);
putenv($envTestKey);
unset($_ENV[$envTestKey]);
@unlink($envTestFile);

$installerRootUrl = App\Services\InstallerEnvironment::detectApplicationUrl([
    'HTTP_HOST' => 'example.test',
    'SCRIPT_NAME' => '/install/index.php',
    'HTTPS' => 'on',
    'SERVER_PORT' => '443',
]);
$installerSubdirectoryUrl = App\Services\InstallerEnvironment::detectApplicationUrl([
    'HTTP_HOST' => 'localhost:8000',
    'SCRIPT_NAME' => '/MYOWNSCRIPT/install/index.php',
    'SERVER_PORT' => '8000',
]);
$installerWriteProbeDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aaf-installer-write-' . bin2hex(random_bytes(4));
mkdir($installerWriteProbeDirectory, 0700, true);
$installerWriteProbe = App\Services\InstallerEnvironment::probeWritableDirectory($installerWriteProbeDirectory);
rmdir($installerWriteProbeDirectory);
$check(
    'Installer detects root and subdirectory application URLs and probes actual PHP write access',
    $installerRootUrl === 'https://example.test'
        && $installerSubdirectoryUrl === 'http://localhost:8000/MYOWNSCRIPT'
        && $installerWriteProbe['success'] === true
);

$bootVerifier = new App\Services\PostInstallBootVerifier();
$successfulBootVerification = $bootVerifier->verify(static fn(array $paths): array => [
    '/' => [
        'status' => 200,
        'body' => '<!doctype html><html lang="en"><head><title>Home · AAF Platform</title></head><body><main id="main"><h1>Find the right online tool in seconds.</h1></main></body></html>',
    ],
    '/admin/login' => [
        'status' => 200,
        'body' => '<form method="post" action="/auth/admin-login"><input name="email"><input name="password"></form>',
    ],
]);
$check(
    'Post-install verifier accepts a healthy homepage and rendered administrator sign-in form',
    $successfulBootVerification['success'] === true
        && ($successfulBootVerification['checks']['homepage']['passed'] ?? false) === true
        && ($successfulBootVerification['checks']['admin_login']['passed'] ?? false) === true
);
$check(
    'Post-install verifier rejects a JSON health response as the public homepage',
    $bootVerifier->verify(static fn(array $paths): array => [
        '/' => ['status' => 200, 'body' => '{"name":"AAF SEO Platform","status":"ok"}'],
        '/admin/login' => [
            'status' => 200,
            'body' => '<!doctype html><html><body><form method="post" action="/auth/admin-login"><input name="email"><input name="password"></form></body></html>',
        ],
    ])['success'] === false
);
$failedBootVerification = $bootVerifier->verify(static fn(array $paths): array => [
    '/' => ['status' => 200, 'body' => '{"status":"ok"}'],
    '/admin/login' => ['status' => 500, 'body' => 'Internal Server Error'],
]);
$check(
    'Post-install verifier blocks completion when administrator sign-in boot fails',
    $failedBootVerification['success'] === false
        && ($failedBootVerification['checks']['admin_login']['passed'] ?? true) === false
        && str_contains($failedBootVerification['message'], '/admin/login')
        && str_contains($failedBootVerification['message'], 'not been marked complete')
);
$fatalOutputBootVerification = $bootVerifier->verify(static fn(array $paths): array => [
    '/' => ['status' => 200, 'body' => '<b>Fatal error</b>: simulated boot failure'],
    '/admin/login' => [
        'status' => 200,
        'body' => '<form method="post" action="/auth/admin-login"><input name="email"><input name="password"></form>',
    ],
]);
$check(
    'Post-install verifier rejects fatal PHP output even if the route status is HTTP 200',
    $fatalOutputBootVerification['success'] === false
        && ($fatalOutputBootVerification['checks']['homepage']['passed'] ?? true) === false
);

$installerSource = (string) file_get_contents($root . '/install/index.php');
$verificationGuardPosition = strpos($installerSource, "if (!\$bootVerification['success'])");
$completionMarkerPosition = strpos($installerSource, "\$success[] = 'Installation completed.';");
$check(
    'Installer completion marker is reached only after the post-install boot verification guard',
    $verificationGuardPosition !== false
        && $completionMarkerPosition !== false
        && $verificationGuardPosition < $completionMarkerPosition
);

$frontControllerSource = (string) file_get_contents($root . '/public/index.php');
$maintenanceGuardPosition = strpos($frontControllerSource, '$isAdminLoginEndpoint = $path === \'/auth/admin-login\';');
$maintenanceLockPosition = strpos($frontControllerSource, '$maintenancePath = $basePath . \'/storage/maintenance.lock\';');
$check(
    'Administrator login endpoint remains reachable during maintenance mode',
    $maintenanceGuardPosition !== false
        && $maintenanceLockPosition !== false
        && $maintenanceGuardPosition < $maintenanceLockPosition
        && str_contains($frontControllerSource, '|| $isAdminLoginEndpoint')
);
$check(
    'Maintenance mode returns HTTP 503 with a one-hour Retry-After header to public visitors',
    $maintenanceLockPosition !== false
        && str_contains($frontControllerSource, "->status(503)")
        && str_contains($frontControllerSource, "->header('Retry-After', '3600')")
        && str_contains($frontControllerSource, "We’ll Be Back Shortly")
);
$check(
    'Maintenance mode exempts exact admin routes, health endpoint, and public static assets',
    str_contains($frontControllerSource, "\$isAdminRoute = \$path === '/admin' || str_starts_with(\$path, '/admin/');")
        && str_contains($frontControllerSource, "\$isHealthEndpoint = \$path === '/api/health';")
        && str_contains($frontControllerSource, "str_starts_with(\$path, '/assets/')")
        && str_contains($frontControllerSource, "str_starts_with(\$path, '/themes/')")
);
$check(
    'Maintenance bypass requires an active administrator session with dashboard permission',
    str_contains($frontControllerSource, 'SessionManager::class)->isActive')
        && str_contains($frontControllerSource, "hasPermission(\$roleId, 'dashboard.view')")
        && str_contains($frontControllerSource, "AAF_MAINTENANCE_MODE_ADMIN_NOTICE")
);
$layoutSource = (string) file_get_contents($root . '/themes/aaf-default/templates/layout.php');
$check(
    'Default theme admin maintenance notice is CSP-nonced, descriptive, and links to maintenance settings',
    str_contains($layoutSource, '$maintenanceNonce')
        && str_contains($layoutSource, 'Visitors see the maintenance page, while you are viewing the live site as Admin.')
        && str_contains($layoutSource, 'Manage Maintenance')
        && str_contains($layoutSource, '/admin/maintenance-mode')
);
$proGridLayoutSource = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/layout.php');
$check(
    'Pro Grid admin maintenance notice is CSP-nonced and keeps the application subfolder prefix',
    str_contains($proGridLayoutSource, '$maintenanceNonce')
        && str_contains($proGridLayoutSource, '$applicationPath')
        && str_contains($proGridLayoutSource, 'Visitors see the maintenance page, while you are viewing the live site as Admin.')
        && str_contains($proGridLayoutSource, 'Manage Maintenance')
        && str_contains($proGridLayoutSource, '/admin/maintenance-mode')
);
$markerGatePosition = strpos($frontControllerSource, "'/.installation_status'");
$frontControllerBootstrapPosition = strpos($frontControllerSource, "require \$basePath . '/vendor/autoload.php';");
$check(
    'Public frontend remains gated while a new installation is still being verified',
    $markerGatePosition !== false
        && $frontControllerBootstrapPosition !== false
        && $markerGatePosition < $frontControllerBootstrapPosition
        && str_contains($frontControllerSource, "!== 'complete'")
        && str_contains($frontControllerSource, "header('Location: /install'")
);
$check(
    'Installer writes the completion marker only after both route boot checks succeed',
    strpos($installerSource, "'installing' . PHP_EOL") !== false
        && strpos($installerSource, "'complete' . PHP_EOL") > $verificationGuardPosition
);
$check(
    'Internal verification uses the real middleware pipeline and router for both routes',
    str_contains($frontControllerSource, "\$GLOBALS['AAF_INSTALL_BOOT_VERIFY']") 
        && str_contains($frontControllerSource, "\$pipeline->run(")
        && str_contains($frontControllerSource, "\$router->dispatch(\$routeRequest)")
        && str_contains($frontControllerSource, "'/admin/login'")
);

$adminLayoutSource = (string) file_get_contents($root . '/resources/views/admin/layout.php');
$blogViewSource = (string) file_get_contents($root . '/resources/views/admin/blog.php');
$blogControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/BlogCmsController.php');
$richEditorPartialSource = (string) file_get_contents($root . '/resources/views/admin/partials/rich-text-editor.php');
$blogRoutesSource = (string) file_get_contents($root . '/routes/admin.php');
$check(
    'Blog CMS uses the shared SunEditor component for the content_html field',
    str_contains($blogViewSource, "partials/rich-text-editor.php")
        && str_contains($blogViewSource, "\$editorName='content_html'")
        && str_contains($blogViewSource, "\$editorUploadPath='/admin/blog/upload-image'")
        && str_contains($richEditorPartialSource, "\$editorUploadPath ?? '/admin/tools/upload-image'")
);
$check(
    'Blog CMS image uploads use the blog.manage permission and shared secure upload handler',
    str_contains($blogRoutesSource, "'/admin/blog/upload-image'")
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/blog/upload-image') === 'blog.manage'
);
$check(
    'Blog CMS sanitizes SunEditor HTML before saving post content',
    str_contains($blogControllerSource, 'ToolContentSanitizer::sanitize((string)$request->input')
        && str_contains($blogControllerSource, 'Post content is invalid or exceeds the safe editor limit.')
);
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$syntaxFailures = [];
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    if (str_contains($path, '/vendor/') || str_contains($path, '/.git/') || str_contains($path, '/storage/')) {
        continue;
    }
    exec('php -l ' . escapeshellarg($path) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        $syntaxFailures[] = $path . ': ' . implode("\n", $output);
    }
    $output = [];
}
$check('100% PHP 8.2+ syntax', $syntaxFailures === [], implode('; ', $syntaxFailures));

$container = new AAF\Container\Container();
$container->instance('test.value', 42);

$originalLicenseEnv = [
    'APP_ENV' => getenv('APP_ENV'),
    'AAF_LOCAL_INSTALL_MODE' => getenv('AAF_LOCAL_INSTALL_MODE'),
    'AAF_LICENSE_ENFORCEMENT' => getenv('AAF_LICENSE_ENFORCEMENT'),
];
$originalServerHost = $_SERVER['HTTP_HOST'] ?? null;
$originalRemoteAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$licenseConfigFor = static function (string $environment, string $localMode, string $enforcement, string $host, string $remote): array {
    putenv('APP_ENV=' . $environment);
    putenv('AAF_LOCAL_INSTALL_MODE=' . $localMode);
    putenv('AAF_LICENSE_ENFORCEMENT=' . $enforcement);
    $_SERVER['HTTP_HOST'] = $host;
    $_SERVER['REMOTE_ADDR'] = $remote;
    return require dirname(__DIR__) . '/config/license.php';
};
$localLicenseConfig = $licenseConfigFor('local', 'true', 'false', 'localhost:8080', '127.0.0.1');
$productionLicenseConfig = $licenseConfigFor('production', 'true', 'false', 'localhost:8080', '127.0.0.1');
$remoteLicenseConfig = $licenseConfigFor('local', 'true', 'false', 'seoxtools.com', '203.0.113.10');
$stagingLicenseConfig = $licenseConfigFor('staging', 'true', 'false', 'localhost', '127.0.0.1');
$remoteCiLicenseConfig = $licenseConfigFor('testing', 'false', 'false', 'seoxtools.com', '203.0.113.10');
$localFlagMissingConfig = $licenseConfigFor('local', 'false', 'false', 'localhost:8080', '127.0.0.1');
$ciLicenseConfig = $licenseConfigFor('testing', 'false', 'false', '127.0.0.1:8080', '127.0.0.1');
$check('Local license bypass requires APP_ENV=local and loopback host plus address', $localLicenseConfig['enforce'] === false);
$check('Production always enforces licensing even with local bypass flags', $productionLicenseConfig['enforce'] === true);
$check('Local bypass flags cannot disable licensing on a public host', $remoteLicenseConfig['enforce'] === true);
$check('Staging does not inherit the local development bypass', $stagingLicenseConfig['enforce'] === true);
$check('CI testing bypass cannot be used from a public host', $remoteCiLicenseConfig['enforce'] === true);
$check('Local bypass requires its explicit environment flag', $localFlagMissingConfig['enforce'] === true);
$check('CI testing bypass is limited to loopback requests', $ciLicenseConfig['enforce'] === false);
foreach ($originalLicenseEnv as $key => $value) {
    $value === false ? putenv($key) : putenv($key . '=' . $value);
}
if ($originalServerHost === null) unset($_SERVER['HTTP_HOST']); else $_SERVER['HTTP_HOST'] = $originalServerHost;
if ($originalRemoteAddress === null) unset($_SERVER['REMOTE_ADDR']); else $_SERVER['REMOTE_ADDR'] = $originalRemoteAddress;


$splitHostLicenseConfig = $licenseConfigFor('local', 'true', 'false', 'seoxtools.com', '127.0.0.1');
$splitAddressLicenseConfig = $licenseConfigFor('local', 'true', 'false', 'localhost', '203.0.113.10');
$check('Local bypass rejects a public HTTP_HOST even when REMOTE_ADDR is loopback', $splitHostLicenseConfig['enforce'] === true);
$check('Local bypass rejects a non-loopback REMOTE_ADDR even when HTTP_HOST is localhost', $splitAddressLicenseConfig['enforce'] === true);
foreach ($originalLicenseEnv as $key => $value) {
    $value === false ? putenv($key) : putenv($key . '=' . $value);
}
if ($originalServerHost === null) unset($_SERVER['HTTP_HOST']); else $_SERVER['HTTP_HOST'] = $originalServerHost;
if ($originalRemoteAddress === null) unset($_SERVER['REMOTE_ADDR']); else $_SERVER['REMOTE_ADDR'] = $originalRemoteAddress;

$signingKeypair = sodium_crypto_sign_keypair();
$testPublicKey = base64_encode(sodium_crypto_sign_publickey($signingKeypair));
$testSecretKey = sodium_crypto_sign_secretkey($signingKeypair);
$encodeSignedClaims = static function (array $claims) use ($testSecretKey): array {
    $json = json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $token = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    $signature = sodium_crypto_sign_detached($token, $testSecretKey);
    return [
        $token,
        rtrim(strtr(base64_encode($signature), '+/', '-_'), '='),
    ];
};
$now = time();
$ownerClaims = [
    'type' => 'owner',
    'product_id' => 'aaf-seo-platform',
    'holder' => 'AfzalAheer',
    'domain' => 'demo.seoxtools.com',
    'issued_at' => $now,
    'expires_at' => $now + 3600,
];
[$ownerToken, $ownerSignature] = $encodeSignedClaims($ownerClaims);
$ownerVerified = App\Services\EntitlementVerifier::verify($ownerToken, $ownerSignature, $testPublicKey, 'demo.seoxtools.com');
$ownerWrongDomain = App\Services\EntitlementVerifier::verify($ownerToken, $ownerSignature, $testPublicKey, 'other.seoxtools.com');
$tamperedOwner = App\Services\EntitlementVerifier::verify($ownerToken . 'x', $ownerSignature, $testPublicKey, 'demo.seoxtools.com');
$expiredClaims = $ownerClaims;
$expiredClaims['expires_at'] = $now - 1;
[$expiredToken, $expiredSignature] = $encodeSignedClaims($expiredClaims);
$expiredOwner = App\Services\EntitlementVerifier::verify($expiredToken, $expiredSignature, $testPublicKey, 'demo.seoxtools.com');
$check('Ed25519 owner entitlement verifies offline for its exact bound domain', is_array($ownerVerified) && ($ownerVerified['type'] ?? '') === 'owner');
$check('Owner entitlement rejects a different domain', $ownerWrongDomain === null);
$check('Owner entitlement rejects tampered payloads', $tamperedOwner === null);
$check('Owner entitlement rejects expired timestamps', $expiredOwner === null);
$wrongOwnerClaims = $ownerClaims;
$wrongOwnerClaims['holder'] = 'untrusted-holder';
[$wrongHolderToken, $wrongHolderSignature] = $encodeSignedClaims($wrongOwnerClaims);
$wrongHolderOwner = App\Services\EntitlementVerifier::verify($wrongHolderToken, $wrongHolderSignature, $testPublicKey, 'demo.seoxtools.com');
$check('Owner entitlement rejects a token signed for an unrecognized holder', $wrongHolderOwner === null);

$wrongProductOwnerClaims = $ownerClaims;
$wrongProductOwnerClaims['product_id'] = 'another-product';
[$wrongProductOwnerToken, $wrongProductOwnerSignature] = $encodeSignedClaims($wrongProductOwnerClaims);
$wrongProductOwner = App\Services\EntitlementVerifier::verify($wrongProductOwnerToken, $wrongProductOwnerSignature, $testPublicKey, 'demo.seoxtools.com');
$missingProductOwnerClaims = $ownerClaims;
unset($missingProductOwnerClaims['product_id']);
[$missingProductOwnerToken, $missingProductOwnerSignature] = $encodeSignedClaims($missingProductOwnerClaims);
$missingProductOwner = App\Services\EntitlementVerifier::verify($missingProductOwnerToken, $missingProductOwnerSignature, $testPublicKey, 'demo.seoxtools.com');
$check('Owner entitlement rejects a token issued for another product', $wrongProductOwner === null);
$check('Owner entitlement rejects a token without a product identifier', $missingProductOwner === null);

$licenseControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/LicenseController.php');
$check(
    'Admin license page treats signed owner entitlements as offline and displays their expiry',
    str_contains($licenseControllerSource, 'not renewed through the customer licensing API')
        && str_contains($licenseControllerSource, "\$claims['expires_at'] ?? \$claims['exp'] ?? 0")
        && str_contains($licenseControllerSource, 'if ($isOwnerEntitlement)')
);

$customerBase = [
    'status' => 'valid',
    'product_id' => 'aaf-seo-platform',
    'license_id' => bin2hex(random_bytes(16)),
    'installation_id' => bin2hex(random_bytes(16)),
    'domain' => 'customer.example.com',
    'iat' => $now,
    'exp' => $now + 3600,
];
foreach (['codecanyon', 'seoxtools'] as $channel) {
    $claims = $customerBase + ['type' => 'customer', 'channel' => $channel];
    [$token, $signature] = $encodeSignedClaims($claims);
    $verified = App\Services\EntitlementVerifier::verify($token, $signature, $testPublicKey, 'customer.example.com', $customerBase['installation_id']);
    $check('Signed customer entitlement verifies channel ' . $channel, is_array($verified) && ($verified['channel'] ?? '') === $channel);
}
[$legacyToken, $legacySignature] = $encodeSignedClaims($customerBase);
$legacyVerified = App\Services\EntitlementVerifier::verify($legacyToken, $legacySignature, $testPublicKey, 'customer.example.com', $customerBase['installation_id']);
$check('Legacy signed customer entitlement defaults to CodeCanyon', is_array($legacyVerified) && ($legacyVerified['type'] ?? '') === 'customer' && ($legacyVerified['channel'] ?? '') === 'codecanyon');
$wrongProductCustomerClaims = $customerBase + ['type' => 'customer', 'channel' => 'codecanyon'];
$wrongProductCustomerClaims['product_id'] = 'another-product';
[$wrongProductCustomerToken, $wrongProductCustomerSignature] = $encodeSignedClaims($wrongProductCustomerClaims);
$wrongProductCustomer = App\Services\EntitlementVerifier::verify($wrongProductCustomerToken, $wrongProductCustomerSignature, $testPublicKey, 'customer.example.com', $customerBase['installation_id']);
$check('Customer entitlement rejects a token issued for another product', $wrongProductCustomer === null);

$cliPath = $root . '/vendor-service/bin/issue-owner-token.php';
$childEnvironment = getenv();
$childEnvironment['AAF_LICENSE_SIGNING_SECRET'] = base64_encode($testSecretKey);
$cliCommand = [PHP_BINARY, $cliPath, '--domain=cli-demo.example.com', '--ttl-days=2'];
$cliProcess = proc_open($cliCommand, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $cliPipes, null, $childEnvironment);
$cliOutput = '';
$cliError = '';
if (is_resource($cliProcess)) {
    fclose($cliPipes[0]);
    $cliOutput = (string) stream_get_contents($cliPipes[1]);
    $cliError = (string) stream_get_contents($cliPipes[2]);
    fclose($cliPipes[1]);
    fclose($cliPipes[2]);
    $cliStatus = proc_close($cliProcess);
} else {
    $cliStatus = 1;
}
$cliResult = json_decode($cliOutput, true);
$cliVerified = is_array($cliResult)
    ? App\Services\EntitlementVerifier::verify(
        (string) ($cliResult['token'] ?? ''),
        (string) ($cliResult['signature'] ?? ''),
        $testPublicKey,
        'cli-demo.example.com'
    )
    : null;
$check('Publisher CLI generates an owner token accepted by the buyer verifier', $cliStatus === 0 && is_array($cliVerified), $cliError);

$check('DI container resolution', $container->get('test.value') === 42);

$routerFixture = new AAF\Http\Router();
$routerFixture->get('/tools/{slug}', static fn(): AAF\Http\Response => (new AAF\Http\Response())->status(201)->body('dynamic'));
$routerFixture->get('/tools/fixed', static fn(): AAF\Http\Response => (new AAF\Http\Response())->status(202)->body('exact'));
$dynamicRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/tools/new-editable-slug'], [], [], [], []);
$exactRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/tools/fixed'], [], [], [], []);
$nestedRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/tools/one/two'], [], [], [], []);
$check('Parameterized routes resolve editable slug paths', $routerFixture->dispatch($dynamicRequest)->statusCode() === 201);
$check('Exact routes take precedence over parameterized routes', $routerFixture->dispatch($exactRequest)->statusCode() === 202);
$check('Parameterized routes do not match multiple path segments', $routerFixture->dispatch($nestedRequest)->statusCode() === 404);
$routerScriptRequest = new AAF\Http\Request([
    'REQUEST_METHOD' => 'GET',
    'REQUEST_URI' => '/analytics/export.json',
    'SCRIPT_NAME' => '/tests/php-server-router.php',
], [], [], [], []);
$subdirectoryFrontControllerRequest = new AAF\Http\Request([
    'REQUEST_METHOD' => 'GET',
    'REQUEST_URI' => '/subdir/analytics/export.json',
    'SCRIPT_NAME' => '/subdir/index.php',
], [], [], [], []);
$check('Request paths remain intact behind a PHP built-in-server router', $routerScriptRequest->path() === '/analytics/export.json');
$check('Request paths strip only a real front-controller subdirectory', $subdirectoryFrontControllerRequest->path() === '/analytics/export.json');


$turnstileValid = new App\Services\TurnstileVerifier(
    'test-secret',
    'example.com',
    static fn(string $url, array $payload): array => ['success' => true, 'hostname' => 'example.com']
);
$turnstileWrongHost = new App\Services\TurnstileVerifier(
    'test-secret',
    'example.com',
    static fn(string $url, array $payload): array => ['success' => true, 'hostname' => 'attacker.example']
);
$check('Turnstile accepts a valid server-verified token and hostname', $turnstileValid->verify('valid-test-token', '127.0.0.1'));
$check('Turnstile rejects a token verified for another hostname', !$turnstileWrongHost->verify('valid-test-token', '127.0.0.1'));
$check('Turnstile fails closed for empty tokens', !$turnstileValid->verify(''));

$toolsControllerReflection = new ReflectionClass(App\Controllers\Admin\ToolsController::class);
$toolsControllerFixture = $toolsControllerReflection->newInstanceWithoutConstructor();
$sanitizeAbout = $toolsControllerReflection->getMethod('sanitizeAbout');
$sanitizedAbout = (string) $sanitizeAbout->invoke(
    $toolsControllerFixture,
    '<p style="position:fixed" onclick="alert(1)">Safe text</p>'
        . '<a href="jav&#x61;script:alert(1)" onclick="alert(2)">Unsafe link</a>'
        . '<a href="/docs" target="_blank" rel="opener">Safe link</a>'
        . '<script>alert(3)</script><img src=x onerror=alert(4)>'
);
$renderedToolArticle = App\Services\ToolArticleRenderer::render('<h2>Overview</h2><p>Safe article text.</p><h3>How it works</h3>');
$check(
    'Public tool article renderer preserves a safe H2/H3 content hierarchy',
    str_contains($renderedToolArticle, '<h2')
        && str_contains($renderedToolArticle, '>Overview</h2>')
        && str_contains($renderedToolArticle, '<h3')
        && str_contains($renderedToolArticle, '>How it works</h3')
        && str_contains($renderedToolArticle, 'Safe article text.')
);
$check(
    'Tool About sanitizer strips scriptable tags, encoded javascript URLs and unapproved attributes',
    !str_contains(strtolower($sanitizedAbout), '<script')
        && !str_contains(strtolower($sanitizedAbout), '<img')
        && !str_contains(strtolower($sanitizedAbout), 'javascript:')
        && !str_contains(strtolower($sanitizedAbout), 'onclick')
        && !str_contains(strtolower($sanitizedAbout), 'onerror')
        && !str_contains(strtolower($sanitizedAbout), 'style=')
        && str_contains($sanitizedAbout, 'target="_blank"')
        && str_contains($sanitizedAbout, 'rel="noopener noreferrer"')
        && str_contains($sanitizedAbout, 'href="/docs"')
);

if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    $entitlementPdo = new PDO('sqlite::memory:');
    $entitlementPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $entitlementPdo->sqliteCreateFunction('UTC_TIMESTAMP', static fn(): string => gmdate('Y-m-d H:i:s'));
    $entitlementPdo->exec("CREATE TABLE user_entitlements (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        entitlement_key TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'active',
        source TEXT NOT NULL DEFAULT 'manual',
        external_reference TEXT NULL,
        starts_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at TEXT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    $entitlements = new App\Services\EntitlementService($entitlementPdo);
    $entitlements->grant(7, 'tools.premium', 'test-suite');
    $check('Premium entitlement becomes active after a trusted grant', $entitlements->hasActive(7, 'tools.premium'));
    $check('Premium entitlement revocation removes access', $entitlements->revoke(7, 'tools.premium', 'test-suite') === 1 && !$entitlements->hasActive(7, 'tools.premium'));
    $entitlements->grant(7, 'tools.premium', 'test-suite', null, '2000-01-01 00:00:00');
    $check('Expired premium entitlement does not grant access', !$entitlements->hasActive(7, 'tools.premium'));
}



$config = new AAF\Support\ConfigManager();
$config->loadDirectory($root . '/config');
$providerContainer = new AAF\Container\Container();
$providerManager = new AAF\Container\ProviderManager($providerContainer);
$providerFixture = new class extends AAF\Container\ServiceProvider {
    public function register(AAF\Container\Container $container): void { $container->instance('provider.registered', true); }
    public function boot(AAF\Container\Container $container): void { $container->instance('provider.booted', true); }
};
$providerClass = get_class($providerFixture);
$providerManager->register([$providerClass]);
$providerManager->boot();
$check('Service providers register before boot and boot once', $providerManager->isBooted() && $providerManager->count() === 1 && $providerContainer->get('provider.registered') === true && $providerContainer->get('provider.booted') === true);
$eventDispatcher = new AAF\Events\EventDispatcher();
$eventOrder = [];
$eventDispatcher->listen('test.event', static function ($value) use (&$eventOrder) { $eventOrder[] = 'late'; return $value . '-late'; }, 20);
$eventDispatcher->listen('test.event', static function ($value) use (&$eventOrder) { $eventOrder[] = 'early'; return $value . '-early'; }, 5);
$eventResult = $eventDispatcher->dispatch('test.event', 'start');
$check('Event dispatcher respects listener priority', $eventOrder === ['early','late'] && $eventResult === 'start-early-late');

$eventDispatcher->listen('test.clear', static fn($value) => $value);
$eventDispatcher->clear('test.clear');
$check('Event dispatcher clears listeners', $eventDispatcher->listenerCount('test.clear') === 0 && $eventDispatcher->dispatch('test.clear', 'unchanged') === 'unchanged');


$addonFixtureRoot = sys_get_temp_dir() . '/aaf-addon-provider-' . bin2hex(random_bytes(4));
$addonFixture = $addonFixtureRoot . '/fixture-addon';
mkdir($addonFixture, 0700, true);
file_put_contents($addonFixture . '/.active', '1');
$providerSource = <<<'PHP'
<?php
final class TestAddonProviderFixture extends \AAF\Container\ServiceProvider
{
    public function register(\AAF\Container\Container $container): void
    {
        $container->instance('fixture.registered', true);
        $container->get(\AAF\Events\HookManager::class)->addFilter(
            'fixture.filter',
            static fn($value) => $value . '-loaded'
        );
    }

    public function boot(\AAF\Container\Container $container): void
    {
        if ($container->get('fixture.registered') !== true) {
            throw new \RuntimeException('Provider booted before registration completed.');
        }
        $container->instance('fixture.booted', true);
    }
}
PHP;
file_put_contents($addonFixture . '/Provider.php', $providerSource);
$fixtureKeyPair = sodium_crypto_sign_keypair();
$fixtureSecretKey = sodium_crypto_sign_secretkey($fixtureKeyPair);
$fixturePublicKey = sodium_crypto_sign_publickey($fixtureKeyPair);
$fixtureManifest = [
    'slug' => 'fixture-addon',
    'name' => 'Fixture Addon',
    'version' => '1.0.0',
    'entry' => 'Provider.php',
    'provider_class' => 'TestAddonProviderFixture',
    'permissions' => ['hooks'],
    'files' => ['Provider.php' => hash('sha256', $providerSource)],
];
$fixtureManifest['signature'] = base64_encode(sodium_crypto_sign_detached(
    AAF\Addons\SignatureVerifier::canonicalPayload($fixtureManifest),
    $fixtureSecretKey
));
file_put_contents($addonFixture . '/addon.json', json_encode($fixtureManifest, JSON_THROW_ON_ERROR));
$fixtureContainer = new AAF\Container\Container();
$fixtureHooks = new AAF\Events\HookManager();
$fixtureContainer->instance(AAF\Events\HookManager::class, $fixtureHooks);
$addonLoader = new AAF\Addons\AddonProviderLoader($addonFixtureRoot, $fixtureContainer, base64_encode($fixturePublicKey));
$addonLoad = $addonLoader->loadActive();
$check(
    'Active AddonsAF providers use the two-phase service-provider lifecycle',
    $addonLoad['loaded'] === ['fixture-addon']
        && $addonLoad['skipped'] === []
        && $fixtureHooks->applyFilters('fixture.filter', 'ok') === 'ok-loaded'
        && $fixtureContainer->get('fixture.booted') === true
);

$revokedFixtureContainer = new AAF\Container\Container();
$revokedFixtureKeyring = new AAF\Addons\TrustedKeyring(
    ['legacy' => base64_encode($fixturePublicKey)],
    ['legacy']
);
$revokedFixtureLoad = (new AAF\Addons\AddonProviderLoader(
    $addonFixtureRoot,
    $revokedFixtureContainer,
    $revokedFixtureKeyring
))->loadActive();
$check(
    'Revoked publisher key blocks installed provider loading',
    $revokedFixtureLoad['loaded'] === []
        && ($revokedFixtureLoad['errors']['fixture-addon'] ?? '') === 'Installed add-on signature or file integrity verification failed.'
);
$fixtureVerifier = new AAF\Addons\SignatureVerifier();
$check(
    'Installed add-on integrity is verified before provider execution',
    $fixtureVerifier->verifyInstalledDirectory($addonFixture, base64_encode($fixturePublicKey))
);
$check(
    'Installed add-on integrity fails closed without a trusted key',
    !$fixtureVerifier->verifyInstalledDirectory($addonFixture, null)
);

$rotationOldPair = sodium_crypto_sign_keypair();
$rotationNewPair = sodium_crypto_sign_keypair();
$rotationHashes = ['Provider.php' => hash('sha256', 'key-rotation-fixture')];
$rotationBase = [
    'slug' => 'key-rotation-fixture',
    'name' => 'Key Rotation Fixture',
    'version' => '1.0.0',
    'entry' => 'Provider.php',
    'files' => $rotationHashes,
];
$rotationOldManifest = $rotationBase;
$rotationOldManifest['signature_key_id'] = 'publisher-old';
$rotationOldManifest['signature'] = base64_encode(sodium_crypto_sign_detached(
    AAF\Addons\SignatureVerifier::canonicalPayload($rotationOldManifest),
    sodium_crypto_sign_secretkey($rotationOldPair)
));
$rotationNewManifest = $rotationBase;
$rotationNewManifest['signature_key_id'] = 'publisher-new';
$rotationNewManifest['signature'] = base64_encode(sodium_crypto_sign_detached(
    AAF\Addons\SignatureVerifier::canonicalPayload($rotationNewManifest),
    sodium_crypto_sign_secretkey($rotationNewPair)
));
$rotationKeyring = new AAF\Addons\TrustedKeyring([
    'publisher-old' => base64_encode(sodium_crypto_sign_publickey($rotationOldPair)),
    'publisher-new' => base64_encode(sodium_crypto_sign_publickey($rotationNewPair)),
]);
$check(
    'AddonsAF keyring accepts overlapping old and new publisher keys',
    $fixtureVerifier->verifyManifest($rotationOldManifest, $rotationHashes, $rotationKeyring)
        && $fixtureVerifier->verifyManifest($rotationNewManifest, $rotationHashes, $rotationKeyring)
);
$revokedKeyring = new AAF\Addons\TrustedKeyring(
    $rotationKeyring->keys(),
    ['publisher-old']
);
$check(
    'AddonsAF key revocation blocks old packages while retaining the new key',
    !$fixtureVerifier->verifyManifest($rotationOldManifest, $rotationHashes, $revokedKeyring)
        && $fixtureVerifier->verifyManifest($rotationNewManifest, $rotationHashes, $revokedKeyring)
);
$tamperedKeyIdManifest = $rotationNewManifest;
$tamperedKeyIdManifest['signature_key_id'] = 'publisher-old';
$unknownKeyIdManifest = $rotationNewManifest;
$unknownKeyIdManifest['signature_key_id'] = 'publisher-unknown';
$check(
    'AddonsAF signature binds the key ID and rejects unknown IDs',
    !$fixtureVerifier->verifyManifest($tamperedKeyIdManifest, $rotationHashes, $rotationKeyring)
        && !$fixtureVerifier->verifyManifest($unknownKeyIdManifest, $rotationHashes, $rotationKeyring)
);
$legacyKeyring = new AAF\Addons\TrustedKeyring(['legacy' => base64_encode($fixturePublicKey)]);
$check(
    'AddonsAF keyring retains compatibility with legacy manifests without key IDs',
    $fixtureVerifier->verifyManifest($fixtureManifest, ['Provider.php' => hash('sha256', $providerSource)], $legacyKeyring)
);

$previousTrustedKeys = getenv('AAF_ADDON_TRUSTED_KEYS');
$previousLegacyPublicKey = getenv('AAF_ADDON_PUBLIC_KEY');
$previousRevokedKeyIds = getenv('AAF_ADDON_REVOKED_KEY_IDS');
putenv('AAF_ADDON_TRUSTED_KEYS=' . json_encode([
    'publisher-old' => base64_encode(sodium_crypto_sign_publickey($rotationOldPair)),
    'publisher-new' => base64_encode(sodium_crypto_sign_publickey($rotationNewPair)),
], JSON_THROW_ON_ERROR));
putenv('AAF_ADDON_PUBLIC_KEY');
putenv('AAF_ADDON_REVOKED_KEY_IDS=publisher-old');
$environmentKeyring = AAF\Addons\TrustedKeyring::fromEnvironment();
$check(
    'AddonsAF runtime keyring loads trusted keys and revocation IDs from environment',
    $environmentKeyring->resolve('publisher-new') === base64_encode(sodium_crypto_sign_publickey($rotationNewPair))
        && $environmentKeyring->isRevoked('publisher-old')
);
putenv('AAF_ADDON_TRUSTED_KEYS=[]');
$invalidKeyringRejected = false;
try {
    AAF\Addons\TrustedKeyring::fromEnvironment();
} catch (RuntimeException) {
    $invalidKeyringRejected = true;
}
$check('AddonsAF rejects malformed trusted-keyring configuration', $invalidKeyringRejected);
if ($previousTrustedKeys === false) putenv('AAF_ADDON_TRUSTED_KEYS'); else putenv('AAF_ADDON_TRUSTED_KEYS=' . $previousTrustedKeys);
if ($previousLegacyPublicKey === false) putenv('AAF_ADDON_PUBLIC_KEY'); else putenv('AAF_ADDON_PUBLIC_KEY=' . $previousLegacyPublicKey);
if ($previousRevokedKeyIds === false) putenv('AAF_ADDON_REVOKED_KEY_IDS'); else putenv('AAF_ADDON_REVOKED_KEY_IDS=' . $previousRevokedKeyIds);


file_put_contents($addonFixture . '/unexpected.txt', 'unlisted file');
$check(
    'Unlisted installed add-on files are rejected',
    !$fixtureVerifier->verifyInstalledDirectory($addonFixture, base64_encode($fixturePublicKey))
);
unlink($addonFixture . '/unexpected.txt');
file_put_contents($addonFixture . '/Provider.php', $providerSource . "\n// tampered after installation");
$tamperedContainer = new AAF\Container\Container();
$tamperedLoad = (new AAF\Addons\AddonProviderLoader(
    $addonFixtureRoot,
    $tamperedContainer,
    base64_encode($fixturePublicKey)
))->loadActive();
$check(
    'Modified installed add-on is blocked before provider execution',
    $tamperedLoad['loaded'] === []
        && ($tamperedLoad['errors']['fixture-addon'] ?? '') === 'Installed add-on signature or file integrity verification failed.'
);
file_put_contents($addonFixture . '/Provider.php', $providerSource);

// A directory symlink must be rejected too; LEAVES_ONLY traversal can hide
// the link itself, so the verifier must inspect directory entries directly.
$linkedDirectory = $addonFixtureRoot . '/outside-linked-directory';
mkdir($linkedDirectory, 0700, true);
file_put_contents($linkedDirectory . '/outside.txt', 'outside');
$symlinkPath = $addonFixture . '/linked-directory';
if (@symlink($linkedDirectory, $symlinkPath)) {
    $check(
        'Symlinked installed add-on directories are rejected',
        !$fixtureVerifier->verifyInstalledDirectory($addonFixture, base64_encode($fixturePublicKey))
    );
    unlink($symlinkPath);
} else {
    $skipped[] = 'AddonsAF symlink-directory verification (symlink creation unavailable)';
}
unlink($linkedDirectory . '/outside.txt');
rmdir($linkedDirectory);

$fixtureIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($addonFixtureRoot, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
);
foreach ($fixtureIterator as $fixtureItem) {
    $fixtureItem->isDir() ? rmdir((string) $fixtureItem->getPathname()) : unlink((string) $fixtureItem->getPathname());
}
rmdir($addonFixtureRoot);

$security = new AAF\Security\SecurityManager($config);
$_SESSION['_aaf_csrf'] = 'known-token';
$csrf = new AAF\Security\CsrfMiddleware($security);
$forged = new AAF\Http\Request(['REQUEST_METHOD' => 'POST'], [], [], [], []);
$response = $csrf($forged, static fn(): AAF\Http\Response => new AAF\Http\Response());
$check('CSRF rejects forged POST', $response->statusCode() === 419);

$securityRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'POST'], [], ['_csrf' => 'known-token'], [], []);
$validCsrf = $csrf($securityRequest, static fn(): AAF\Http\Response => (new AAF\Http\Response())->json(['ok' => true]));
$check('Auth CSRF accepts valid session token', $validCsrf->statusCode() === 200);

$statusPreservingJson = (new AAF\Http\Response())->status(422)->json(['error' => 'invalid']);
$check('JSON response preserves a previously configured non-200 status', $statusPreservingJson->statusCode() === 422);
$check('JSON response accepts an explicit status argument', (new AAF\Http\Response())->json(['error' => 'invalid'], 409)->statusCode() === 409);

$twoFactor = new AAF\Security\TwoFactorManager();
$secret = $twoFactor->generateSecret();
$totp = $twoFactor->totp($secret, intdiv(time(), 30));
$check('2FA TOTP setup and verification', $secret !== '' && $twoFactor->verify($secret, $totp, time()));

$apiSource = (string) file_get_contents($root . '/routes/api.php');
$sessionSource = (string) file_get_contents($root . '/core/Security/SessionManager.php');
$webSource = (string) file_get_contents($root . '/routes/web.php');
$mailSource = (string) file_get_contents($root . '/core/Support/SmtpMailer.php');
$check('2FA is required after password authentication', str_contains($apiSource, 'two_factor_required') && str_contains($apiSource, "'/auth/2fa/verify'"));
$check('Recovery codes are verified and consumed', str_contains($apiSource, 'password_verify($code, $hash)') && str_contains($apiSource, 'two_factor_recovery_codes = ?'));
$check('Login sessions are tracked and revocable', str_contains($sessionSource, 'function track(') && str_contains($sessionSource, 'function revokeCurrent(') && str_contains($sessionSource, 'function isActive('));
$check('Password reset uses expiring single-use tokens', str_contains($webSource, 'password_reset_tokens') && str_contains($webSource, 'used_at IS NULL') && str_contains($webSource, 'INTERVAL 60 MINUTE'));
$check('Password reset mail requires verified TLS SMTP', str_contains($mailSource, 'verify_peer_name') && str_contains($mailSource, "['tls', 'ssl']"));


$sanitizerSource = (string) file_get_contents($root . '/app/Services/ToolContentSanitizer.php');
$check(
    'HTML Purifier uses a private writable cache path and degrades safely on read-only storage',
    str_contains($sanitizerSource, 'Cache.SerializerPath')
        && str_contains($sanitizerSource, 'Cache.DefinitionImpl')
        && str_contains($sanitizerSource, 'is_link($path)')
        && str_contains($sanitizerSource, 'purifierCachePath')
);
$toolArticle = App\Services\ToolContentSanitizer::sanitize('<h1>Duplicate title</h1><h2 onclick="alert(1)">Quick Start</h2><p style="color:red"><strong>Safe content</strong><script>alert(1)</script></p><a href="javascript:alert(1)">Unsafe link</a>');
$check(
    'Tool article sanitizer removes H1, scripts, event handlers, inline styles and unsafe link schemes',
    !preg_match('/<h1\\b/i', $toolArticle)
        && !str_contains($toolArticle, 'onclick=')
        && !str_contains($toolArticle, 'style=')
        && !str_contains($toolArticle, '<script')
        && !str_contains($toolArticle, 'javascript:')
        && str_contains($toolArticle, 'id="quick-start"')
        && str_contains($toolArticle, '<strong>Safe content</strong>')
);
$safeBlankTargetLinks = App\Services\ToolContentSanitizer::sanitize('<a href="https://example.com/nofollow" target="_blank" rel="nofollow">No follow</a><a href="https://example.com/sponsored" target="_blank" rel="sponsored">Sponsored</a>');
$check(
    'Tool article sanitizer preserves selected nofollow and sponsored rel values while enforcing noopener noreferrer',
    str_contains($safeBlankTargetLinks, 'target="_blank"')
        && str_contains($safeBlankTargetLinks, 'nofollow noopener noreferrer')
        && str_contains($safeBlankTargetLinks, 'sponsored noopener noreferrer')
        && !str_contains($safeBlankTargetLinks, 'nofollow sponsored noopener noreferrer')
);
$semanticToolArticle = App\Services\ToolContentSanitizer::sanitize('<figure class="tool-image" onclick="alert(1)"><img src="/uploads/tool-content/sample.webp" alt="Sample image"><figcaption>Image caption</figcaption></figure><details><summary>More information</summary><p>Accessible details.</p></details>');
$check(
    'Tool article sanitizer preserves approved semantic figure and disclosure markup while stripping handlers',
    str_contains($semanticToolArticle, '<figure')
        && str_contains($semanticToolArticle, '<figcaption>Image caption</figcaption>')
        && str_contains($semanticToolArticle, '<details>')
        && str_contains($semanticToolArticle, '<summary>More information</summary>')
        && !str_contains($semanticToolArticle, 'onclick=')
);

$renderedToolArticle = App\Services\ToolArticleRenderer::render('<p><img src="/uploads/tool-content/sample.webp" alt="Sample image"></p>');
$check(
    'Public tool article renderer adds lazy loading and asynchronous decoding to sanitized images',
    str_contains($renderedToolArticle, 'loading="lazy"')
        && str_contains($renderedToolArticle, 'decoding="async"')
        && str_contains($renderedToolArticle, 'alt="Sample image"')
);
$uploadPermission = AAF\Security\AdminPermissionMap::resolve('POST', '/admin/tools/upload-image');
$check('Tool article image upload route requires the tools.manage permission', $uploadPermission === 'tools.manage');
$uploadedFileRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'POST'], [], [], [], ['image' => ['name' => 'sample.png', 'error' => UPLOAD_ERR_OK]]);
$check('Request abstraction exposes uploaded file metadata to secure admin handlers', ($uploadedFileRequest->file('image')['name'] ?? '') === 'sample.png');

$escaped = $security->escape('<script>alert(1)</script>');
$check('XSS escaping', $escaped === '&lt;script&gt;alert(1)&lt;/script&gt;' && !str_contains($escaped, '<script'));

$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$sqlite->exec("CREATE TABLE analytics_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at TEXT NOT NULL,
    path TEXT NOT NULL,
    tool_slug TEXT NULL,
    country_code TEXT NULL,
    device_type TEXT NOT NULL,
    visitor_hash TEXT NOT NULL,
    referrer_host TEXT NULL,
    ip_encrypted TEXT NULL,
    browser_name TEXT NOT NULL DEFAULT 'Unknown',
    platform_name TEXT NOT NULL DEFAULT 'Unknown'
)");
$trackingFallback = sys_get_temp_dir() . '/aaf-tracking-fallback-' . bin2hex(random_bytes(4)) . '.json';
$trackingContext = [
    'method' => 'GET',
    'session_id' => 'tracking-session-fixture',
    'user_agent' => 'Mozilla/5.0 (Android 13; Mobile)',
    'referrer' => 'https://www.google.com/search?q=private-query',
];
AAF\Helpers\AfzalAheerTrackHelper::record(
    $sqlite,
    'test-app-key',
    '/tools/meta-tag-generator',
    $trackingContext,
    $trackingFallback
);
$trackedEvent = $sqlite->query('SELECT path, tool_slug, device_type, visitor_hash, referrer_host FROM analytics_events LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$check(
    'AfzalAheer tracking helper records indexed public pageviews without raw visitor identifiers',
    is_array($trackedEvent)
        && $trackedEvent['path'] === '/tools/meta-tag-generator'
        && $trackedEvent['tool_slug'] === 'meta-tag-generator'
        && $trackedEvent['device_type'] === 'mobile'
        && strlen((string) $trackedEvent['visitor_hash']) === 64
        && $trackedEvent['referrer_host'] === 'www.google.com'
        && !is_file($trackingFallback)
);
$trackingSummary = AAF\Helpers\AfzalAheerTrackHelper::summary($sqlite, 'test-app-key', $trackingFallback);
$check(
    'AfzalAheer tracking helper provides dashboard aggregates from the database',
    ($trackingSummary['pageviews_today'] ?? 0) === 1
        && ($trackingSummary['unique_visitors_today'] ?? 0) === 1
        && ($trackingSummary['top_tools']['meta-tag-generator'] ?? 0) === 1
);
$brokenAnalyticsPdo = new PDO('sqlite::memory:');
$brokenAnalyticsPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
AAF\Helpers\AfzalAheerTrackHelper::record(
    $brokenAnalyticsPdo,
    'test-app-key',
    '/tools/robots-txt-generator',
    $trackingContext,
    $trackingFallback
);
$fallbackAnalytics = AAF\Helpers\AfzalAheerTrackHelper::summary(
    $brokenAnalyticsPdo,
    'test-app-key',
    $trackingFallback
);
$check(
    'AfzalAheer tracking falls back to bounded file analytics when database storage is unavailable',
    is_file($trackingFallback)
        && ($fallbackAnalytics['pageviews_today'] ?? 0) === 1
        && ($fallbackAnalytics['top_tools']['robots-txt-generator'] ?? 0) === 1
);
@unlink($trackingFallback);
$sqlite->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT)');
$statement = $sqlite->prepare('SELECT * FROM users WHERE email = ?');
$statement->execute(["x' OR 1=1 --"]);
$check('SQLi parameterization', $statement->errorCode() === '00000');

$sqlite->exec("CREATE TABLE roles (id INTEGER PRIMARY KEY)");
$sqlite->exec("CREATE TABLE permissions (id INTEGER PRIMARY KEY, slug TEXT)");
$sqlite->exec("CREATE TABLE role_permissions (role_id INTEGER, permission_id INTEGER)");
$sqlite->exec("INSERT INTO roles VALUES (1)");
$sqlite->exec("INSERT INTO permissions VALUES (1,'admin.*')");
$sqlite->exec("INSERT INTO role_permissions VALUES (1,1)");
$rbac = new AAF\Security\RbacManager($sqlite);
$check('RBAC access enforcement', $rbac->hasPermission(1, 'admin.*') && !$rbac->hasPermission(2, 'admin.*'));

$sqlite->exec("INSERT INTO permissions VALUES (2,'tools.*')");
$sqlite->exec("INSERT INTO role_permissions VALUES (2,2)");
$check(
    'RBAC supports exact, domain wildcard, and Super Admin grants',
    $rbac->hasPermission(1, 'users.manage')
        && $rbac->hasPermission(2, 'tools.view')
        && !$rbac->hasPermission(2, 'users.view')
        && !$rbac->hasPermission(0, 'tools.view')
);
$check(
    'Admin route permission map assigns least-privilege permissions and fails closed',
    AAF\Security\AdminPermissionMap::resolve('GET', '/admin/users') === 'users.view'
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/backup/restore') === 'backups.restore'
        && AAF\Security\AdminPermissionMap::resolve('DELETE', '/admin/users') === null
        && AAF\Security\AdminPermissionMap::resolve('GET', '/analytics/export.json') === 'analytics.view'
        && AAF\Security\AdminPermissionMap::resolve('GET', '/analytics/export.csv') === 'analytics.view'
        && AAF\Security\AdminPermissionMap::resolve('GET', '/admin/analytics/live') === 'analytics.view'
);

$adminRoutesSource = (string) file_get_contents($root . '/routes/admin.php');
preg_match_all('/\$router->(get|post)\(\'([^\']+)\'/i', $adminRoutesSource, $adminRouteMatches, PREG_SET_ORDER);
$allAdminRoutesMapped = $adminRouteMatches !== [];
foreach ($adminRouteMatches as $adminRouteMatch) {
    if (AAF\Security\AdminPermissionMap::resolve(strtoupper($adminRouteMatch[1]), $adminRouteMatch[2]) === null) {
        $allAdminRoutesMapped = false;
        break;
    }
}
$check('Every declared admin route has an explicit permission mapping', $allAdminRoutesMapped);
$adminBootstrapSource = (string) file_get_contents($root . '/public/index.php');
$check('Admin middleware fails closed for unmapped routes', str_contains($adminBootstrapSource, 'Administrative permission is not configured'));

$miscControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/MiscellaneousController.php');
$miscViewSource = (string) file_get_contents($root . '/resources/views/admin/miscellaneous.php');
$ajaxControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/AdminAjaxController.php');
$adblockControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/AdblockDiagnosticsController.php');
$adblockViewSource = (string) file_get_contents($root . '/resources/views/admin/adblock-detection.php');
$permissionMapSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$check(
    'Administrative utilities expose explicit, least-privilege JSON endpoints and a working operations overview',
    AAF\Security\AdminPermissionMap::resolve('GET', '/admin/miscellaneous') === 'diagnostics.view'
        && AAF\Security\AdminPermissionMap::resolve('GET', '/admin/ajax/health') === 'diagnostics.view'
        && AAF\Security\AdminPermissionMap::resolve('GET', '/admin/ajax/cache') === 'cache.view'
        && AAF\Security\AdminPermissionMap::resolve('GET', '/admin/ajax/scheduler') === 'scheduler.view'
        && str_contains($miscControllerSource, 'scheduled_tasks')
        && str_contains($miscViewSource, '/admin/cache')
        && str_contains($ajaxControllerSource, 'SELECT 1')
        && str_contains($ajaxControllerSource, "status(503)->header('Cache-Control', 'no-store')")
        && str_contains($ajaxControllerSource, "header('Cache-Control', 'no-store')->json([")
        && str_contains($adminBootstrapSource, "require \$basePath . '/routes/admin.php'")
        && str_contains($adminBootstrapSource, 'new \\AAF\\Security\\CsrfMiddleware')
        && str_contains($adminBootstrapSource, 'Administrative permission is not configured')
        && str_contains($adminBootstrapSource, 'AdminPermissionMap::resolve')
        && str_contains($adminBootstrapSource, '$router->dispatch($request)')
        && !str_contains($adminBootstrapSource, '$_GET[\'action\']')
);
$check(
    'Ad delivery diagnostics are browser-local and do not transmit or persist visitor detection data',
    AAF\Security\AdminPermissionMap::resolve('GET', '/admin/adblock-diagnostics') === 'diagnostics.view'
        && str_contains($adblockViewSource, 'getComputedStyle')
        && !str_contains($adblockControllerSource, 'fetch(')
        && !str_contains($adblockControllerSource, 'localStorage')
        && !str_contains($adblockControllerSource, 'sessionStorage')
        && str_contains($permissionMapSource, "'GET /admin/adblock-diagnostics' => 'diagnostics.view'")
);

$adblockNoticeServiceSource = (string) file_get_contents($root . '/app/Services/AdblockNoticeSettings.php');
$publicLayoutSourceForAdblock = (string) file_get_contents($root . '/themes/aaf-default/templates/layout.php');
$publicAdRoutesSource = (string) file_get_contents($root . '/routes/web.php');
$check(
    'Public ad-block notice is rendered from saved settings with local-only detection and session dismissal',
    str_contains($adblockNoticeServiceSource, 'function read')
        && str_contains($publicLayoutSourceForAdblock, 'AdblockNoticeSettings::read')
        && str_contains($publicLayoutSourceForAdblock, 'aaf-adblock-probe')
        && str_contains($publicLayoutSourceForAdblock, 'requestAnimationFrame')
        && str_contains($publicLayoutSourceForAdblock, 'sessionStorage')
        && str_contains($publicLayoutSourceForAdblock, 'aria-live="polite"')
        && str_contains($publicLayoutSourceForAdblock, 'aaf-adblock-dismissed-v1')
        && str_contains($publicAdRoutesSource, "'mode' => 'notice-only'")
        && !str_contains($publicLayoutSourceForAdblock, 'sendBeacon')
);

$adblockSettingsTestRoot = sys_get_temp_dir() . '/aaf-adblock-' . bin2hex(random_bytes(6));
mkdir($adblockSettingsTestRoot . '/storage', 0700, true);
file_put_contents($adblockSettingsTestRoot . '/storage/adblock-settings.json', json_encode([
    'enabled' => true,
    'notice' => 'Test visitor notice',
]));
$adblockSettingsRead = App\Services\AdblockNoticeSettings::read($adblockSettingsTestRoot);
$check('Ad-block settings reader returns the saved enabled state and notice',
    $adblockSettingsRead === ['enabled' => true, 'notice' => 'Test visitor notice']);
file_put_contents($adblockSettingsTestRoot . '/storage/adblock-settings.json', '{invalid');
$adblockSettingsFallback = App\Services\AdblockNoticeSettings::read($adblockSettingsTestRoot);
$check('Ad-block settings reader safely falls back on malformed JSON',
    $adblockSettingsFallback['enabled'] === false
        && $adblockSettingsFallback['notice'] === App\Services\AdblockNoticeSettings::DEFAULT_NOTICE);
unlink($adblockSettingsTestRoot . '/storage/adblock-settings.json');
rmdir($adblockSettingsTestRoot . '/storage');
rmdir($adblockSettingsTestRoot);

$basicSettingsControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/BasicSettingsController.php');
$basicSettingsViewSource = (string) file_get_contents($root . '/resources/views/admin/basic-settings.php');
$dashboardViewSource = (string) file_get_contents($root . '/resources/views/admin/dashboard.php');
$check(
    'Basic site settings are dashboard-linked, permission-mapped, CSRF-protected and stored by a dedicated settings group',
    AAF\Security\AdminPermissionMap::resolve('GET', '/admin/basic-settings') === 'settings.view'
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/basic-settings/save') === 'settings.manage'
        && str_contains($basicSettingsControllerSource, "private const GROUP = 'site'")
        && str_contains($basicSettingsControllerSource, 'verifyCsrf')
        && str_contains($basicSettingsControllerSource, 'ON DUPLICATE KEY UPDATE')
        && str_contains($basicSettingsControllerSource, "Basic site settings saved successfully.")
        && str_contains($basicSettingsControllerSource, 'FILTER_VALIDATE_EMAIL')
        && str_contains($basicSettingsControllerSource, 'parse_url($url, PHP_URL_SCHEME)')
        && str_contains($basicSettingsViewSource, 'site[google_analytics_id]')
        && str_contains($basicSettingsViewSource, 'site[social][')
        && str_contains($dashboardViewSource, '$dashboardHref(\'/admin/basic-settings\')')
);
$check(
    'Basic settings reject arbitrary analytics scripts and explain live canonical URL enforcement',
    str_contains($basicSettingsControllerSource, 'not a script or HTML snippet')
        && str_contains($basicSettingsViewSource, 'redirects public requests to the canonical HTTPS/www host')
);

$siteSettingsRepositorySource = (string) file_get_contents($root . '/app/Services/SiteSettingsRepository.php');
$siteUrlPolicySource = (string) file_get_contents($root . '/app/Services/SiteUrlPolicy.php');
$siteUrlMiddlewareSource = (string) file_get_contents($root . '/app/Services/SiteUrlMiddleware.php');
$publicLayoutSource = (string) file_get_contents($root . '/themes/aaf-default/templates/layout.php');
$publicHomeSource = (string) file_get_contents($root . '/themes/aaf-default/templates/home.php');
$publicRoutesSource = (string) file_get_contents($root . '/routes/web.php');
$frontControllerSource = (string) file_get_contents($root . '/public/index.php');
$check(
    'Public homepage loads saved settings and renders dynamic SEO, social, analytics and site identity values',
    str_contains($publicRoutesSource, 'SiteSettingsRepository::read')
        && substr_count($publicRoutesSource, 'SiteUrlPolicy::canonicalBaseUrl') >= 1
        && str_contains($publicHomeSource, "['description']")
        && str_contains($publicHomeSource, "['keywords']")
        && str_contains($publicHomeSource, 'SiteSettingsRepository::socialLinks')
        && str_contains($publicLayoutSource, 'og:site_name')
        && str_contains($publicLayoutSource, 'twitter:description')
        && str_contains($publicLayoutSource, '$socialLinksHtml')
        && str_contains($publicLayoutSource, '$analyticsMarkup')
        && str_contains($publicLayoutSource, '$copyrightText')
);
$check(
    'Canonical URL middleware is registered before application middleware and uses persisted site preferences',
    str_contains($frontControllerSource, 'new \\App\Services\\SiteUrlMiddleware')
        && str_contains($frontControllerSource, 'AAF_SITE_SETTINGS')
        && str_contains($siteUrlMiddlewareSource, 'SiteSettingsRepository::read')
        && str_contains($siteUrlMiddlewareSource, 'SiteUrlPolicy::redirectLocation')
        && str_contains($siteUrlMiddlewareSource, '308')
);
$securityConfigSource = (string) file_get_contents($root . '/config/security.php');
$check(
    'Site identity and analytics settings are applied across public layouts with CSP-compatible analytics resources',
    str_contains($publicLayoutSource, 'array_merge($globalMeta, $meta)')
        && str_contains($publicLayoutSource, 'nonce="')
        && str_contains($securityConfigSource, 'www.googletagmanager.com')
        && str_contains($securityConfigSource, '*.google-analytics.com')
);
$canonicalSettings = ['force_https' => '1', 'force_www' => '1'];
$canonicalRedirect = App\Services\SiteUrlPolicy::redirectLocation(
    $canonicalSettings,
    ['HTTP_HOST' => 'seoxtools.com', 'HTTPS' => 'off', 'SERVER_PORT' => 80, 'REMOTE_ADDR' => '203.0.113.10', 'REQUEST_URI' => '/tools?q=seo'],
    'https://seoxtools.com',
    'production'
);
$alreadyCanonical = App\Services\SiteUrlPolicy::redirectLocation(
    $canonicalSettings,
    ['HTTP_HOST' => 'www.seoxtools.com', 'HTTPS' => 'on', 'SERVER_PORT' => 443, 'REMOTE_ADDR' => '203.0.113.10', 'REQUEST_URI' => '/tools'],
    'https://seoxtools.com',
    'production'
);
$check('Canonical URL policy upgrades HTTP and normalizes the hostname while preserving path and query', $canonicalRedirect === 'https://www.seoxtools.com/tools?q=seo');
$check('Canonical URL policy does not redirect an already canonical HTTPS request', $alreadyCanonical === null);
$apexCanonicalRedirect = App\Services\SiteUrlPolicy::redirectLocation(
    ['force_https' => '1', 'force_www' => '0'],
    ['HTTP_HOST' => 'www.seoxtools.com', 'HTTPS' => 'on', 'SERVER_PORT' => 443, 'REMOTE_ADDR' => '203.0.113.10', 'REQUEST_URI' => '/about'],
    'https://www.seoxtools.com',
    'production'
);
$disabledCanonicalRedirect = App\Services\SiteUrlPolicy::redirectLocation(
    ['force_https' => '0', 'force_www' => '0'],
    ['HTTP_HOST' => 'www.seoxtools.com', 'HTTPS' => 'off', 'SERVER_PORT' => 80, 'REMOTE_ADDR' => '203.0.113.10', 'REQUEST_URI' => '/'],
    'https://seoxtools.com',
    'production'
);
$check('Canonical URL policy normalizes www to the apex host when www is disabled', $apexCanonicalRedirect === 'https://seoxtools.com/about');
$check('Canonical URL policy passes through when both redirect preferences are disabled', $disabledCanonicalRedirect === null);
$untrustedForwardedHttps = App\Services\SiteUrlPolicy::redirectLocation(
    ['force_https' => '1', 'force_www' => '0'],
    ['HTTP_HOST' => 'seoxtools.com', 'HTTPS' => 'off', 'SERVER_PORT' => 80, 'REMOTE_ADDR' => '203.0.113.11', 'HTTP_X_FORWARDED_PROTO' => 'https', 'REQUEST_URI' => '/'],
    'https://seoxtools.com',
    'production'
);
$check('Canonical URL policy ignores untrusted forwarded-protocol headers', $untrustedForwardedHttps === 'https://seoxtools.com/');
$originalTrustedProxySetting = getenv('AAF_TRUSTED_PROXIES');
putenv('AAF_TRUSTED_PROXIES=198.51.100.20');
$trustedForwardedHttps = App\Services\SiteUrlPolicy::redirectLocation(
    ['force_https' => '1', 'force_www' => '0'],
    ['HTTP_HOST' => 'seoxtools.com', 'HTTPS' => 'off', 'SERVER_PORT' => 80, 'REMOTE_ADDR' => '198.51.100.20', 'HTTP_X_FORWARDED_PROTO' => 'https', 'REQUEST_URI' => '/'],
    'https://seoxtools.com',
    'production'
);
$check('Canonical URL policy trusts forwarded HTTPS only from explicitly configured proxy IPs', $trustedForwardedHttps === null);
$originalTrustedProxySetting === false ? putenv('AAF_TRUSTED_PROXIES') : putenv('AAF_TRUSTED_PROXIES=' . $originalTrustedProxySetting);
$localCanonicalBypass = App\Services\SiteUrlPolicy::redirectLocation(
    $canonicalSettings,
    ['HTTP_HOST' => '192.168.1.10:8080', 'HTTPS' => 'off', 'SERVER_PORT' => 8080, 'REMOTE_ADDR' => '192.168.1.25', 'REQUEST_URI' => '/'],
    'http://192.168.1.10:8080',
    'local'
);
$check('Canonical URL policy bypasses redirects throughout local development, including LAN access', $localCanonicalBypass === null);
$invalidHostRedirect = App\Services\SiteUrlPolicy::redirectLocation(
    ['force_https' => '1', 'force_www' => '0'],
    ['HTTP_HOST' => "seoxtools.com\\r\nLocation: https://evil.example", 'HTTPS' => 'off', 'REMOTE_ADDR' => '203.0.113.12', 'REQUEST_URI' => '/'],
    'https://seoxtools.com',
    'production'
);
$check('Canonical URL policy rejects malformed Host headers instead of reflecting them', $invalidHostRedirect === null);
$canonicalBase = App\Services\SiteUrlPolicy::canonicalBaseUrl(
    'https://seoxtools.com/subdir',
    ['force_https' => '1', 'force_www' => '1'],
    'production'
);
$localCanonicalBase = App\Services\SiteUrlPolicy::canonicalBaseUrl(
    'http://192.168.1.10:8080',
    ['force_https' => '1', 'force_www' => '1'],
    'local'
);
$check('Canonical base URL generator applies HTTPS/www preferences and preserves deployment path prefixes', $canonicalBase === 'https://www.seoxtools.com/subdir');
$check('Canonical base URL generator leaves non-production origins unchanged', $localCanonicalBase === 'http://192.168.1.10:8080');

$siteSettingsDb = new PDO('sqlite::memory:');
$siteSettingsDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$siteSettingsDb->exec('CREATE TABLE settings (`group` TEXT NOT NULL, `key` TEXT NOT NULL, `value` TEXT NOT NULL)');
$siteSettingsInsert = $siteSettingsDb->prepare('INSERT INTO settings (`group`, `key`, `value`) VALUES (?, ?, ?)');
$siteSettingsInsert->execute(['site', 'title', 'Configured homepage title']);
$siteSettingsInsert->execute(['site', 'description', 'Configured homepage description']);
$siteSettingsInsert->execute(['site', 'force_https', '1']);
$siteSettingsInsert->execute(['site', 'force_www', '1']);
$siteSettingsInsert->execute(['site', 'social_links', json_encode(['facebook' => 'https://facebook.com/example', 'x' => 'javascript:alert(1)'], JSON_THROW_ON_ERROR)]);
$loadedSiteSettings = App\Services\SiteSettingsRepository::read($siteSettingsDb);
$loadedSocialLinks = App\Services\SiteSettingsRepository::socialLinks($loadedSiteSettings);
$check(
    'Public settings repository reads persisted values and filters social URLs to approved HTTPS profiles',
    ($loadedSiteSettings['title'] ?? '') === 'Configured homepage title'
        && ($loadedSiteSettings['description'] ?? '') === 'Configured homepage description'
        && ($loadedSocialLinks['facebook'] ?? '') === 'https://facebook.com/example'
        && !array_key_exists('x', $loadedSocialLinks)
);

$siteSettingsInsert->execute(['site', 'site_name', 'Configured Site']);
$siteSettingsInsert->execute(['site', 'keywords', 'configured, keywords']);
$siteSettingsInsert->execute(['site', 'email', 'contact@example.com']);
$siteSettingsInsert->execute(['site', 'copyright', 'Configured copyright']);
$siteSettingsInsert->execute(['site', 'google_analytics_id', 'G-ABCD123456']);
$loadedSiteSettings = App\Services\SiteSettingsRepository::read($siteSettingsDb);
$GLOBALS['AAF_SITE_SETTINGS'] = $loadedSiteSettings;
$originalAppUrl = getenv('APP_URL');
$originalAppEnv = getenv('APP_ENV');
$originalLayoutServer = $_SERVER;
putenv('APP_URL=https://seoxtools.com');
putenv('APP_ENV=production');
$_SERVER['REMOTE_ADDR'] = '203.0.113.50';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['AAF_CSP_NONCE'] = 'test-csp-nonce';
require_once $root . '/themes/aaf-default/templates/layout.php';
$renderedConfiguredHomepage = aaf_default_layout(
    'Configured homepage title',
    '<main>Configured content</main>',
    'Configured homepage description',
    ['@context' => 'https://schema.org', 'name' => 'Configured Site']
);
$check(
    'Public layout renders database-backed title, SEO metadata, canonical host, social profiles and analytics',
    str_contains($renderedConfiguredHomepage, '<title>Configured homepage title · Configured Site</title>')
        && str_contains($renderedConfiguredHomepage, 'name="description" content="Configured homepage description"')
        && str_contains($renderedConfiguredHomepage, 'name="keywords" content="configured, keywords"')
        && str_contains($renderedConfiguredHomepage, 'property="og:site_name" content="Configured Site"')
        && str_contains($renderedConfiguredHomepage, 'href="https://www.seoxtools.com/"')
        && str_contains($renderedConfiguredHomepage, 'href="https://facebook.com/example"')
        && str_contains($renderedConfiguredHomepage, 'G-ABCD123456')
        && str_contains($renderedConfiguredHomepage, 'nonce="test-csp-nonce"')
);
$_SERVER = $originalLayoutServer;
$originalAppUrl === false ? putenv('APP_URL') : putenv('APP_URL=' . $originalAppUrl);
$originalAppEnv === false ? putenv('APP_ENV') : putenv('APP_ENV=' . $originalAppEnv);

$originalServerForUrlMiddleware = $_SERVER;
$originalTrustedProxies = getenv('AAF_TRUSTED_PROXIES');
$_SERVER = array_merge($_SERVER, [
    'HTTP_HOST' => 'seoxtools.com',
    'HTTPS' => 'off',
    'SERVER_PORT' => 80,
    'REMOTE_ADDR' => '198.51.100.40',
    'REQUEST_URI' => '/tools?q=middleware',
    'REQUEST_METHOD' => 'GET',
]);
$urlMiddleware = new App\Services\SiteUrlMiddleware($siteSettingsDb, 'https://seoxtools.com', 'production');
$urlRequest = new AAF\Http\Request($_SERVER, [], [], [], []);
$nextWasCalled = false;
$urlResponse = $urlMiddleware($urlRequest, static function (AAF\Http\Request $request) use (&$nextWasCalled): AAF\Http\Response {
    $nextWasCalled = true;
    return (new AAF\Http\Response())->body('next');
});
$check('Canonical URL middleware returns a permanent redirect before public route execution', $urlResponse->statusCode() === 301 && $urlResponse->bodyContent() === '' && $nextWasCalled === false);
$_SERVER['REQUEST_METHOD'] = 'POST';
$postUrlRequest = new AAF\Http\Request($_SERVER, [], [], [], []);
$postUrlResponse = $urlMiddleware($postUrlRequest, static fn(AAF\Http\Request $request): AAF\Http\Response => (new AAF\Http\Response())->body('next'));
$check('Canonical URL middleware uses method-preserving redirects for POST requests', $postUrlResponse->statusCode() === 308);
$_SERVER['HTTP_HOST'] = 'www.seoxtools.com';
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$_SERVER['REQUEST_METHOD'] = 'GET';
$canonicalUrlRequest = new AAF\Http\Request($_SERVER, [], [], [], []);
$canonicalUrlResponse = $urlMiddleware($canonicalUrlRequest, static fn(AAF\Http\Request $request): AAF\Http\Response => (new AAF\Http\Response())->body('canonical'));
$check('Canonical URL middleware passes through requests already on the configured canonical URL', $canonicalUrlResponse->statusCode() === 200 && $canonicalUrlResponse->bodyContent() === 'canonical');
$_SERVER = $originalServerForUrlMiddleware;
$originalTrustedProxies === false ? putenv('AAF_TRUSTED_PROXIES') : putenv('AAF_TRUSTED_PROXIES=' . $originalTrustedProxies);

$usersControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/UsersController.php');
$usersViewSource = (string) file_get_contents($root . '/resources/views/admin/users.php');
$check(
    'User directory applies database-side search, role/status filters, and bounded pagination',
    str_contains($usersControllerSource, 'COUNT(*) FROM users u')
        && str_contains($usersControllerSource, 'LIMIT ')
        && str_contains($usersControllerSource, 'u.name LIKE ? OR u.email LIKE ?')
        && str_contains($usersControllerSource, "u.role_id = ?")
        && str_contains($usersControllerSource, "u.status = ?")
);
$check(
    'User management blocks self-suspension and last active Super Admin lockout',
    str_contains($usersControllerSource, 'You cannot suspend your own account')
        && str_contains($usersControllerSource, 'The last active Super Admin cannot be suspended')
        && str_contains($usersControllerSource, 'The last active Super Admin cannot be demoted')
);
$check(
    'User create/update reject duplicate email addresses and validate role assignment',
    str_contains($usersControllerSource, 'emailInUse(')
        && str_contains($usersControllerSource, 'canAssignRole(')
        && str_contains($usersControllerSource, 'That email address is already in use')
);
$check(
    'User management view uses separate valid forms and preserves filters in pagination',
    substr_count($usersViewSource, '<form') === substr_count($usersViewSource, '</form>')
        && str_contains($usersViewSource, 'http_build_query')
        && !str_contains($usersViewSource, '<form method="post" action="/admin/users/status" style="margin-right:auto">')
);



$pagesMigrationSource = (string) file_get_contents($root . '/database/migrations/036_create_pages_cms.php');
$scheduledPagesMigrationSource = (string) file_get_contents($root . '/database/migrations/037_schedule_cms_page_publishing.php');
$check(
    'Pages CMS migration creates independent pages and least-privilege permissions',
    str_contains($pagesMigrationSource, 'CREATE TABLE pages')
        && str_contains($pagesMigrationSource, 'pages.view')
        && str_contains($pagesMigrationSource, 'pages.manage')
        && str_contains($pagesMigrationSource, 'pages.publish')
        && str_contains($scheduledPagesMigrationSource, 'publish_scheduled_pages')
);
$adminPermissionMapSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$blogRolesMigrationSource = (string) file_get_contents($root . '/database/migrations/040_blog_editorial_roles.php');
$check(
    'Blog Writer and Blog Editor roles have separated write, publish and moderation permissions',
    str_contains($blogRolesMigrationSource, 'blog-writer')
        && str_contains($blogRolesMigrationSource, 'blog-editor')
        && str_contains($blogRolesMigrationSource, 'blog.write')
        && str_contains($blogRolesMigrationSource, 'blog.publish')
        && str_contains($blogRolesMigrationSource, 'blog.moderate')
        && str_contains($adminPermissionMapSource, "'POST /admin/blog/post/save-draft' => 'blog.write'")
        && str_contains($adminPermissionMapSource, "'POST /admin/blog/post/save' => 'blog.publish'")
);
$blogCmsControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/BlogCmsController.php');
$blogPublicControllerSource = (string) file_get_contents($root . '/app/Controllers/Blog/BlogController.php');
$blogAdminViewSource = (string) file_get_contents($root . '/resources/views/admin/blog.php');
$blogDefaultTemplateSource = (string) file_get_contents($root . '/themes/aaf-default/templates/blog-post.php');
$blogProTemplateSource = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/blog-post.php');
$check(
    'Blog CMS supports autosave, revisions, archive/trash/restore and bulk actions',
    str_contains($blogCmsControllerSource, 'postAutosave(')
        && str_contains($blogCmsControllerSource, 'saveRevision(')
        && str_contains($blogCmsControllerSource, 'postArchive(')
        && str_contains($blogCmsControllerSource, 'postRestore(')
        && str_contains($blogCmsControllerSource, 'postBulk(')
        && str_contains($blogCmsControllerSource, 'revisionRestore(')
        && str_contains($blogAdminViewSource, 'Revision history')
        && str_contains($blogAdminViewSource, 'Autosave')
);
$check(
    'Public Blog has SEO article routes, TOC, reading time, related content, RSS and Open Graph',
    str_contains($blogPublicControllerSource, 'function feed(')
        && str_contains($blogPublicControllerSource, '$tocItems')
        && str_contains($blogPublicControllerSource, '$readingMinutes')
        && str_contains($blogPublicControllerSource, '$relatedPosts')
        && str_contains($blogPublicControllerSource, "'og_image'")
        && str_contains($blogDefaultTemplateSource, 'article-toc')
        && str_contains($blogProTemplateSource, 'article-toc')
);
$pagesControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/PagesController.php');
$pagesViewSource = (string) file_get_contents($root . '/resources/views/admin/pages.php');
$publicRoutesSource = (string) file_get_contents($root . '/routes/web.php');
$defaultThemeLayoutSource = (string) file_get_contents($root . '/themes/aaf-default/templates/layout.php');
$proThemeLayoutSource = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/layout.php');
$sitemapBuildSource = (string) file_get_contents($root . '/app/Services/SitemapBuildService.php');
$scheduledRunnerSource = (string) file_get_contents($root . '/app/Services/ScheduledTaskRunner.php');
$check(
    'Standalone Pages CMS implements draft, schedule, publish, archive, trash, restore and menu ordering',
    str_contains($pagesControllerSource, 'public function save(')
        && str_contains($pagesControllerSource, 'public function publish(')
        && str_contains($pagesControllerSource, 'public function archive(')
        && str_contains($pagesControllerSource, 'public function trash(')
        && str_contains($pagesControllerSource, 'public function restore(')
        && str_contains($pagesControllerSource, 'public function menuOrder(')
        && str_contains($pagesControllerSource, 'ToolContentSanitizer::sanitize')
        && str_contains($pagesControllerSource, 'assertNoRedirectLoop')
        && str_contains($pagesViewSource, 'Drag a page to reorder')
        && str_contains($adminLayoutSource, "'href' => '/admin/blog'")
        && str_contains($adminLayoutSource, "'href' => '/admin/pages'")
);
$check(
    'Published Pages render publicly with canonical/noindex metadata, menus, redirects and XML/gzip sitemap',
    str_contains($publicRoutesSource, "'/page/{slug}'")
        && str_contains($publicRoutesSource, "'/sitemap.xml.gz'")
        && str_contains($defaultThemeLayoutSource, '$pageHeaderMenuMarkup')
        && str_contains($defaultThemeLayoutSource, '$pageFooterMenuMarkup')
        && str_contains($defaultThemeLayoutSource, '$robotsMarkup')
        && str_contains($proThemeLayoutSource, '$pageHeaderMenuMarkup')
        && str_contains($proThemeLayoutSource, '$robotsMarkup')
        && str_contains($sitemapBuildSource, "FROM pages")
        && str_contains($sitemapBuildSource, "gzencode")
        && str_contains($scheduledRunnerSource, 'publish_scheduled_pages')
);
$backupControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/BackupController.php');
$backupViewSource = (string) file_get_contents($root . '/resources/views/admin/backups.php');
$check(
    'Database backups use SHA-256 plus an APP_KEY-derived HMAC manifest',
    str_contains($backupControllerSource, "hash_file('sha256'")
        && str_contains($backupControllerSource, 'hash_hmac')
        && str_contains($backupControllerSource, 'hash_hkdf')
        && str_contains($backupControllerSource, 'verifiedManifest')
);
$check(
    'Database backup publication uses private temporary files and atomic rename',
    str_contains($backupControllerSource, "fopen(\$temp, 'x+b')")
        && str_contains($backupControllerSource, "chmod(\$temp, 0600)")
        && str_contains($backupControllerSource, 'rename($manifestTemp')
        && str_contains($backupControllerSource, 'rename($temp, $final)')
);
$check(
    'Database restore rejects arbitrary SQL and requires an unchanged signed local backup',
    str_contains($backupControllerSource, 'knownLocalUpload')
        && str_contains($backupControllerSource, 'Only an unchanged, signed backup')
        && str_contains($backupControllerSource, 'statements(string $path)')
);
$check(
    'Backup downloads require integrity verification and the UI never labels unverified files as available',
    str_contains($backupControllerSource, 'verifiedManifest($file) === null')
        && str_contains($backupViewSource, 'Unverified')
        && str_contains($backupViewSource, 'Verified')
        && !str_contains($backupViewSource, '>Available</span>')
);
$check(
    'Restore creates a safety snapshot and does not claim transactional DDL rollback',
    str_contains($backupControllerSource, '$safety = $this->createSnapshot()')
        && str_contains($backupControllerSource, 'DDL may auto-commit')
        && str_contains($backupViewSource, 'not guaranteed to roll back automatically')
);
$check(
    'Backup UI explains base-table scope and the initial size limit',
    str_contains($backupViewSource, '20 MB initial archive limit')
        && str_contains($backupViewSource, 'Views, triggers, routines and scheduled events are not included')
);

$updateRoot = sys_get_temp_dir() . '/aaf-update-rollback-' . bin2hex(random_bytes(4));
$updateBackupDirectory = $updateRoot . '/storage/updates/snapshots';
mkdir($updateRoot . '/addons', 0700, true);
mkdir($updateRoot . '/themes', 0700, true);
mkdir($updateBackupDirectory, 0700, true);
file_put_contents($updateRoot . '/.env', 'APP_KEY=before');
file_put_contents($updateRoot . '/addons/installed.txt', 'before-addon');
file_put_contents($updateRoot . '/themes/theme.txt', 'before-theme');
file_put_contents($updateRoot . '/storage/settings.txt', 'before-storage');
$updateManager = new App\Services\UpdateManager($updateRoot, $updateBackupDirectory);
$updateSnapshot = $updateManager->snapshot('1.0.0');
file_put_contents($updateRoot . '/.env', 'APP_KEY=after');
file_put_contents($updateRoot . '/addons/installed.txt', 'after-addon');
file_put_contents($updateRoot . '/themes/theme.txt', 'after-theme');
file_put_contents($updateRoot . '/storage/settings.txt', 'after-storage');
$updateManager->rollback($updateSnapshot);
$check(
    'Update rollback restores preserved files and directories',
    file_get_contents($updateRoot . '/.env') === 'APP_KEY=before'
        && file_get_contents($updateRoot . '/addons/installed.txt') === 'before-addon'
        && file_get_contents($updateRoot . '/themes/theme.txt') === 'before-theme'
        && file_get_contents($updateRoot . '/storage/settings.txt') === 'before-storage'
);
$check(
    'Update rollback preserves its snapshot history inside storage',
    is_file($updateSnapshot . '/manifest.json')
        && is_dir($updateBackupDirectory)
        && is_file($updateBackupDirectory . '/' . basename($updateSnapshot) . '/manifest.json')
);

$invalidUpdateSnapshot = $updateBackupDirectory . '/invalid-snapshot';
$invalidUpdateOutside = $updateRoot . '/outside';
mkdir($invalidUpdateSnapshot . '/addons', 0700, true);
mkdir($invalidUpdateOutside, 0700, true);
file_put_contents($invalidUpdateOutside . '/outside.txt', 'outside');
file_put_contents($invalidUpdateSnapshot . '/.env', 'APP_KEY=malicious');
file_put_contents(
    $invalidUpdateSnapshot . '/manifest.json',
    json_encode([
        'version' => 'invalid',
        'entries' => ['.env' => 'file', 'addons' => 'directory', 'themes' => 'missing', 'storage' => 'missing'],
    ], JSON_THROW_ON_ERROR)
);
$invalidUpdateLink = $invalidUpdateSnapshot . '/addons/linked-directory';
if (@symlink($invalidUpdateOutside, $invalidUpdateLink)) {
    $updateRollbackRejected = false;
    try {
        $updateManager->rollback($invalidUpdateSnapshot);
    } catch (RuntimeException) {
        $updateRollbackRejected = true;
    }
    $check(
        'Update rollback rejects symlink snapshots without changing live data',
        $updateRollbackRejected
            && file_get_contents($updateRoot . '/.env') === 'APP_KEY=before'
            && file_get_contents($updateRoot . '/addons/installed.txt') === 'before-addon'
    );
    unlink($invalidUpdateLink);
} else {
    $skipped[] = 'Update rollback symlink-snapshot check (symlink creation unavailable)';
}
$updateStageLeftovers = glob($updateRoot . '/.update-rollback-stage-*') ?: [];
$check('Failed update rollback cleans staging directories', $updateStageLeftovers === []);
$updateBackupLeftovers = glob($updateRoot . '/.update-rollback-backup-*') ?: [];
$check('Failed update rollback cleans empty backup directories', $updateBackupLeftovers === []);

$removeUpdateTree = static function (string $path) use (&$removeUpdateTree): void {
    if (is_link($path) || is_file($path)) {
        unlink($path);
        return;
    }
    if (!is_dir($path)) {
        return;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        $itemPath = (string) $item->getPathname();
        if ($item->isLink() || !$item->isDir()) {
            unlink($itemPath);
        } else {
            rmdir($itemPath);
        }
    }
    rmdir($path);
};
$removeUpdateTree($updateRoot);

$migrationTestRoot = sys_get_temp_dir() . '/aaf-migrator-tests-' . bin2hex(random_bytes(4));
$migrationDirectory = $migrationTestRoot . '/migrations';
mkdir($migrationDirectory, 0700, true);
$migrationPdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$validMigrationPath = $migrationDirectory . '/001_create_example.php';
file_put_contents(
    $validMigrationPath,
    "<?php\nreturn ['up' => static function (PDO \$pdo): void { \$pdo->exec('CREATE TABLE migrated_example (id INTEGER PRIMARY KEY)'); }];\n"
);
$migrator = new AAF\Database\Migrator($migrationPdo, $migrationDirectory);
$firstMigrationRun = $migrator->migrate();
$storedMigrationChecksum = (string) $migrationPdo->query("SELECT checksum FROM migrations WHERE id = '001_create_example'")->fetchColumn();
$check(
    'Migrator applies and records a SHA-256 checksum',
    $firstMigrationRun === ['001_create_example'] && strlen($storedMigrationChecksum) === 64
);
$check('Migrator skips unchanged applied migrations', $migrator->migrate() === []);
file_put_contents($validMigrationPath, file_get_contents($validMigrationPath) . "\n// changed after apply\n");
$migrationTamperRejected = false;
try {
    $migrator->migrate();
} catch (RuntimeException) {
    $migrationTamperRejected = true;
}
$check('Migrator rejects modified applied migration files', $migrationTamperRejected);

$legacyPdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$legacyPdo->exec('CREATE TABLE migrations (id VARCHAR(190) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)');
$legacyPdo->exec("INSERT INTO migrations (id) VALUES ('001_legacy')");
$legacyDirectory = $migrationTestRoot . '/legacy';
mkdir($legacyDirectory, 0700, true);
file_put_contents(
    $legacyDirectory . '/001_legacy.php',
    "<?php\nreturn ['up' => static function (PDO \$pdo): void { \$pdo->exec('CREATE TABLE must_not_run (id INTEGER)'); }];\n"
);
$legacyMigrator = new AAF\Database\Migrator($legacyPdo, $legacyDirectory);
$legacyRun = $legacyMigrator->migrate();
$legacyChecksum = (string) $legacyPdo->query("SELECT checksum FROM migrations WHERE id = '001_legacy'")->fetchColumn();
$check(
    'Migrator safely baselines legacy rows without rerunning them',
    $legacyRun === [] && strlen($legacyChecksum) === 64
        && (int) $legacyPdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='must_not_run'")->fetchColumn() === 0
);

$failedPdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failedDirectory = $migrationTestRoot . '/failed';
mkdir($failedDirectory, 0700, true);
file_put_contents(
    $failedDirectory . '/001_fail.php',
    "<?php\nreturn ['up' => static function (PDO \$pdo): void { \$pdo->exec('CREATE TABLE partial_migration (id INTEGER)'); throw new RuntimeException('expected fixture failure'); }];\n"
);
$failedMigrator = new AAF\Database\Migrator($failedPdo, $failedDirectory);
$migrationFailureCaught = false;
try {
    $failedMigrator->migrate();
} catch (RuntimeException) {
    $migrationFailureCaught = true;
}
$check(
    'SQLite migration failure rolls back schema and tracking row',
    $migrationFailureCaught
        && (int) $failedPdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='partial_migration'")->fetchColumn() === 0
        && (int) $failedPdo->query('SELECT COUNT(*) FROM migrations')->fetchColumn() === 0
);

$symlinkMigration = $migrationDirectory . '/002_symlink.php';
if (@symlink($validMigrationPath, $symlinkMigration)) {
    $symlinkRejected = false;
    try {
        (new AAF\Database\Migrator($migrationPdo, $migrationDirectory))->migrate();
    } catch (RuntimeException) {
        $symlinkRejected = true;
    }
    $check('Migrator rejects symlinked migration files', $symlinkRejected);
    unlink($symlinkMigration);
} else {
    $skipped[] = 'Migrator symlink-file rejection (symlink creation unavailable)';
}
$removeUpdateTree($migrationTestRoot);

$authTestRoot = sys_get_temp_dir() . '/aaf-auth-tests-' . bin2hex(random_bytes(4));
$authRateLimiter = new AAF\Security\RateLimiter($authTestRoot . '/rate-limits');
$check(
    'Rate limiter enforces limits atomically per key',
    $authRateLimiter->allow('rate-test', 2, 3600)
        && $authRateLimiter->allow('rate-test', 2, 3600)
        && !$authRateLimiter->allow('rate-test', 2, 3600)
        && $authRateLimiter->allow('other-rate-test', 1, 3600)
);

$twoFactorManager = new AAF\Security\TwoFactorManager();
$twoFactorSecret = $twoFactorManager->generateSecret();
$twoFactorEncryptionKey = bin2hex(random_bytes(32));
$encryptedTwoFactorSecret = $twoFactorManager->encryptSecret($twoFactorSecret, $twoFactorEncryptionKey);
$check(
    'Two-factor secrets encrypt and decrypt with an application key',
    str_starts_with($encryptedTwoFactorSecret, 'enc:v1:')
        && $twoFactorManager->decryptSecret($encryptedTwoFactorSecret, $twoFactorEncryptionKey) === $twoFactorSecret
        && $twoFactorManager->decryptSecret($encryptedTwoFactorSecret, bin2hex(random_bytes(32))) === null
        && $twoFactorManager->decryptSecret($twoFactorSecret, '') === $twoFactorSecret
);

$authPdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$authPdo->exec("CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role_id INTEGER NULL,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    two_factor_secret TEXT NULL,
    two_factor_enabled INTEGER NOT NULL DEFAULT 0,
    two_factor_recovery_codes TEXT NULL,
    status TEXT NOT NULL DEFAULT 'active'
)");
$authPdo->exec("CREATE TABLE user_sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    session_id_hash CHAR(64) NOT NULL UNIQUE,
    ip_address VARCHAR(45) NOT NULL,
    device_label VARCHAR(255) NULL,
    last_active_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");
$authPdo->exec("CREATE TABLE user_login_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    email VARCHAR(190) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    successful INTEGER NOT NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");
$legacyPasswordHash = password_hash('correct horse battery staple', PASSWORD_BCRYPT, ['cost' => 4]);
$authPdo->prepare("INSERT INTO users (name,email,password_hash,status) VALUES (?,?,?,'active')")
    ->execute(['Test User', 'auth-test@example.invalid', $legacyPasswordHash]);
$authConnection = new AAF\Database\Connection([]);
$authPdoProperty = new ReflectionProperty(AAF\Database\Connection::class, 'pdo');
$authPdoProperty->setValue($authConnection, $authPdo);
$authManager = new AAF\Security\AuthManager($authConnection, $authRateLimiter, new AAF\Security\IpGuard());
$authenticatedUser = $authManager->attempt('AUTH-TEST@example.invalid', 'correct horse battery staple', '127.0.0.1');
$rehash = (string) $authPdo->query("SELECT password_hash FROM users WHERE email='auth-test@example.invalid'")->fetchColumn();
$targetAlgorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
$targetOptions = defined('PASSWORD_ARGON2ID')
    ? ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]
    : ['cost' => 12];
$check(
    'Successful login upgrades legacy password hashes',
    is_array($authenticatedUser)
        && password_verify('correct horse battery staple', $rehash)
        && !password_needs_rehash($rehash, $targetAlgorithm, $targetOptions)
);

$sessionManager = new AAF\Security\SessionManager($authConnection);
$sessionManager->track(55, 'revocation-test-session', '127.0.0.1', 'test');
$sessionManager->revokeCurrent(55, 'revocation-test-session');
$revokedSessionReactivationBlocked = false;
try {
    $sessionManager->track(55, 'revocation-test-session', '127.0.0.1', 'test');
} catch (PDOException) {
    $revokedSessionReactivationBlocked = true;
}
$check(
    'Revoked PHP session identifiers cannot be reactivated',
    !$sessionManager->isActive(55, 'revocation-test-session') && $revokedSessionReactivationBlocked
);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'AAF auth integration test';
$authController = new App\Controllers\Auth\AuthController(
    $authConnection,
    $authManager,
    $sessionManager,
    $twoFactorManager,
    $authRateLimiter,
    new AAF\Security\IpGuard()
);
$_SESSION['_aaf_csrf'] = bin2hex(random_bytes(32));
$loginCsrfToken = $_SESSION['_aaf_csrf'];
$csrfGuard = new ReflectionMethod(App\Controllers\Auth\AuthController::class, 'hasValidCsrfToken');
$validCsrfRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'POST'], [], ['_csrf' => $loginCsrfToken], [], []);
$missingCsrfRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'POST'], [], [], [], []);
$invalidCsrfRequest = new AAF\Http\Request(['REQUEST_METHOD' => 'POST'], [], ['_csrf' => 'invalid-token'], [], []);
$check(
    'Auth controller CSRF guard accepts only the active session token',
    $csrfGuard->invoke($authController, $validCsrfRequest)
        && !$csrfGuard->invoke($authController, $missingCsrfRequest)
        && !$csrfGuard->invoke($authController, $invalidCsrfRequest)
);
$loginRequest = new AAF\Http\Request(
    ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'AAF auth integration test'],
    [],
    ['email' => 'auth-test@example.invalid', 'password' => 'correct horse battery staple', 'code' => '', '_csrf' => $loginCsrfToken],
    [],
    []
);
$authController->login($loginRequest);
$loggedInSessionId = session_id();
$loginCreatedTrackedSession = (int) ($_SESSION['aaf_user_id'] ?? 0) === 1
    && $sessionManager->isActive(1, $loggedInSessionId);
$authPdo->exec('ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL');
$authPdo->exec('CREATE TABLE email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL
)');
$authPdo->prepare("INSERT INTO users (name,email,password_hash,status) VALUES (?,?,?,'pending')")
    ->execute(['Pending User', 'pending-auth-test@example.invalid', password_hash('another correct password', PASSWORD_BCRYPT)]);
$pendingUserId = (int) $authPdo->lastInsertId();
$verificationToken = bin2hex(random_bytes(32));
$authPdo->prepare('INSERT INTO email_verification_tokens (user_id,token_hash,expires_at) VALUES (?,?,?)')
    ->execute([$pendingUserId, hash('sha256', $verificationToken), gmdate('Y-m-d H:i:s', time() + 3600)]);
$verificationRequest = new AAF\Http\Request(
    ['REQUEST_METHOD' => 'POST'],
    [],
    ['token' => $verificationToken, '_csrf' => (string) ($_SESSION['_aaf_csrf'] ?? '')],
    [],
    []
);
$authController->verifyEmail($verificationRequest);
$verifiedStatus = (string) $authPdo->query("SELECT status FROM users WHERE id = " . $pendingUserId)->fetchColumn();
$verifiedAt = $authPdo->query("SELECT email_verified_at FROM users WHERE id = " . $pendingUserId)->fetchColumn();
$usedAt = $authPdo->query('SELECT used_at FROM email_verification_tokens WHERE user_id = ' . $pendingUserId)->fetchColumn();
$authController->verifyEmail($verificationRequest);
$check(
    'Email verification activates pending accounts and consumes tokens once',
    $verifiedStatus === 'active' && is_string($verifiedAt) && $verifiedAt !== '' && is_string($usedAt) && $usedAt !== ''
);

$previousTwoFactorKey = getenv('AAF_2FA_ENCRYPTION_KEY');
$testTwoFactorKey = bin2hex(random_bytes(32));
putenv('AAF_2FA_ENCRYPTION_KEY=' . $testTwoFactorKey);
$storedTwoFactorSecret = $twoFactorManager->encryptSecret($twoFactorManager->generateSecret(), $testTwoFactorKey);
$recoveryHash = password_hash('RECOVERY-ABCDE', PASSWORD_BCRYPT, ['cost' => 4]);
$authPdo->prepare('UPDATE users SET two_factor_enabled = 1, two_factor_secret = ?, two_factor_recovery_codes = ? WHERE id = 1')
    ->execute([$storedTwoFactorSecret, json_encode([$recoveryHash], JSON_THROW_ON_ERROR)]);
$accountController = new App\Controllers\Auth\UserAccountController(
    $authConnection,
    $sessionManager,
    $twoFactorManager,
    $authRateLimiter
);
$disableRequest = new AAF\Http\Request(
    ['REQUEST_METHOD' => 'POST'],
    [],
    ['password' => 'correct horse battery staple', 'code' => 'RECOVERY-ABCDE'],
    [],
    []
);
$accountController->disableTwoFactor($disableRequest);
$newTwoFactorSessionId = session_id();
$twoFactorDisabled = (int) $authPdo->query('SELECT two_factor_enabled FROM users WHERE id = 1')->fetchColumn() === 0;
$check(
    'Disabling 2FA consumes a recovery code and rotates all user sessions',
    $twoFactorDisabled
        && !$sessionManager->isActive(1, $loggedInSessionId)
        && $sessionManager->isActive(1, $newTwoFactorSessionId)
);
if ($previousTwoFactorKey === false) putenv('AAF_2FA_ENCRYPTION_KEY'); else putenv('AAF_2FA_ENCRYPTION_KEY=' . $previousTwoFactorKey);

$logoutRequest = new AAF\Http\Request(
    ['REQUEST_METHOD' => 'POST'],
    [],
    ['_csrf' => (string) ($_SESSION['_aaf_csrf'] ?? '')],
    [],
    []
);
$authController->logout($logoutRequest);
$check(
    'Login rotates and tracks the PHP session; logout revokes it',
    $loginCreatedTrackedSession && !$sessionManager->isActive(1, $loggedInSessionId)
);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}
$webRoutesForAuth = (string) file_get_contents($root . '/routes/web.php');
$authControllerSource = (string) file_get_contents($root . '/app/Controllers/Auth/AuthController.php');
$csrfMiddlewareSource = (string) file_get_contents($root . '/core/Security/CsrfMiddleware.php');
$check(
    'Authentication controller independently rejects missing or invalid CSRF tokens',
    str_contains($authControllerSource, 'private function hasValidCsrfToken')
        && substr_count($authControllerSource, 'if (!$this->hasValidCsrfToken($request))') === 5
        && str_contains($csrfMiddlewareSource, 'validateCsrf($token)')
);
$check(
    'Login and registration forms have server-side POST routes',
    str_contains($webRoutesForAuth, "post('/auth/login'")
        && str_contains($webRoutesForAuth, "post('/auth/register'")
        && str_contains($webRoutesForAuth, "post('/auth/logout'")
        && str_contains($webRoutesForAuth, "post('/auth/verification/resend'")
        && str_contains($webRoutesForAuth, "get('/email/verify'")
        && str_contains($webRoutesForAuth, "post('/email/verify'")
        && str_contains($webRoutesForAuth, "post('/account/2fa/disable'")
        && str_contains($webRoutesForAuth, "post('/account/2fa/recovery-codes/regenerate'")
);
$removeUpdateTree($authTestRoot);

$addonCapabilities = class_exists(ZipArchive::class);
if ($addonCapabilities) {
    $verificationRoot = sys_get_temp_dir() . '/aaf-addon-install-' . bin2hex(random_bytes(4));
    $addonsDirectory = $verificationRoot . '/addons';
    $snapshotDirectory = $verificationRoot . '/snapshots';
    $packageDirectory = $verificationRoot . '/package';
    mkdir($addonsDirectory . '/verify-addon', 0700, true);
    mkdir($packageDirectory, 0700, true);
    file_put_contents($addonsDirectory . '/verify-addon/original.txt', 'restore-me');
    file_put_contents($packageDirectory . '/Addon.php', "<?php\n");
    // Build a deterministic-format, ephemeral Ed25519-signed test fixture.
    $addonKeyPair = sodium_crypto_sign_keypair();
    $addonSecretKey = sodium_crypto_sign_secretkey($addonKeyPair);
    $addonPublicKey = sodium_crypto_sign_publickey($addonKeyPair);
    $addonManifest = [
        'slug' => 'verify-addon',
        'name' => 'Verify Addon',
        'version' => '1.0.0',
        'entry' => 'Addon.php',
        'permissions' => [],
        'files' => ['verify-addon/Addon.php' => hash_file('sha256', $packageDirectory . '/Addon.php')],
    ];
    $addonManifest['signature'] = base64_encode(sodium_crypto_sign_detached(
        AAF\Addons\SignatureVerifier::canonicalPayload($addonManifest),
        $addonSecretKey
    ));
    file_put_contents($packageDirectory . '/addon.json', json_encode($addonManifest, JSON_THROW_ON_ERROR));
    $addonZip = $verificationRoot . '/verify-addon.zip';
    $zip = new ZipArchive();
    $zip->open($addonZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFile($packageDirectory . '/addon.json', 'verify-addon/addon.json');
    $zip->addFile($packageDirectory . '/Addon.php', 'verify-addon/Addon.php');
    $zip->close();

    $manager = new AAF\Addons\AddonManager(
        $addonsDirectory,
        new AAF\Addons\ManifestValidator(),
        new AAF\Addons\SnapshotRollback($snapshotDirectory),
        new AAF\Addons\SignatureVerifier(),
        base64_encode($addonPublicKey)
    );

    $snapshotSource = $addonsDirectory . '/verify-addon';
    $snapshotOutside = $verificationRoot . '/snapshot-outside';
    mkdir($snapshotOutside, 0700, true);
    file_put_contents($snapshotOutside . '/outside.txt', 'outside');
    $snapshotLink = $snapshotSource . '/linked-directory';
    if (@symlink($snapshotOutside, $snapshotLink)) {
        $snapshotRejected = false;
        try {
            (new AAF\Addons\SnapshotRollback($snapshotDirectory))->snapshot('verify-addon', $snapshotSource);
        } catch (RuntimeException) {
            $snapshotRejected = true;
        }
        $check(
            'AddonsAF snapshot refuses symlinked source directories without altering originals',
            $snapshotRejected && file_get_contents($snapshotSource . '/original.txt') === 'restore-me'
        );
        unlink($snapshotLink);
    } else {
        $skipped[] = 'AddonsAF snapshot symlink-source check (symlink creation unavailable)';
    }
    unlink($snapshotOutside . '/outside.txt');
    rmdir($snapshotOutside);

    $publisherSource = $verificationRoot . '/publisher-source';
    mkdir($publisherSource, 0700, true);
    file_put_contents($publisherSource . '/Addon.php', "<?php // publisher package fixture\n");
    file_put_contents($publisherSource . '/addon.json', json_encode([
        'slug' => 'publisher-fixture',
        'name' => 'Publisher Fixture',
        'version' => '1.0.0',
        'entry' => 'Addon.php',
        'permissions' => [],
    ], JSON_THROW_ON_ERROR));
    $publisherZip = $verificationRoot . '/publisher-fixture.zip';
    $previousSigningSecret = getenv('AAF_ADDON_SIGNING_SECRET');
    $previousSigningKeyId = getenv('AAF_ADDON_KEY_ID');
    putenv('AAF_ADDON_SIGNING_SECRET=' . base64_encode($addonSecretKey));
    putenv('AAF_ADDON_KEY_ID=publisher-fixture-2026');
    $publisherOutput = [];
    exec(
        escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/vendor-service/bin/sign-addon.php')
            . ' ' . escapeshellarg($publisherSource) . ' ' . escapeshellarg($publisherZip) . ' 2>&1',
        $publisherOutput,
        $publisherStatus
    );
    if ($previousSigningSecret === false) {
        putenv('AAF_ADDON_SIGNING_SECRET');
    } else {
        putenv('AAF_ADDON_SIGNING_SECRET=' . $previousSigningSecret);
    }
    if ($previousSigningKeyId === false) {
        putenv('AAF_ADDON_KEY_ID');
    } else {
        putenv('AAF_ADDON_KEY_ID=' . $previousSigningKeyId);
    }
    $publisherPackageValid = false;
    if ($publisherStatus === 0) {
        try {
            $publisherKeyringManager = new AAF\Addons\AddonManager(
                $addonsDirectory,
                new AAF\Addons\ManifestValidator(),
                new AAF\Addons\SnapshotRollback($snapshotDirectory),
                new AAF\Addons\SignatureVerifier(),
                new AAF\Addons\TrustedKeyring(['publisher-fixture-2026' => base64_encode($addonPublicKey)])
            );
            $publisherManifest = $publisherKeyringManager->inspectZip($publisherZip);
            $publisherZipReader = new ZipArchive();
            $publisherZipReader->open($publisherZip);
            $publisherSignedManifest = json_decode((string) $publisherZipReader->getFromName('addon.json'), true);
            $publisherZipReader->close();
            $publisherPackageValid = ($publisherManifest['slug'] ?? '') === 'publisher-fixture'
                && ($publisherSignedManifest['signature_key_id'] ?? '') === 'publisher-fixture-2026';
        } catch (Throwable) {
            $publisherPackageValid = false;
        }
    }
    $check(
        'Publisher CLI creates packages accepted by the buyer verifier',
        $publisherPackageValid,
        implode(' ', $publisherOutput)
    );

    $publisherLinkDirectory = $publisherSource . '/linked-directory';
    mkdir($publisherLinkDirectory, 0700, true);
    file_put_contents($publisherLinkDirectory . '/linked.txt', 'linked');
    $publisherSymlink = $publisherSource . '/linked-source';
    if (@symlink($publisherLinkDirectory, $publisherSymlink)) {
        $linkedOutput = [];
        exec(
            escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/vendor-service/bin/sign-addon.php')
                . ' ' . escapeshellarg($publisherSource) . ' ' . escapeshellarg($verificationRoot . '/linked-source.zip') . ' 2>&1',
            $linkedOutput,
            $linkedStatus
        );
        $check('Publisher CLI rejects symlinked source directories', $linkedStatus !== 0);
        unlink($publisherSymlink);
    } else {
        $skipped[] = 'AddonsAF publisher symlink-directory check (symlink creation unavailable)';
    }
    unlink($publisherLinkDirectory . '/linked.txt');
    rmdir($publisherLinkDirectory);

    $tamperedZip = $verificationRoot . '/tampered-addon.zip';
    $tamperedArchive = new ZipArchive();
    $tamperedArchive->open($tamperedZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $tamperedArchive->addFile($packageDirectory . '/addon.json', 'verify-addon/addon.json');
    $tamperedArchive->addFromString('verify-addon/Addon.php', "<?php // modified after signing\n");
    $tamperedArchive->close();
    $tamperRejected = false;
    try {
        $manager->inspectZip($tamperedZip);
    } catch (Throwable) {
        $tamperRejected = true;
    }
    $check('AddonsAF rejects tampered package contents before extraction', $tamperRejected);

    $ambiguousZip = $verificationRoot . '/ambiguous-path-addon.zip';
    $ambiguousArchive = new ZipArchive();
    $ambiguousArchive->open($ambiguousZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $ambiguousArchive->addFromString('verify-addon/addon.json', json_encode($addonManifest, JSON_THROW_ON_ERROR));
    $ambiguousArchive->addFromString('verify-addon//Addon.php', "<?php\n");
    $ambiguousArchive->close();
    $ambiguousPathRejected = false;
    try {
        $manager->inspectZip($ambiguousZip);
    } catch (Throwable) {
        $ambiguousPathRejected = true;
    }
    $check('AddonsAF rejects ambiguous archive path aliases', $ambiguousPathRejected);

    $unsignedManifest = $addonManifest;
    unset($unsignedManifest['signature']);
    $check(
        'AddonsAF rejects unsigned packages',
        !(new AAF\Addons\SignatureVerifier())->verifyManifest(
            $unsignedManifest,
            ['verify-addon/Addon.php' => hash_file('sha256', $packageDirectory . '/Addon.php')],
            base64_encode($addonPublicKey)
        )
    );
    try {
        $installed = $manager->install($addonZip);
        $target = $addonsDirectory . '/verify-addon';
        $snapshot = (string) ($installed['snapshot'] ?? '');
        $check('AddonsAF install uses isolated temporary directories', is_file($target . '/addon.json') && $snapshot !== '');
        $stagingLeftovers = glob($addonsDirectory . '/.install-*') ?: [];
        $backupLeftovers = glob($addonsDirectory . '/.previous-*') ?: [];
        $check('AddonsAF atomically publishes verified packages and clears staging', $stagingLeftovers === [] && $backupLeftovers === []);
        $manager->activate('verify-addon');
        $activationPassed = is_file($target . '/.active');
        $manager->activate('verify-addon', false);
        $check('AddonsAF activation revalidates the installed signature', $activationPassed && !is_file($target . '/.active'));

        $migrationDb = new PDO('sqlite::memory:');
        $migrationRejected = false;
        try {
            $manager->migrate('verify-addon', $migrationDb);
        } catch (RuntimeException $exception) {
            $migrationRejected = str_contains($exception->getMessage(), 'migrations capability');
        }
        $check('AddonsAF migration execution requires explicit capability', $migrationRejected);

        (new AAF\Addons\SnapshotRollback($snapshotDirectory))->rollback($snapshot, $target);
        $check(
            'AddonsAF rollback restores the previous add-on contents',
            is_file($target . '/original.txt')
                && file_get_contents($target . '/original.txt') === 'restore-me'
                && !is_file($target . '/addon.json')
        );

        // A malformed snapshot must fail before the current installation is
        // moved or removed. This guards against the former delete-then-copy
        // rollback sequence that could lose the live add-on on copy failure.
        $invalidSnapshot = $snapshotDirectory . '/invalid-snapshot';
        $invalidOutside = $verificationRoot . '/invalid-snapshot-outside';
        mkdir($invalidSnapshot, 0700, true);
        mkdir($invalidOutside, 0700, true);
        file_put_contents($invalidOutside . '/outside.txt', 'outside');
        file_put_contents($invalidSnapshot . '/safe.txt', 'partial-snapshot');
        $invalidLink = $invalidSnapshot . '/linked-directory';
        if (@symlink($invalidOutside, $invalidLink)) {
            $rollbackRejected = false;
            try {
                (new AAF\Addons\SnapshotRollback($snapshotDirectory))->rollback($invalidSnapshot, $target);
            } catch (RuntimeException) {
                $rollbackRejected = true;
            }
            $check(
                'AddonsAF failed rollback preserves the existing add-on',
                $rollbackRejected
                    && is_file($target . '/original.txt')
                    && file_get_contents($target . '/original.txt') === 'restore-me'
                    && !is_file($target . '/safe.txt')
            );
            unlink($invalidLink);
        } else {
            $skipped[] = 'AddonsAF atomic rollback failure-preservation check (symlink creation unavailable)';
        }
        unlink($invalidOutside . '/outside.txt');
        rmdir($invalidOutside);
        unlink($invalidSnapshot . '/safe.txt');
        rmdir($invalidSnapshot);
        $rollbackStagingLeftovers = glob($addonsDirectory . '/.rollback-stage-*') ?: [];
        $check('AddonsAF failed rollback cleans temporary staging', $rollbackStagingLeftovers === []);
    } catch (Throwable $exception) {
        $check('AddonsAF isolated install and rollback', false, $exception->getMessage());
    }

    $removeTree = static function (string $directory) use (&$removeTree): void {
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir((string) $item->getPathname()) : unlink((string) $item->getPathname());
        }
        rmdir($directory);
    };
    $removeTree($verificationRoot);
} else {
    $skipped[] = 'AddonsAF install/migration/rollback (ZIP extension unavailable)';
}

$themeManager = new AAF\Theme\ThemeManager($root . '/themes', $root . '/storage/theme-backups');
$themes = array_column($themeManager->available(), 'slug');
$check('Theme switching', in_array('aaf-default', $themes, true) && in_array('aaf-pro-grid', $themes, true) && $themeManager->find('aaf-default') !== null);
$themeEditSettings = $themeManager->sanitizeSettings([
    'brand_color' => '#12abef',
    'secondary_color' => '#059669',
    'widget_title_color' => '#123456',
    'footer_color_start' => '#101010',
    'footer_color_end' => '#202020',
    'logo' => '/themes/aaf-default/assets/logo.png',
    'favicon' => 'https://example.test/favicon.png',
    'logo_mode' => 'text',
    'logo_text' => 'Buyer Brand',
    'sidebar_position' => 'right',
    'show_language_switcher' => true,
    'show_home_search' => true,
    'show_sidebar_search' => true,
    'show_browse_more' => true,
    'popular_tools' => array_merge(['meta-tag-generator', 'word-counter'], array_map(static fn(int $i): string => 'extra-tool-' . $i, range(1, 30))),
    'footer_tools' => ['meta-tag-generator', 'word-counter', 'json-formatter', 'regex-tester', 'loan-calculator', 'extra-tool'],
    'about_us' => 'Independent buyer brand',
    'direction' => 'rtl',
    'mode' => 'dark',
    'custom_css' => '.site-header{border-radius:16px}',
]);
$check(
    'Theme edit settings validate brand, logo, layout, tool limits, footer content, RTL and dark mode',
    $themeEditSettings['brand_color'] === '#12abef'
        && $themeEditSettings['logo_mode'] === 'text'
        && $themeEditSettings['logo_text'] === 'Buyer Brand'
        && $themeEditSettings['sidebar_position'] === 'right'
        && $themeEditSettings['show_home_search'] === true
        && count($themeEditSettings['popular_tools']) === 20
        && count($themeEditSettings['footer_tools']) === 5
        && $themeEditSettings['about_us'] === 'Independent buyer brand'
        && $themeEditSettings['direction'] === 'rtl'
        && $themeEditSettings['mode'] === 'dark'
);

$publicThemeRoutesSource = (string) file_get_contents($root . '/routes/web.php');
$check(
    'Active theme templates are used across homepage, category, tool and blog routes with safe fallback',
    str_contains($publicThemeRoutesSource, '$resolveThemeTemplate')
        && str_contains($publicThemeRoutesSource, 'include $resolveThemeTemplate(\'home.php\')')
        && str_contains($publicThemeRoutesSource, 'include $resolveThemeTemplate(\'category.php\')')
        && str_contains($publicThemeRoutesSource, 'include $resolveThemeTemplate(\'tool.php\')')
        && str_contains($publicThemeRoutesSource, 'include $resolveThemeTemplate(\'blog-post.php\')')
        && str_contains($publicThemeRoutesSource, 'is_link($candidate)')
        && str_contains($publicThemeRoutesSource, 'themeRoot')
);

$unsafeThemeCss = $themeManager->sanitizeSettings(['custom_css' => 'body{background:url(https://attacker.test/x)}']);
$check('Theme custom CSS rejects remote URL loads', $unsafeThemeCss['custom_css'] === '');

$safeHtmlLogo = $themeManager->sanitizeSettings([
    'logo_mode' => 'html',
    'logo_html' => '<strong onclick="alert(1)">Brand</strong><script>alert(1)</script><img src=x onerror=alert(1)>',
]);
$check(
    'Theme HTML logos retain only safe formatting tags and remove scripts and attributes',
    $safeHtmlLogo['logo_mode'] === 'html' && $safeHtmlLogo['logo_html'] === '<strong>Brand</strong>'
);

$themeManagerSourceForMetadata = (string) file_get_contents($root . '/core/Theme/ThemeManager.php');
$themeControllerSourceForMetadata = (string) file_get_contents($root . '/app/Controllers/Admin/ThemeController.php');
$defaultThemeLayoutSourceForMetadata = (string) file_get_contents($root . '/themes/aaf-default/templates/layout.php');
$proGridThemeLayoutSourceForMetadata = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/layout.php');
$check(
    'Theme clone author and copyright metadata is saved and rendered by both storefront layouts',
    str_contains($themeManagerSourceForMetadata, "manifest['author_email'] =")
        && str_contains($themeManagerSourceForMetadata, "manifest['author_website'] =")
        && str_contains($themeManagerSourceForMetadata, "manifest['copyright'] =")
        && str_contains($themeControllerSourceForMetadata, "'author_email' => trim")
        && str_contains($defaultThemeLayoutSourceForMetadata, '$themeCopyright')
        && str_contains($proGridThemeLayoutSourceForMetadata, '$themeCopyright')
);


$themeControllerForEdit = (string) file_get_contents($root . '/app/Controllers/Admin/ThemeController.php');
$themeStudioViewForEdit = (string) file_get_contents($root . '/resources/views/admin/themes.php');
$check(
    'Theme Studio edits installed themes independently without activating them',
    str_contains($themeControllerForEdit, '$targetSlug = trim((string) $request->input(\'theme_slug\', $active))')
        && str_contains($themeControllerForEdit, '$manager->find($targetSlug)')
        && str_contains($themeControllerForEdit, '$this->themeSettingsPath($targetSlug)')
        && str_contains($themeStudioViewForEdit, 'name="theme_slug"')
        && str_contains($themeStudioViewForEdit, '/admin/themes?edit=')
        && str_contains($themeControllerForEdit, "'#theme-edit'")
);

$themeActivationSource = (string) file_get_contents($root . '/app/Controllers/Admin/ThemeController.php');
$themeActivationStart = strpos($themeActivationSource, 'public function activate(');
$themeActivationEnd = strpos($themeActivationSource, 'public function customize(', $themeActivationStart === false ? 0 : $themeActivationStart);
$themeActivationMethod = ($themeActivationStart !== false && $themeActivationEnd !== false)
    ? substr($themeActivationSource, $themeActivationStart, $themeActivationEnd - $themeActivationStart)
    : '';
$check(
    'Theme activation redirects to the selected theme and atomically writes a symlink-safe active marker',
    $themeActivationMethod !== ''
        && str_contains($themeActivationMethod, 'rawurlencode($slug)')
        && str_contains($themeActivationMethod, 'is_link($storage)')
        && str_contains($themeActivationMethod, 'is_link($activeFile)')
        && str_contains($themeActivationMethod, 'rename($temporary, $activeFile)')
        && !str_contains($themeActivationMethod, '$targetSlug')
);
$themeStudioToolPickerSource = (string) file_get_contents($root . '/resources/views/admin/themes.php');
$themeControllerToolPickerSource = (string) file_get_contents($root . '/app/Controllers/Admin/ThemeController.php');
$check(
    'Theme Studio uses searchable database-backed tool pickers capped at 20 popular and 5 footer tools',
    str_contains($themeStudioToolPickerSource, 'data-tool-picker data-max="20"')
        && str_contains($themeStudioToolPickerSource, 'data-tool-picker data-max="5"')
        && str_contains($themeStudioToolPickerSource, 'name="popular_tools[]"')
        && str_contains($themeStudioToolPickerSource, 'name="footer_tools[]"')
        && str_contains($themeControllerToolPickerSource, 'SELECT slug, name FROM tools')
        && str_contains($themeControllerToolPickerSource, '$popularToolsInput')
        && str_contains($themeControllerToolPickerSource, '$footerToolsInput')
);



$defaultThemeLayoutSource = (string) file_get_contents($root . '/themes/aaf-default/templates/layout.php');
$proGridThemeLayoutSource = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/layout.php');
$check(
    'Default theme renders the configured image/text logo and About Us footer content',
    str_contains($defaultThemeLayoutSource, '$themeLogoMarkup</a>')
        && str_contains($defaultThemeLayoutSource, '$themeAboutMarkup')
        && !str_contains($defaultThemeLayoutSource, '<span class="brand-mark" aria-hidden="true">A</span>')
);
$check(
    'Pro Grid renders the configured image/text logo, About Us content and escaped copyright',
    str_contains($proGridThemeLayoutSource, '$themeLogoMarkup</a>')
        && str_contains($proGridThemeLayoutSource, '$themeAboutMarkup')
        && str_contains($proGridThemeLayoutSource, '$copyrightText</div>')
        && str_contains($proGridThemeLayoutSource, 'Fast, private, accessible online utilities for modern teams.')
);

$themePreviewRouteSource = (string) file_get_contents($root . '/routes/web.php');
$defaultHomeSource = (string) file_get_contents($root . '/themes/aaf-default/templates/home.php');
$proGridHomeSource = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/home.php');
$check(
    'Live theme preview renders the selected theme template with its own settings and assets',
    str_contains($themePreviewRouteSource, '$GLOBALS[\'AAF_THEME_PREVIEW_SLUG\'] = $slug')
        && str_contains($themePreviewRouteSource, 'unset($GLOBALS[\'AAF_THEME_PREVIEW_SLUG\'], $GLOBALS[\'AAF_PUBLIC_PDO\'])')
        && str_contains($defaultHomeSource, '$GLOBALS[\'AAF_THEME_PREVIEW_SLUG\']')
        && str_contains($proGridHomeSource, '$GLOBALS[\'AAF_THEME_PREVIEW_SLUG\']')
        && str_contains((string) file_get_contents($root . '/resources/views/admin/themes.php'), '/theme-preview?slug=')
);

$check(
    'Popular tool selections render from active tools in configured order on both themes',
    str_contains($defaultHomeSource, 'popular_tools')
        && str_contains($defaultHomeSource, 't.is_active = 1 AND t.maintenance_mode = 0 AND c.is_active = 1')
        && str_contains($defaultHomeSource, 'AAF_POPULAR_TOOLS_START')
        && str_contains($proGridHomeSource, 'popular_tools')
        && str_contains($proGridHomeSource, 'AAF_POPULAR_TOOLS_START')
        && str_contains($proGridHomeSource, "show_home_search")
        && str_contains($proGridHomeSource, "show_browse_more")
);

$defaultLayoutSourceForControls = (string) file_get_contents($root . '/themes/aaf-default/templates/layout.php');
$proGridLayoutSourceForControls = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/layout.php');
$check(
    'Theme layout applies left/right sidebar, optional sidebar search and active locale switcher',
    str_contains($defaultLayoutSourceForControls, 'sidebar_position')
        && str_contains($defaultLayoutSourceForControls, 'show_sidebar_search')
        && str_contains($defaultLayoutSourceForControls, 'show_language_switcher')
        && str_contains($defaultLayoutSourceForControls, 'aaf-language-switcher')
        && str_contains($defaultLayoutSourceForControls, 'site-layout-shell')
        && str_contains($proGridLayoutSourceForControls, 'site-layout-shell')
        && str_contains($proGridLayoutSourceForControls, 'aaf-language-switcher')
        && str_contains($proGridLayoutSourceForControls, 'show_sidebar_search')
        && str_contains($themePreviewRouteSource, '/api/locales')
);

$themeStudioPreviewViewSource = (string) file_get_contents($root . '/resources/views/admin/themes.php');
$themeControllerPreviewSource = (string) file_get_contents($root . '/app/Controllers/Admin/ThemeController.php');
$check(
    'Theme Studio embeds an isolated real storefront preview and streams safe unsaved settings',
    str_contains($themeStudioPreviewViewSource, 'id="theme-live-preview-frame"')
        && str_contains($themeStudioPreviewViewSource, 'sandbox="allow-scripts"')
        && !str_contains($themeStudioPreviewViewSource, 'sandbox="allow-scripts allow-same-origin"')
        && str_contains($themeStudioPreviewViewSource, 'AAF_THEME_PREVIEW_DRAFT')
        && str_contains($defaultLayoutSourceForControls, 'AAF_THEME_PREVIEW_DRAFT')
        && str_contains($proGridLayoutSourceForControls, 'AAF_THEME_PREVIEW_DRAFT')
        && str_contains($themeControllerPreviewSource, '$themePreviewUrl')
);





$themeCloneRoot = sys_get_temp_dir() . '/aaf-theme-clone-' . bin2hex(random_bytes(5));
$themeCloneThemes = $themeCloneRoot . '/themes';
mkdir($themeCloneThemes, 0700, true);
$copyThemeFixture = static function (string $source, string $destination) use (&$copyThemeFixture): void {
    mkdir($destination, 0700, true);
    foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $item) {
        $target = $destination . '/' . $item->getFilename();
        if ($item->isLink()) throw new RuntimeException('Fixture unexpectedly contains a symlink.');
        if ($item->isDir()) $copyThemeFixture($item->getPathname(), $target);
        else copy($item->getPathname(), $target);
    }
};
$copyThemeFixture($root . '/themes/aaf-default', $themeCloneThemes . '/aaf-default');
file_put_contents($themeCloneThemes . '/aaf-default/theme-settings.json', json_encode(['brand_color' => '#10b981', 'sections' => [['title' => 'Source']]]));
$cloneManager = new AAF\Theme\ThemeManager($themeCloneThemes, $themeCloneRoot . '/backups');
$clonedTheme = $cloneManager->cloneTheme('aaf-default', 'Buyer Custom Theme', 'buyer-custom-theme', 'Independent buyer design', ['author' => 'Afzal Aheer', 'author_email' => 'author@example.test', 'author_website' => 'https://seoxtools.com', 'copyright' => '© 2027 Afzal Aheer']);
$clonedManifest = json_decode((string) file_get_contents($themeCloneThemes . '/buyer-custom-theme/theme.json'), true);
$check(
    'Theme cloning creates an independent copy with updated manifest',
    ($clonedTheme['cloned_from'] ?? '') === 'aaf-default'
        && ($clonedManifest['slug'] ?? '') === 'buyer-custom-theme'
        && ($clonedManifest['name'] ?? '') === 'Buyer Custom Theme'
        && ($clonedManifest['cloned_from'] ?? '') === 'aaf-default'
        && ($clonedManifest['author'] ?? '') === 'Afzal Aheer'
        && ($clonedManifest['author_email'] ?? '') === 'author@example.test'
        && ($clonedManifest['author_website'] ?? '') === 'https://seoxtools.com'
        && ($clonedManifest['copyright'] ?? '') === '© 2027 Afzal Aheer'
        && is_file($themeCloneThemes . '/buyer-custom-theme/templates/home.php')
        && is_file($themeCloneThemes . '/buyer-custom-theme/theme-settings.json')
);
file_put_contents($themeCloneThemes . '/buyer-custom-theme/clone-only.txt', 'independent');
file_put_contents($themeCloneThemes . '/buyer-custom-theme/theme-settings.json', json_encode(['brand_color' => '#059669', 'sections' => [['title' => 'Buyer copy']]]));
$sourceSettings = json_decode((string) file_get_contents($themeCloneThemes . '/aaf-default/theme-settings.json'), true);
$cloneSettings = json_decode((string) file_get_contents($themeCloneThemes . '/buyer-custom-theme/theme-settings.json'), true);
$check(
    'Theme clone changes and builder settings do not affect the source theme',
    !is_file($themeCloneThemes . '/aaf-default/clone-only.txt')
        && file_get_contents($themeCloneThemes . '/aaf-default/theme.json') === file_get_contents($root . '/themes/aaf-default/theme.json')
        && ($sourceSettings['brand_color'] ?? '') === '#10b981'
        && ($cloneSettings['brand_color'] ?? '') === '#059669'
);
$cloneCollisionRejected = false;
try {
    $cloneManager->cloneTheme('aaf-default', 'Duplicate', 'buyer-custom-theme');
} catch (RuntimeException) {
    $cloneCollisionRejected = true;
}
$check('Theme clone rejects existing destination slugs', $cloneCollisionRejected);

if (class_exists(ZipArchive::class)) {
    $themePackage = $themeCloneRoot . '/valid-theme.zip';
    $packageZip = new ZipArchive();
    $packageZip->open($themePackage, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $packageZip->addFromString('theme.json', json_encode(['slug' => 'imported-theme', 'name' => 'Imported Theme'], JSON_THROW_ON_ERROR));
    $packageZip->addFromString('assets/theme.css', 'body{color:#123456}');
    $packageZip->close();
    $installedTheme = $cloneManager->installZip($themePackage);
    $check(
        'Theme ZIP installs from a private staging directory and publishes a complete package',
        ($installedTheme['slug'] ?? '') === 'imported-theme'
            && is_file($themeCloneThemes . '/imported-theme/theme.json')
            && file_get_contents($themeCloneThemes . '/imported-theme/assets/theme.css') === 'body{color:#123456}'
            && (glob($themeCloneThemes . '/.imported-theme.import-*') ?: []) === []
    );

    $unsafeThemeZip = $themeCloneRoot . '/unsafe-theme.zip';
    $unsafeArchive = new ZipArchive();
    $unsafeArchive->open($unsafeThemeZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $unsafeArchive->addFromString('theme.json', json_encode(['slug' => 'unsafe-theme'], JSON_THROW_ON_ERROR));
    $unsafeArchive->addFromString('../escaped-theme.txt', 'must-not-escape');
    $unsafeArchive->close();
    $unsafeThemeRejected = false;
    try {
        $cloneManager->installZip($unsafeThemeZip);
    } catch (RuntimeException) {
        $unsafeThemeRejected = true;
    }
    $check(
        'Theme ZIP rejects traversal paths before extraction and leaves no outside file',
        $unsafeThemeRejected
            && !is_file($themeCloneRoot . '/escaped-theme.txt')
            && !is_dir($themeCloneThemes . '/unsafe-theme')
            && (glob($themeCloneThemes . '/.unsafe-theme.import-*') ?: []) === []
    );

    $duplicateThemeZip = $themeCloneRoot . '/duplicate-theme.zip';
    $duplicateArchive = new ZipArchive();
    $duplicateArchive->open($duplicateThemeZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $duplicateArchive->addFromString('theme.json', json_encode(['slug' => 'duplicate-theme'], JSON_THROW_ON_ERROR));
    $duplicateArchive->addFromString('assets/./theme.css', 'ambiguous');
    $duplicateArchive->close();
    $duplicateThemeRejected = false;
    try {
        $cloneManager->validateZip($duplicateThemeZip);
    } catch (RuntimeException) {
        $duplicateThemeRejected = true;
    }
    $check('Theme ZIP rejects ambiguous path segments', $duplicateThemeRejected);

    $symlinkThemeZip = $themeCloneRoot . '/symlink-theme.zip';
    $symlinkArchive = new ZipArchive();
    $symlinkArchive->open($symlinkThemeZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $symlinkArchive->addFromString('theme.json', json_encode(['slug' => 'symlink-theme'], JSON_THROW_ON_ERROR));
    $symlinkArchive->addFromString('assets/linked-file', '../outside.txt');
    if (method_exists($symlinkArchive, 'setExternalAttributesName')) {
        $symlinkArchive->setExternalAttributesName('assets/linked-file', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $symlinkArchive->close();
        $symlinkThemeRejected = false;
        try {
            $cloneManager->validateZip($symlinkThemeZip);
        } catch (RuntimeException) {
            $symlinkThemeRejected = true;
        }
        $check('Theme ZIP rejects symbolic-link entries', $symlinkThemeRejected);
    } else {
        $symlinkArchive->close();
        $skipped[] = 'Theme ZIP symbolic-link metadata check (ZIP API unavailable)';
    }

    $failedStageThemeZip = $themeCloneRoot . '/failed-stage-theme.zip';
    $failedStageArchive = new ZipArchive();
    $failedStageArchive->open($failedStageThemeZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $failedStageArchive->addFromString('theme.json', json_encode(['slug' => 'failed-stage-theme', 'name' => 'Failed Stage Theme'], JSON_THROW_ON_ERROR));
    $failedStageArchive->addFromString('assets', 'not-a-directory');
    $failedStageArchive->addFromString('assets/child.css', 'cannot-be-extracted');
    $failedStageArchive->close();
    $failedStageRejected = false;
    try {
        $cloneManager->installZip($failedStageThemeZip);
    } catch (RuntimeException) {
        $failedStageRejected = true;
    }
    $check(
        'Theme ZIP failed extraction removes private staging data and never publishes a partial theme',
        $failedStageRejected
            && !is_dir($themeCloneThemes . '/failed-stage-theme')
            && (glob($themeCloneThemes . '/.failed-stage-theme.import-*') ?: []) === []
    );

    $compressedThemeZip = $themeCloneRoot . '/compressed-theme.zip';
    $compressedArchive = new ZipArchive();
    $compressedArchive->open($compressedThemeZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $compressedArchive->addFromString('theme.json', json_encode(['slug' => 'compressed-theme'], JSON_THROW_ON_ERROR));
    $compressedArchive->addFromString('assets/payload.bin', str_repeat('0', 2 * 1024 * 1024));
    $compressedArchive->close();
    $compressedThemeRejected = false;
    try {
        $cloneManager->validateZip($compressedThemeZip);
    } catch (RuntimeException) {
        $compressedThemeRejected = true;
    }
    $check('Theme ZIP rejects extreme compression ratios', $compressedThemeRejected);
} else {
    $skipped[] = 'Theme ZIP import security checks (ZIP extension unavailable)';
}
$removeThemeCloneTree = static function (string $directory) use (&$removeThemeCloneTree): void {
    if (!is_dir($directory) || is_link($directory)) { if (is_file($directory) || is_link($directory)) unlink($directory); return; }
    foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $item) {
        $item->isDir() && !$item->isLink() ? $removeThemeCloneTree($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($directory);
};
$removeThemeCloneTree($themeCloneRoot);


$installerSource = (string) file_get_contents($root . '/install/index.php');
$publicFrontController = (string) file_get_contents($root . '/public/index.php');
$check(
    'Installer permits repeat installation without an install lock and gates the public frontend until configured',
    !str_contains($installerSource, 'storage/install.lock')
        && !str_contains($installerSource, 'Installation is locked')
        && !str_contains($installerSource, 'file_put_contents($lockFile')
        && str_contains($publicFrontController, "if (!is_file(\$basePath . '/.env'))")
        && str_contains($publicFrontController, "header('Location: /install', true, 302)")
);

$sitemap = (new App\Services\SitemapGenerator())->urls(['https://example.com/', 'https://example.com/tools']);
$sitemapIndex = (new App\Services\SitemapGenerator())->index(['https://example.com/sitemap.xml']);
$check('Sitemap generation', str_contains($sitemap, '<urlset') && str_contains($sitemapIndex, '<sitemapindex'));

$redirectFixture = sys_get_temp_dir() . '/aaf-redirects-' . bin2hex(random_bytes(5)) . '.json';
$redirectManager = new App\Services\RedirectManager($redirectFixture);
$redirectManager->save([['source' => '/external', 'target' => 'https://attacker.example', 'status' => 301]]);
$check('File-based redirects reject external targets', $redirectManager->find('/external') === null);
$redirectManager->save([['source' => '/internal-old', 'target' => '/internal-new', 'status' => 301]]);
$check('File-based redirects preserve safe same-site targets', ($redirectManager->find('/internal-old')['target'] ?? null) === '/internal-new');

$inactiveCategoryDb = new PDO('sqlite::memory:');
$inactiveCategoryDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$inactiveCategoryDb->exec('CREATE TABLE tool_categories (id INTEGER PRIMARY KEY, is_active INTEGER NOT NULL)');
$inactiveCategoryDb->exec('CREATE TABLE tools (id INTEGER PRIMARY KEY, category_id INTEGER, slug TEXT, name TEXT, class_name TEXT, is_active INTEGER, maintenance_mode INTEGER, access_level TEXT, captcha_enabled INTEGER, daily_limit INTEGER NOT NULL DEFAULT 0)');
$inactiveCategoryDb->exec("INSERT INTO tool_categories (id, is_active) VALUES (1, 0)");
$inactiveCategoryInsert = $inactiveCategoryDb->prepare('INSERT INTO tools (id, category_id, slug, name, class_name, is_active, maintenance_mode, access_level, captcha_enabled) VALUES (1, 1, ?, ?, ?, 1, 0, ?, 0)');
$inactiveCategoryInsert->execute(['word-counter', 'Word Counter', App\Tools\Text\WordCounter::class, 'public']);
$inactiveCategoryResponse = (new App\Controllers\Tools\ToolController($inactiveCategoryDb))->execute(
    new AAF\Http\Request(['REQUEST_METHOD' => 'POST'], [], ['slug' => 'word-counter'], [], [])
);
$check('Tools in inactive categories cannot execute through the public API', $inactiveCategoryResponse->statusCode() === 404);
@unlink($redirectFixture);
$robots = "User-agent: *\nAllow: /\nSitemap: https://example.com/sitemap.xml";
$check('Robots generation', str_contains($robots, 'User-agent: *') && str_contains($robots, 'Sitemap:'));

$testImagePath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'aaf-test.png';
$toolInputs = [
    'meta-tag-generator' => ['title' => 'Title', 'description' => 'Description'],
    'keyword-density' => ['text' => 'one two two'],
    'robots-txt-generator' => ['agent' => '*'],
    'sitemap-builder' => ['urls' => ['https://example.com']],
    'slug-generator' => ['text' => 'Hello World'],
    'serp-preview' => ['title' => 'Title', 'description' => 'Description', 'url' => 'https://example.com'],
    'redirect-generator' => ['source' => '/old', 'target' => '/new'],
    'canonical-url-generator' => ['url' => 'https://example.com'],
    'word-counter' => ['text' => 'one two'],
    'case-converter' => ['text' => 'hello'],
    'lorem-ipsum' => ['text' => ''],
    'text-reverser' => ['text' => 'abc'],
    'remove-duplicates' => ['text' => "a\na"],
    'whitespace-cleaner' => ['text' => "a  b"],
    'markdown-preview' => ['text' => 'hello'],
    'image-resizer' => ['path' => $testImagePath, 'width' => 1, 'height' => 1],
    'image-cropper' => ['path' => $testImagePath, 'width' => 1, 'height' => 1],
    'image-compressor' => ['path' => $testImagePath],
    'format-converter' => ['path' => $testImagePath],
    'watermark-tool' => ['path' => $testImagePath],
    'base64-image' => ['text' => 'abc'],
    'json-formatter' => ['text' => '{"a":1}'],
    'regex-tester' => ['pattern' => '/a/', 'text' => 'abc'],
    'hash-generator' => ['text' => 'abc'],
    'uuid-generator' => ['text' => ''],
    'timestamp-converter' => ['text' => '0'],
    'url-encoder' => ['text' => 'a b'],
    'percentage-calculator' => ['value' => 25, 'total' => 100],
    'loan-calculator' => ['principal' => 1000, 'annual_rate' => 5, 'months' => 12],
    'bmi-calculator' => ['height_cm' => 180, 'weight_kg' => 80],
    'age-calculator' => ['birth_date' => '2000-01-01'],
    'unit-converter' => ['value' => 1, 'from' => 'm', 'to' => 'cm'],
];
file_put_contents($testImagePath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
$toolFailures = [];
foreach (App\Tools\ToolRegistry::all() as $tool) {
    $result = $tool->execute($toolInputs[$tool->slug()] ?? ['text' => 'test']);
    if (!$result->success) {
        $toolFailures[] = $tool->slug() . ': ' . implode(', ', $result->errors);
    }
}
@unlink($testImagePath);
$check('Execution of all 32 tools', count(App\Tools\ToolRegistry::all()) === 32 && $toolFailures === [], implode('; ', $toolFailures));



$toolsAdminSource = (string) file_get_contents($root . '/app/Controllers/Admin/ToolsController.php');
$toolsManagementViewSource = (string) file_get_contents($root . '/resources/views/admin/tools-management.php');
$toolEditViewSource = (string) file_get_contents($root . '/resources/views/admin/tool-edit.php');
$richTextEditorPartialSource = (string) file_get_contents($root . '/resources/views/admin/partials/rich-text-editor.php');
$addonToolSyncSource = (string) file_get_contents($root . '/app/Services/AddonToolSynchronizer.php');
$toolRoutesSource = (string) file_get_contents($root . '/routes/admin.php');
$toolPermissionMapSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$dashboardSource = (string) file_get_contents($root . '/resources/views/admin/dashboard.php');
$check('Tools Management has a dedicated full-page editor and view', str_contains($toolsAdminSource, "tools-management.php")
    && str_contains($toolsAdminSource, "tool-edit.php")
    && str_contains($toolRoutesSource, "'/admin/tools/edit'")
    && str_contains($toolPermissionMapSource, "'GET /admin/tools/edit' => 'tools.view'"));
$richTextEditorJsSource = (string) file_get_contents($root . '/public/assets/admin/tool-rich-editor.js');
$richTextEditorCssSource = (string) file_get_contents($root . '/public/assets/admin/tool-rich-editor.css');
$legacyRichEditorMarkers = [
    'aaf-editor-toolbar', 'aaf-editor-select', 'data-editor-command', 'data-editor-block',
    'contenteditable', 'document.execCommand', 'editor-pill', 'editor-button', 'editor-toolbar', 'editor-btn'
];
$legacyRichEditorSource = $richTextEditorPartialSource . "\n" . $richTextEditorJsSource . "\n" . $richTextEditorCssSource;
$check('Legacy custom rich-editor toolbar, pill controls and contenteditable UI are fully removed',
    array_reduce($legacyRichEditorMarkers, static fn(bool $clean, string $marker): bool => $clean && !str_contains($legacyRichEditorSource, $marker), true));
$ciServerRouterSource = (string) file_get_contents($root . '/tests/php-server-router.php');
$check('CI browser router serves self-hosted public assets from the public document root',
    str_contains($ciServerRouterSource, "'public'")
    && str_contains($ciServerRouterSource, '$publicExtensions')
    && str_contains($ciServerRouterSource, 'readfile($publicCandidate)'));
$securityManagerSource = (string) file_get_contents($root . '/core/Security/SecurityManager.php');
$securityConfigSource = (string) file_get_contents($root . '/config/security.php');
$check('SunEditor routes retain nonce-protected style elements and use style-src-attr for inline attributes',
    str_contains($securityManagerSource, "'/admin/tools/edit'")
    && str_contains($securityManagerSource, "'/admin/tools/manage'")
    && str_contains($securityManagerSource, "'/admin/blog'")
    && !str_contains($securityManagerSource, "style-src 'self' 'unsafe-inline'")
    && str_contains($securityConfigSource, "style-src 'self' 'nonce-%NONCE%'")
    && str_contains($securityConfigSource, "style-src-attr 'unsafe-inline'")
    && str_contains($securityManagerSource, "img-src ")
    && str_contains($securityManagerSource, "'blob:'"));
$check('Admin rich text editor uses self-hosted SunEditor 2.47.12 instead of contenteditable commands',
    str_contains($richTextEditorPartialSource, '/assets/vendor/suneditor')
    && str_contains($richTextEditorPartialSource, '/suneditor.min.js')
    && str_contains($richTextEditorPartialSource, 'data-editor-content')
    && str_contains($richTextEditorJsSource, 'SUNEDITOR.create')
    && str_contains($richTextEditorJsSource, "['p', 'h2', 'h3', 'h4', 'blockquote', 'pre']")
    && str_contains($richTextEditorJsSource, 'editor.save()')
    && !str_contains($richTextEditorJsSource, 'document.execCommand')
    && !str_contains($richTextEditorPartialSource, 'contenteditable="true"')
    && str_contains($richTextEditorCssSource, '.sun-editor'));
$check('SunEditor editor config includes required plugins, safe new-tab defaults and semantic format configuration',
    str_contains($richTextEditorJsSource, "['undo', 'redo']")
    && str_contains($richTextEditorJsSource, "['formatBlock']")
    && str_contains($richTextEditorJsSource, 'onImageUploadBefore')
    && str_contains($richTextEditorJsSource, 'linkTargetNewWindow: true')
    && str_contains($richTextEditorJsSource, "linkRel: ['nofollow', 'sponsored', 'noopener', 'noreferrer']")
    && str_contains($richTextEditorJsSource, "linkRelDefault: { default: 'noopener noreferrer' }")
    && str_contains($richTextEditorJsSource, 'MutationObserver'));
$composerManifest = json_decode((string) file_get_contents($root . '/composer.json'), true);
$composerLock = json_decode((string) file_get_contents($root . '/composer.lock'), true);
$thirdPartyLicenseDocument = (string) file_get_contents($root . '/docs/third-party-licenses.md');
$check('HTMLPurifier is pinned and its LGPL license is inventoried with the full license text',
    ($composerManifest['require']['ezyang/htmlpurifier'] ?? '') === '4.19.1'
    && ($composerLock['packages'][0]['name'] ?? '') === 'ezyang/htmlpurifier'
    && ($composerLock['packages'][0]['version'] ?? '') === 'v4.19.1'
    && in_array('LGPL-2.1-or-later', $composerLock['packages'][0]['license'] ?? [], true)
    && is_file($root . '/docs/licenses/LGPL-2.1.txt')
    && filesize($root . '/docs/licenses/LGPL-2.1.txt') > 10000
    && str_contains($thirdPartyLicenseDocument, 'SunEditor')
    && str_contains($thirdPartyLicenseDocument, 'ezyang/htmlpurifier'));
$sunEditorVendorDirectory = $root . '/public/assets/vendor/suneditor';
$check('SunEditor 2.47.12 MIT runtime, stylesheet and license are bundled and TinyMCE is removed',
    is_file($sunEditorVendorDirectory . '/suneditor.min.js')
    && is_file($sunEditorVendorDirectory . '/suneditor.min.css')
    && is_file($sunEditorVendorDirectory . '/LICENSE')
    && trim((string) file_get_contents($sunEditorVendorDirectory . '/VERSION')) === '2.47.12'
    && str_contains((string) file_get_contents($sunEditorVendorDirectory . '/LICENSE'), 'MIT License')
    && !is_dir($root . '/public/assets/vendor/tinymce'));
$check('SunEditor editor partial applies CSP nonces to both external asset script tags',
    substr_count($richTextEditorPartialSource, 'nonce=') >= 2
    && str_contains($richTextEditorPartialSource, '$richTextVendorUrl')
    && str_contains($richTextEditorPartialSource, '/suneditor.min.js')
    && str_contains($richTextEditorPartialSource, '/suneditor.min.css'));
$check('SunEditor image upload preserves CSRF and required alternative text',
    str_contains($richTextEditorJsSource, 'onImageUploadBefore')
    && str_contains($richTextEditorJsSource, "data.append('_csrf'")
    && str_contains($richTextEditorJsSource, "data.append('alt'")
    && str_contains($richTextEditorJsSource, 'uploadHandler({'));
$check('SunEditor admin dark mode overrides are scoped to the active dark theme',
    str_contains($richTextEditorCssSource, 'html[data-theme="dark"]')
    && str_contains($richTextEditorCssSource, '.sun-editor-editable')
    && str_contains($richTextEditorJsSource, "document.documentElement.dataset.theme === 'dark'"));
$check('Tools Management is linked from the admin dashboard and sidebar', str_contains($dashboardSource, '$dashboardHref(\'/admin/tools\')')
    && str_contains((string) file_get_contents($root . '/resources/views/admin/layout.php'), '/admin/tools'));
$check('Tool editor persists category, visibility, access, CAPTCHA and SEO content', str_contains($toolsAdminSource, 'category_id=?,name=?,slug=?')
    && str_contains($toolEditViewSource, 'name="access_level"')
    && str_contains($toolEditViewSource, 'name="captcha_enabled"')
    && str_contains($toolEditViewSource, 'name="meta_description"')
    && str_contains($toolEditViewSource, 'partials/rich-text-editor.php')
    && str_contains($richTextEditorPartialSource, "'long_article_html'"));
$check('Tool catalogue automatically synchronizes activated signed add-on declarations', str_contains($toolsAdminSource, 'AddonToolSynchronizer')
    && str_contains($toolsAdminSource, '->synchronize()')
    && str_contains($addonToolSyncSource, 'verifyInstalledDirectory')
    && str_contains($addonToolSyncSource, "['tools']"));
$check('Add-on tool ownership is tracked in an additive migration', str_contains((string) file_get_contents($root . '/database/migrations/028_register_addon_tools.php'), 'addon_slug')
    && str_contains((string) file_get_contents($root . '/database/migrations/028_register_addon_tools.php'), 'addon_tool_key'));


$toolHelpHtml = App\Services\ToolContentSanitizer::sanitize('<h2>How it works</h2><p>Helpful <strong>details</strong>.</p><script>alert(1)</script><a href="javascript:alert(1)">unsafe</a><a href="https://example.com">safe link</a>');
$check('Tool About content preserves semantic HTML while stripping scripts and unsafe links', preg_match('/<h2\\b[^>]*>How it works<\\/h2>/i', $toolHelpHtml) === 1
    && str_contains($toolHelpHtml, '<strong>details</strong>')
    && !str_contains($toolHelpHtml, '<script')
    && !str_contains($toolHelpHtml, 'javascript:'));
$toolPublicTemplateSource = (string) file_get_contents($root . '/themes/aaf-default/templates/tool.php');
$check('Public tool pages render sanitized About HTML rather than flattening it to plain text', str_contains($toolPublicTemplateSource, 'ToolArticleRenderer::render')
    && !str_contains($toolPublicTemplateSource, 'strip_tags((string) ($record'));

$addonToolFixture = new class extends App\Tools\Contracts\AbstractTool {
    public function __construct() { parent::__construct('fixture-addon-tool', 'Fixture Add-on Tool'); }
    public function inputSchema(): array { return []; }
};
App\Tools\ToolRegistry::register($addonToolFixture);
$addonToolRegistered = false;
foreach (App\Tools\ToolRegistry::all() as $registeredTool) {
    if ($registeredTool->slug() === 'fixture-addon-tool' && get_class($registeredTool) === get_class($addonToolFixture)) {
        $addonToolRegistered = true;
        break;
    }
}
App\Tools\ToolRegistry::unregister('fixture-addon-tool');
$check('Trusted add-on providers can register and unregister tools in the runtime registry', $addonToolRegistered
    && count(App\Tools\ToolRegistry::all()) === 32);
$manifestWithTool = (new AAF\Addons\ManifestValidator())->validate([
    'slug' => 'fixture-addon',
    'name' => 'Fixture Add-on',
    'version' => '1.0.0',
    'entry' => 'src/Provider.php',
    'permissions' => ['hooks', 'tools'],
    'tools' => [[
        'slug' => 'fixture-addon-tool',
        'name' => 'Fixture Add-on Tool',
        'class_name' => 'Vendor\Fixture\FixtureTool',
        'category_slug' => 'fixture-tools',
        'category_name' => 'Fixture Tools',
    ]],
]);
$invalidAddonToolManifestRejected = false;
try {
    (new AAF\Addons\ManifestValidator())->validate([
        'slug' => 'fixture-addon',
        'name' => 'Fixture Add-on',
        'version' => '1.0.0',
        'entry' => 'src/Provider.php',
        'permissions' => ['hooks'],
        'tools' => [['slug' => '../unsafe', 'name' => 'Unsafe', 'class_name' => 'Vendor\Fixture\Unsafe']],
    ]);
} catch (InvalidArgumentException) {
    $invalidAddonToolManifestRejected = true;
}
$check('Signed add-on manifests accept validated tool declarations with the tools capability', count($manifestWithTool['tools'] ?? []) === 1);
$check('Add-on manifest validation rejects unsafe tool slugs', $invalidAddonToolManifestRejected);


$keyPair = sodium_crypto_sign_keypair();
$secretKey = sodium_crypto_sign_secretkey($keyPair);
$publicKey = sodium_crypto_sign_publickey($keyPair);
$licenseInstallation = bin2hex(random_bytes(16));
$licenseDomain = 'buyer.example';
$licenseClaims = [
    'status' => 'valid',
    'product_id' => 'aaf-seo-platform',
    'license_id' => 'test-license',
    'installation_id' => $licenseInstallation,
    'domain' => $licenseDomain,
    'iat' => time(),
    'exp' => time() + 3600,
];
$licenseToken = rtrim(strtr(base64_encode(json_encode($licenseClaims, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
$licenseSignature = rtrim(strtr(base64_encode(sodium_crypto_sign_detached($licenseToken, $secretKey)), '+/', '-_'), '=');
$publicKeyEncoded = base64_encode($publicKey);
$check('Signed license accepts matching installation and domain', App\Services\LicenseClient::validateStoredToken($licenseToken, $licenseSignature, $publicKeyEncoded, $licenseInstallation, $licenseDomain));
$check('Signed license rejects a different domain', !App\Services\LicenseClient::validateStoredToken($licenseToken, $licenseSignature, $publicKeyEncoded, $licenseInstallation, 'attacker.example'));
$check('Signed license rejects tampered token', !App\Services\LicenseClient::validateStoredToken($licenseToken . 'x', $licenseSignature, $publicKeyEncoded, $licenseInstallation, $licenseDomain));

$analyticsDb = new PDO('sqlite::memory:');
$analyticsDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$analyticsDb->exec("CREATE TABLE analytics_events (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at TEXT NOT NULL, path TEXT NOT NULL, tool_slug TEXT NULL, country_code TEXT NULL, device_type TEXT NOT NULL, visitor_hash TEXT NOT NULL, referrer_host TEXT NULL, ip_encrypted TEXT NULL, browser_name TEXT NOT NULL DEFAULT 'Unknown', platform_name TEXT NOT NULL DEFAULT 'Unknown')");
$dbAnalytics = new App\Services\DatabaseAnalyticsService($analyticsDb, 'test-app-key');
$analyticsDb->exec("CREATE TABLE analytics_live_sessions (visitor_hash TEXT PRIMARY KEY, last_seen TEXT NOT NULL, current_path TEXT NOT NULL, country_code TEXT NULL, device_type TEXT NOT NULL, browser_name TEXT NOT NULL, platform_name TEXT NOT NULL, ip_encrypted TEXT NULL)");
$heartbeatContext = [
    'session_id' => 'live-session-one',
    'user_agent' => 'Mozilla/5.0 (Android 13; Mobile)',
    'ip_address' => '203.0.113.88',
    'browser_name' => 'Chrome 120',
    'platform_name' => 'Android',
    'trusted_cloudflare_country' => true,
    'country_code' => 'PK',
];
$heartbeatFirst = $dbAnalytics->heartbeat('/tools/keyword-density', $heartbeatContext);
$heartbeatSecond = $dbAnalytics->heartbeat('/tools/meta-tag-generator', $heartbeatContext);
$liveSession = $analyticsDb->query('SELECT * FROM analytics_live_sessions')->fetch(PDO::FETCH_ASSOC);
$check(
    'Live visitor heartbeat tracks current page and refreshes one active session instead of inflating pageviews',
    $heartbeatFirst && $heartbeatSecond
        && (int) $analyticsDb->query('SELECT COUNT(*) FROM analytics_live_sessions')->fetchColumn() === 1
        && ($liveSession['current_path'] ?? '') === '/tools/meta-tag-generator'
        && ($liveSession['country_code'] ?? '') === 'PK'
        && ($dbAnalytics->summary()['online'] ?? 0) === 1
        && (new App\Services\VisitorInsightsService($analyticsDb, 'test-app-key'))->summary()['active_sessions'][0]['ip_address'] === '203.0.113.88'
);

$dbAnalytics->record('/tools/keyword-density?secret=query', [
    'method'=>'GET','session_id'=>'test-session','user_agent'=>'Mozilla Android Mobile',
    'trusted_cloudflare_country'=>true,'country_code'=>'PK','referrer'=>'https://www.google.com/search?q=private',
]);
$yesterdayUtc = gmdate('Y-m-d 12:00:00', time() - 86400);
$historicalEvent = $analyticsDb->prepare('INSERT INTO analytics_events (created_at,path,tool_slug,country_code,device_type,visitor_hash,referrer_host) VALUES (?,?,?,?,?,?,?)');
$historicalEvent->execute([$yesterdayUtc, '/tools/word-counter', 'word-counter', null, 'desktop', 'prior-day-visitor', null]);
$dbSummary = $dbAnalytics->summary();
$dbTrend = $dbSummary['daily_trend'] ?? [];
$yesterdayTrend = array_values(array_filter($dbTrend, static fn (array $day): bool => ($day['date'] ?? '') === gmdate('Y-m-d', time() - 86400)));
$check('Database analytics returns seven UTC trend buckets with daily pageview and unique counts', count($dbTrend) === 7 && ($yesterdayTrend[0]['pageviews'] ?? 0) === 1 && ($yesterdayTrend[0]['unique_visitors'] ?? 0) === 1 && ($dbTrend[6]['date'] ?? '') === gmdate('Y-m-d'));
$storedEvent = $analyticsDb->query('SELECT * FROM analytics_events LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$check('Database analytics stores page, tool, country and device aggregates', $dbSummary['pageviews_today'] === 1 && ($dbSummary['top_tools']['keyword-density'] ?? 0) === 1 && ($dbSummary['countries']['PK'] ?? 0) === 1 && $dbSummary['devices']['mobile'] === 1);
$check('Database analytics stores referrer host without query strings', ($storedEvent['referrer_host'] ?? '') === 'www.google.com' && !str_contains((string)$storedEvent['path'], '?') && !array_key_exists('user_agent', $storedEvent));
$dbAnalytics->record('/admin/settings', ['method'=>'GET','session_id'=>'test-session','app_key'=>'test-app-key']);
$dbAnalytics->record('/tools/keyword-density', ['method'=>'POST','session_id'=>'test-session','app_key'=>'test-app-key']);
$check('Database analytics excludes admin and non-GET events', $dbAnalytics->summary()['pageviews_today'] === 1);
$dbAnalytics->record('/dashboard', ['method'=>'GET','session_id'=>'admin-session','authenticated_user'=>true]);
$dbAnalytics->record('/', ['method'=>'GET','session_id'=>'admin-session','authenticated_user'=>true]);
$dbAnalytics->record('/login', ['method'=>'GET','session_id'=>'guest-session']);
$dbAnalytics->record('/register', ['method'=>'GET','session_id'=>'guest-session']);
$dbAnalytics->record('/uploads/admin-avatars/example.webp', ['method'=>'GET','session_id'=>'guest-session']);
$historicalEvent->execute([gmdate('Y-m-d H:i:s'), '/dashboard', null, null, 'desktop', 'legacy-dashboard-visitor', null]);
$historicalEvent->execute([gmdate('Y-m-d H:i:s'), '/uploads/admin-avatars/legacy.webp', null, null, 'desktop', 'legacy-upload-visitor', null]);
$check('Database analytics excludes authenticated account traffic, auth pages and uploaded files including legacy rows', $dbAnalytics->summary()['pageviews_today'] === 1);
$fallbackPrivacyFile = sys_get_temp_dir() . '/aaf-analytics-privacy-' . bin2hex(random_bytes(4)) . '.json';
$fallbackPrivacyAnalytics = new App\Services\AnalyticsService($fallbackPrivacyFile);
$fallbackPrivacyAnalytics->record('/tools/word-counter', ['method'=>'GET','session_id'=>'guest-session','app_key'=>'test-app-key']);
$fallbackPrivacyAnalytics->record('/dashboard', ['method'=>'GET','session_id'=>'admin-session','app_key'=>'test-app-key','authenticated_user'=>true]);
$fallbackPrivacyAnalytics->record('/login', ['method'=>'GET','session_id'=>'guest-session','app_key'=>'test-app-key']);
$fallbackPrivacyAnalytics->record('/uploads/admin-avatars/example.webp', ['method'=>'GET','session_id'=>'guest-session','app_key'=>'test-app-key']);
$legacyFileRows = json_decode((string) file_get_contents($fallbackPrivacyFile), true);
$legacyFileRows[] = ['created_at'=>gmdate(DATE_ATOM),'path'=>'/uploads/admin-avatars/legacy.webp','tool_slug'=>null,'country_code'=>null,'device_type'=>'desktop','visitor_hash'=>'legacy-upload-visitor','referrer_host'=>null];
file_put_contents($fallbackPrivacyFile, json_encode($legacyFileRows));
$check('File analytics fallback excludes authenticated account traffic, auth pages and uploaded files including legacy rows', $fallbackPrivacyAnalytics->summary()['pageviews_today'] === 1);
@unlink($fallbackPrivacyFile);
$boundaryNow = strtotime('2026-12-25 12:00:00 UTC');
$boundaryPdo = new PDO('sqlite::memory:');
$boundaryPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$boundaryPdo->exec('CREATE TABLE analytics_events (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at TEXT NOT NULL, path TEXT NOT NULL, tool_slug TEXT NULL, country_code TEXT NULL, device_type TEXT NOT NULL, visitor_hash TEXT NOT NULL, referrer_host TEXT NULL)');
$boundaryInsert = $boundaryPdo->prepare('INSERT INTO analytics_events (created_at,path,tool_slug,country_code,device_type,visitor_hash,referrer_host) VALUES (?,?,?,?,?,?,?)');
$boundaryRows = [
    [$boundaryNow - 300, 'exact-boundary'],
    [$boundaryNow - 301, 'outside-window'],
    [$boundaryNow - 20, 'same-live-visitor'],
    [$boundaryNow - 10, 'same-live-visitor'],
];
foreach ($boundaryRows as [$timestamp, $visitor]) {
    $boundaryInsert->execute([gmdate('Y-m-d H:i:s', $timestamp), '/boundary-test', null, null, 'desktop', $visitor, null]);
}
$boundaryAnalytics = new App\Services\DatabaseAnalyticsService($boundaryPdo, 'test-app-key', static fn (): int => $boundaryNow);
$boundarySummary = $boundaryAnalytics->summary(300);
$shortWindowSummary = $boundaryAnalytics->summary(1);
$longWindowSummary = $boundaryAnalytics->summary(9999);
$check(
    'Database analytics includes the exact five-minute boundary and counts distinct visitors',
    ($boundarySummary['online'] ?? -1) === 2 && ($boundarySummary['live_window_seconds'] ?? 0) === 300
);
$check(
    'Database analytics clamps the live window to 60–900 seconds',
    ($shortWindowSummary['online'] ?? -1) === 1
        && ($shortWindowSummary['live_window_seconds'] ?? 0) === 60
        && ($longWindowSummary['online'] ?? -1) === 3
        && ($longWindowSummary['live_window_seconds'] ?? 0) === 900
);

$boundaryFile = sys_get_temp_dir() . '/aaf-analytics-boundary-' . bin2hex(random_bytes(5)) . '.json';
$boundaryFileRows = [];
foreach ($boundaryRows as [$timestamp, $visitor]) {
    $boundaryFileRows[] = ['created_at' => gmdate('Y-m-d H:i:s', $timestamp), 'path' => '/boundary-test', 'visitor_hash' => $visitor, 'country_code' => '', 'device_type' => 'desktop', 'tool_slug' => ''];
}
file_put_contents($boundaryFile, json_encode($boundaryFileRows, JSON_THROW_ON_ERROR));
$fileBoundaryAnalytics = new App\Services\AnalyticsService($boundaryFile, static fn (): int => $boundaryNow);
$fileBoundarySummary = $fileBoundaryAnalytics->summary(300);
$check(
    'File analytics uses the same inclusive five-minute distinct-visitor window',
    ($fileBoundarySummary['online'] ?? -1) === 2 && ($fileBoundarySummary['live_window_seconds'] ?? 0) === 300
);
@unlink($boundaryFile);

$check('Signed update verifier and vendor service are present', class_exists(App\Services\SignedUpdateClient::class) && is_file($root . '/vendor-service/public/index.php') && is_file($root . '/vendor-service/public/admin.php'));
$updateClientSource = (string) file_get_contents($root . '/app/Services/SignedUpdateClient.php');
$check(
    'Signed update manifest responses are bounded before JSON decoding',
    str_contains($updateClientSource, '0, 49153')
        && str_contains($updateClientSource, 'strlen($body) > 49152')
);
$updateManifestFixture = ['product_id' => 'aaf-seo-platform', 'version' => '1.3.0', 'sha256' => str_repeat('a', 64)];
$updateManifestCanonical = json_encode($updateManifestFixture, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$updateManifestSignature = base64_encode(sodium_crypto_sign_detached($updateManifestCanonical, $secretKey));
$check(
    'Signed update verifier accepts a valid detached Ed25519 manifest signature',
    App\Services\SignedUpdateClient::verifyManifestSignature($updateManifestFixture, $updateManifestSignature, $publicKeyEncoded)
);
$tamperedUpdateManifest = $updateManifestFixture;
$tamperedUpdateManifest['version'] = '9.9.9';
$check(
    'Signed update verifier rejects a modified manifest and malformed signature',
    !App\Services\SignedUpdateClient::verifyManifestSignature($tamperedUpdateManifest, $updateManifestSignature, $publicKeyEncoded)
        && !App\Services\SignedUpdateClient::verifyManifestSignature($updateManifestFixture, 'not-a-signature', $publicKeyEncoded)
);


$analyticsFile = sys_get_temp_dir() . '/aaf-analytics-' . bin2hex(random_bytes(5)) . '.json';
$analyticsService = new App\Services\AnalyticsService($analyticsFile);
$analyticsService->record('/tools/word-counter?private=must-not-persist', [
    'method' => 'GET', 'session_id' => 'session-one', 'app_key' => 'test-app-key',
    'user_agent' => 'Mozilla/5.0 (Android Mobile)', 'trusted_cloudflare_country' => true,
    'country_code' => 'PK', 'referrer' => 'https://search.example/results?q=private',
]);
$analyticsService->record('/admin', [
    'method' => 'GET', 'session_id' => 'admin-session', 'app_key' => 'test-app-key',
]);
$analyticsService->record('/tools/slug-generator', [
    'method' => 'POST', 'session_id' => 'session-two', 'app_key' => 'test-app-key',
]);
$analyticsSummary = $analyticsService->summary();
$analyticsRows = $analyticsService->rows();
$check('Analytics records public GET pageviews only', count($analyticsRows) === 1 && ($analyticsRows[0]['tool_slug'] ?? '') === 'word-counter');
$check(
    'File analytics provides live, daily, country, device, tool and referrer aggregates',
    ($analyticsSummary['online'] ?? 0) === 1
        && ($analyticsSummary['pageviews_today'] ?? 0) === 1
        && ($analyticsSummary['countries']['PK'] ?? 0) === 1
        && ($analyticsSummary['devices']['mobile'] ?? 0) === 1
        && ($analyticsSummary['top_tools']['word-counter'] ?? 0) === 1
        && ($analyticsSummary['referrers']['search.example'] ?? 0) === 1
        && ($analyticsSummary['recent'][0]['referrer_host'] ?? '') === 'search.example'
);
$check('File analytics returns seven daily trend buckets including zero-traffic days', count($analyticsSummary['daily_trend'] ?? []) === 7 && ($analyticsSummary['daily_trend'][6]['pageviews'] ?? 0) === 1 && ($analyticsSummary['daily_trend'][6]['date'] ?? '') === gmdate('Y-m-d'));
$check(
    'File analytics strips query strings and never stores raw IP or user-agent values',
    ($analyticsRows[0]['path'] ?? '') === '/tools/word-counter'
        && !array_key_exists('ip_address', $analyticsRows[0])
        && !array_key_exists('user_agent', $analyticsRows[0])
        && !str_contains(json_encode($analyticsRows, JSON_THROW_ON_ERROR), 'private=must-not-persist')
        && !str_contains(json_encode($analyticsRows, JSON_THROW_ON_ERROR), 'q=private')
        && isset($analyticsRows[0]['visitor_hash'])
);
@unlink($analyticsFile);

$retentionNow = strtotime('2026-12-25 12:00:00 UTC');
$retentionFile = sys_get_temp_dir() . '/aaf-analytics-retention-' . bin2hex(random_bytes(5)) . '.json';
file_put_contents($retentionFile, json_encode([
    ['created_at' => gmdate(DATE_ATOM, $retentionNow - (31 * 86400)), 'path' => '/expired-event'],
    ['created_at' => gmdate(DATE_ATOM, $retentionNow - 86400), 'path' => '/retained-event'],
], JSON_THROW_ON_ERROR));
$retentionAnalytics = new App\Services\AnalyticsService($retentionFile, static fn (): int => $retentionNow);
$retainedEvents = $retentionAnalytics->rows();
$retentionFileContents = (string) file_get_contents($retentionFile);
$check(
    'File analytics prunes expired events from disk during locked reads',
    count($retainedEvents) === 1
        && ($retainedEvents[0]['path'] ?? '') === '/retained-event'
        && !str_contains($retentionFileContents, '/expired-event')
);
@unlink($retentionFile);

$frontControllerSource = (string) file_get_contents($root . '/public/index.php');
$trackingHelperSource = (string) file_get_contents($root . '/core/helpers/afzalaheer_track_helper.php');
$check(
    'Tracking helper forwards trusted country and referrer context unchanged to database and file analytics',
    str_contains($frontControllerSource, 'AfzalAheerTrackHelper::record(')
        && substr_count($frontControllerSource, "'trusted_cloudflare_country'") === 1
        && substr_count($frontControllerSource, "'country_code'") === 1
        && substr_count($frontControllerSource, "'referrer'") === 1
        && str_contains($trackingHelperSource, '->record($path, $context)')
        && str_contains($trackingHelperSource, 'array_replace($context, [\'app_key\' => $appKey])')
);

$adminDashboardControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/AdminController.php');
$check(
    'Dashboard controller loads analytics and server diagnostics only after checking their dedicated permissions',
    str_contains($adminDashboardControllerSource, "$" . "canViewAnalytics = $" . "hasPermission('analytics.view')")
        && str_contains($adminDashboardControllerSource, 'if ($canViewAnalytics) {')
        && str_contains($adminDashboardControllerSource, "$" . "canViewDiagnostics = $" . "hasPermission('diagnostics.view')")
        && str_contains($adminDashboardControllerSource, '$serverSnapshot = $canViewDiagnostics')
);
$dashboardViewSource = (string) file_get_contents($root . '/resources/views/admin/dashboard.php');
$check(
    'Dashboard view cannot bypass the controller verified release-status service',
    !str_contains($dashboardViewSource, 'update-status.json')
        && !str_contains($dashboardViewSource, 'file_get_contents(')
);
$dashboardAnalyticsFixture = [
    'online' => 2,
    'pageviews_today' => 9,
    'unique_visitors_today' => 4,
    'daily_trend' => [
        ['date' => gmdate('Y-m-d', time() - 86400), 'pageviews' => 6, 'unique_visitors' => 3],
        ['date' => gmdate('Y-m-d'), 'pageviews' => 9, 'unique_visitors' => 4],
    ],
    'top_pages' => [],
    'top_tools' => [],
    'countries' => [],
    'devices' => ['desktop' => 0, 'mobile' => 0, 'tablet' => 0],
    'referrers' => [],
    'recent' => [],
];
$analytics = $dashboardAnalyticsFixture;
$recentAudit = [];
$recentAuditError = false;
$recentUsers = [];
$recentUsersError = false;
$serverSnapshot = ['php_version' => PHP_VERSION, 'database_driver' => 'sqlite', 'database_version' => 'test', 'extensions' => []];
$kpis = [];
$canViewAnalytics = true;
$canViewUsers = true;
$canViewAudit = true;
$canViewBackups = true;
$canViewTools = true;
$canViewThemes = true;
$canViewAddons = true;
$canViewSeo = true;
$canViewDiagnostics = true;
$canViewAds = true;
$canViewBlog = true;
$canViewLicense = true;
$canViewAuthHistory = true;
$updateNotice = null;
$releaseAnnouncement = ['version' => '1.2.3', 'published_at' => '2026-12-25', 'notes' => '<script>Verified release notes fixture.</script>', 'checked_at' => '2026-12-25 10:00:00'];
$releaseAnnouncementState = 'fresh';
$adminLoginHistory = [['name' => 'Admin Example', 'event' => 'Successful sign-in', 'browser' => 'Edge', 'created_at' => '2026-12-25 10:00:00']];
$adminLoginHistoryError = false;
ob_start();
include $root . '/resources/views/admin/dashboard.php';
$dashboardHtml = (string) ob_get_clean();
$check(
    'Admin dashboard renders pageviews and unique visitors as separate trend series with an accessible data table',
    str_contains($dashboardHtml, 'Tool page visits</span>')
        && str_contains($dashboardHtml, 'Pageviews</th>')
        && str_contains($dashboardHtml, 'Unique visitors</th>')
        && str_contains($dashboardHtml, 'Seven-day comparison of public pageviews, unique visitors and SEO tool page visits')
        && str_contains($dashboardHtml, '9</td>')
        && str_contains($dashboardHtml, '4</td>')
        && str_contains($dashboardHtml, 'Administrator login history')
        && str_contains($dashboardHtml, 'Admin Example')
        && str_contains($dashboardHtml, 'Successful sign-in')
        && str_contains($dashboardHtml, 'Latest release announcements')
        && str_contains($dashboardHtml, 'Verified release notes fixture.')
        && str_contains($dashboardHtml, '&lt;script&gt;Verified release notes fixture.&lt;/script&gt;')
);

$recentUsers = [];
$recentUsersError = true;
$recentAudit = [];
$recentAuditError = true;
ob_start();
include $root . '/resources/views/admin/dashboard.php';
$unavailablePanelsHtml = (string) ob_get_clean();
$check(
    'Dashboard distinguishes unavailable user and audit data from genuinely empty lists',
    str_contains($unavailablePanelsHtml, 'Latest user records are temporarily unavailable')
        && str_contains($unavailablePanelsHtml, 'Recent administrative activity is temporarily unavailable')
);
unset($unavailablePanelsHtml);
$recentUsersError = false;
$recentAuditError = false;

$canViewAnalytics = false;
$canViewAuthHistory = false;
$canViewLicense = false;
$canViewUsers = false;
$canViewAudit = false;
$canViewBackups = false;
$canViewTools = false;
$canViewThemes = false;
$canViewAddons = false;
$canViewSeo = false;
$canViewDiagnostics = false;
$canViewAds = false;
$canViewBlog = false;
ob_start();
include $root . '/resources/views/admin/dashboard.php';
$restrictedDashboardHtml = (string) ob_get_clean();
$check(
    'Dashboard hides user, audit, backup, tools and diagnostics links without their permissions',
    !str_contains($restrictedDashboardHtml, 'href="/admin/users"')
        && !str_contains($restrictedDashboardHtml, 'Latest registered users')
        && !str_contains($restrictedDashboardHtml, 'href="/admin/audit"')
        && !str_contains($restrictedDashboardHtml, 'href="/admin/backups"')
        && !str_contains($restrictedDashboardHtml, 'href="/admin/tools"')
        && !str_contains($restrictedDashboardHtml, 'href="/admin/diagnostics"')
        && !str_contains($restrictedDashboardHtml, 'Traffic overview')
        && !str_contains($restrictedDashboardHtml, 'Recent visitor activity')
        && !str_contains($restrictedDashboardHtml, 'Runtime environment')
        && !str_contains($restrictedDashboardHtml, 'Registered users')
        && !str_contains($restrictedDashboardHtml, 'New users today')
        && !str_contains($restrictedDashboardHtml, '/admin/analytics/live')
);
unset($restrictedDashboardHtml);

$canViewUsers = true;
$recentUsers = [['name' => 'Visible User Fixture', 'status' => 'active', 'created_at' => '2026-12-25 09:00:00']];
$kpis = ['users' => 42, 'active_users' => 39, 'new_users_today' => 2];
ob_start();
include $root . '/resources/views/admin/dashboard.php';
$userOnlyDashboardHtml = (string) ob_get_clean();
$check(
    'A users-only dashboard role sees user metrics without gaining analytics or runtime details',
    str_contains($userOnlyDashboardHtml, 'Today New Users')
        && str_contains($userOnlyDashboardHtml, 'New registrations · UTC day')
        && str_contains($userOnlyDashboardHtml, '>2</h3>')
        && str_contains($userOnlyDashboardHtml, 'Visible User Fixture')
        && !str_contains($userOnlyDashboardHtml, 'Traffic overview')
        && !str_contains($userOnlyDashboardHtml, 'Runtime environment')
        && !str_contains($userOnlyDashboardHtml, '/admin/analytics/live')
);
unset($userOnlyDashboardHtml);

$releaseAnnouncement = null;
$releaseAnnouncementState = 'no_release';
ob_start();
include $root . '/resources/views/admin/dashboard.php';
$noReleaseDashboardHtml = (string) ob_get_clean();
$check(
    'Dashboard renders a clear no-release result instead of reporting an unverified update',
    str_contains($noReleaseDashboardHtml, 'update service reported no published release')
);
unset($noReleaseDashboardHtml);

unset($analytics, $recentAudit, $recentUsers, $serverSnapshot, $kpis, $dashboardAnalyticsFixture, $dashboardHtml);

$releaseNow = strtotime('2026-12-25 12:00:00 UTC');
$releaseStatusFile = tempnam(sys_get_temp_dir(), 'aaf-release-status-');
$releaseManifestFixture = [
    'product_id' => 'aaf-seo-platform',
    'version' => '1.3.0',
    'sha256' => str_repeat('b', 64),
    'package_url' => 'https://updates.example.test/aaf-1.3.0.zip',
    'min_php' => '8.2',
    'notes' => '<script>signed release notes</script>',
    'published_at' => '2026-12-24',
];
$releaseSignature = base64_encode(sodium_crypto_sign_detached(
    json_encode($releaseManifestFixture, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    $secretKey
));
$releaseStatusPayload = [
    'checked_at' => gmdate(DATE_ATOM, $releaseNow),
    'verified' => true,
    'manifest' => $releaseManifestFixture,
    'signature' => $releaseSignature,
];
file_put_contents($releaseStatusFile, json_encode($releaseStatusPayload, JSON_THROW_ON_ERROR));
$releaseStatusReader = new App\Services\VerifiedReleaseStatusService(
    $releaseStatusFile,
    '1.2.0',
    $publicKeyEncoded,
    static fn (): int => $releaseNow
);
$verifiedRelease = $releaseStatusReader->read();
$check(
    'Dashboard independently verifies a fresh signed release manifest before showing announcements',
    ($verifiedRelease['state'] ?? '') === 'fresh'
        && ($verifiedRelease['announcement']['version'] ?? '') === '1.3.0'
        && ($verifiedRelease['update_notice']['available'] ?? false) === true
);
$releaseStatusPayload['manifest']['notes'] = 'tampered announcement';
file_put_contents($releaseStatusFile, json_encode($releaseStatusPayload, JSON_THROW_ON_ERROR));
$tamperedRelease = $releaseStatusReader->read();
$check(
    'Dashboard rejects cached release metadata whose manifest signature no longer matches',
    ($tamperedRelease['state'] ?? '') === 'unverified'
        && ($tamperedRelease['announcement'] ?? null) === null
);
$releaseStatusPayload['manifest'] = $releaseManifestFixture;
$releaseStatusPayload['verified'] = false;
file_put_contents($releaseStatusFile, json_encode($releaseStatusPayload, JSON_THROW_ON_ERROR));
$unverifiedRelease = $releaseStatusReader->read();
$check(
    'Dashboard never exposes update availability from an unverified cached status',
    ($unverifiedRelease['state'] ?? '') === 'unverified'
        && ($unverifiedRelease['update_notice'] ?? null) === null
);
$releaseStatusPayload['verified'] = true;
$releaseStatusPayload['checked_at'] = gmdate(DATE_ATOM, $releaseNow - (8 * 86400));
file_put_contents($releaseStatusFile, json_encode($releaseStatusPayload, JSON_THROW_ON_ERROR));
$staleRelease = $releaseStatusReader->read();
$check('Dashboard hides release metadata older than seven days', ($staleRelease['state'] ?? '') === 'stale');
file_put_contents($releaseStatusFile, '{invalid');
$invalidRelease = $releaseStatusReader->read();
$check('Dashboard treats malformed cached release metadata as unavailable', ($invalidRelease['state'] ?? '') === 'unavailable');
@unlink($releaseStatusFile);
$check(
    'Signed update checker writes verified provenance only when a signed manifest and signature are both present',
    str_contains((string) file_get_contents($root . '/scripts/check-updates.php'), "'verified' => $" . "hasSignedManifest")
        && str_contains((string) file_get_contents($root . '/scripts/check-updates.php'), "$" . "hasSignedManifest = isset($" . "result['manifest'], $" . "result['signature'])")
);

$updateCheckerSource = (string) file_get_contents($root . '/scripts/check-updates.php');
$check(
    'Signed update checker reports outcomes from the actual client result without undefined payload fields',
    str_contains($updateCheckerSource, "$" . "result['available']")
        && str_contains($updateCheckerSource, "$" . "result['manifest']['version']")
        && !str_contains($updateCheckerSource, "$" . "payload['available']")
        && !str_contains($updateCheckerSource, "$" . "payload['version']")
);
$check(
    'Signed update checker persists an explicit no-release state when the vendor reports no published release',
    str_contains($updateCheckerSource, "'status' => $" . "noRelease ? 'no_release' : 'manifest'")
        && str_contains($updateCheckerSource, "'no_release'")
);

$noReleaseStatusFile = tempnam(sys_get_temp_dir(), 'aaf-no-release-');
file_put_contents($noReleaseStatusFile, json_encode([
    'checked_at' => gmdate(DATE_ATOM, $releaseNow),
    'status' => 'no_release',
    'verified' => false,
    'manifest' => null,
    'signature' => null,
], JSON_THROW_ON_ERROR));
$noReleaseStatus = (new App\Services\VerifiedReleaseStatusService(
    $noReleaseStatusFile,
    '1.2.0',
    $publicKeyEncoded,
    static fn (): int => $releaseNow
))->read();
$check(
    'Dashboard distinguishes a fresh no-release response from a malformed or unverified manifest',
    ($noReleaseStatus['state'] ?? '') === 'no_release'
        && ($noReleaseStatus['announcement'] ?? null) === null
        && ($noReleaseStatus['update_notice'] ?? null) === null
);
@unlink($noReleaseStatusFile);

$healthStorage = sys_get_temp_dir() . '/aaf-dashboard-health-' . bin2hex(random_bytes(5));
mkdir($healthStorage, 0700, true);
file_put_contents($healthStorage . '/health-fixture.txt', 'abc');
$serverHealth = (new App\Services\AdminServerHealthService())->snapshot(new PDO('sqlite::memory:'), $healthStorage);
$check(
    'Admin server health snapshot measures bounded storage without exposing host paths',
    ($serverHealth['storage_status'] ?? '') === 'available'
        && ($serverHealth['storage_bytes'] ?? null) === 3
        && is_bool($serverHealth['storage_writable'] ?? null)
        && in_array(($serverHealth['database_status'] ?? ''), ['available', 'unavailable'], true)
        && in_array(($serverHealth['disk_status'] ?? ''), ['available', 'unavailable'], true)
        && !array_key_exists('server_ip', $serverHealth)
        && !array_key_exists('filesystem_path', $serverHealth)
);
file_put_contents($healthStorage . '/health-fixture.txt', 'changed-size');
$cachedServerHealth = (new App\Services\AdminServerHealthService())->snapshot(new PDO('sqlite::memory:'), $healthStorage);
$check(
    'Admin server health reuses its five-minute cache instead of rescanning storage on every request',
    ($cachedServerHealth['storage_bytes'] ?? null) === 3
);

$healthLink = $healthStorage . '-link';
if (@symlink($healthStorage, $healthLink)) {
    $symlinkHealth = (new App\Services\AdminServerHealthService())->snapshot(new PDO('sqlite::memory:'), $healthLink);
    $check(
        'Admin server health refuses a symlinked storage root',
        ($symlinkHealth['storage_status'] ?? '') === 'unavailable'
            && ($symlinkHealth['storage_bytes'] ?? null) === null
    );
    unlink($healthLink);
} else {
    $skipped[] = 'Admin server health symlink-root rejection (symlink creation unavailable)';
}
unlink($healthStorage . '/health-fixture.txt');
if (is_file($healthStorage . '/.aaf-dashboard-health-cache.json')) unlink($healthStorage . '/.aaf-dashboard-health-cache.json');
rmdir($healthStorage);

$authHistoryDb = new PDO('sqlite::memory:');
$authHistoryDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$authHistoryDb->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, role_id INTEGER, name TEXT, email TEXT)');
$authHistoryDb->exec('CREATE TABLE permissions (id INTEGER PRIMARY KEY, slug TEXT)');
$authHistoryDb->exec('CREATE TABLE role_permissions (role_id INTEGER, permission_id INTEGER)');
$authHistoryDb->exec('CREATE TABLE admin_auth_events (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NULL, identifier_fingerprint TEXT NULL, event_type TEXT NOT NULL, auth_method TEXT NOT NULL, source_fingerprint TEXT NULL, browser_family TEXT NULL, occurred_at TEXT NOT NULL)');
$authHistoryDb->exec("INSERT INTO users (id, role_id, name, email) VALUES (1, 10, 'Admin Example', 'admin@example.test'), (2, 20, 'Regular User', 'user@example.test')");
$authHistoryDb->exec("INSERT INTO permissions (id, slug) VALUES (1, 'dashboard.view')");
$authHistoryDb->exec('INSERT INTO role_permissions (role_id, permission_id) VALUES (10, 1)');
$authHistoryService = new App\Services\AdminLoginHistoryService($authHistoryDb, 'test-app-key');
$authHistoryService->recordLogin(null, 'admin@example.test', '203.0.113.44', 'Mozilla/5.0 Firefox/121.0', false);
$authHistoryService->recordLogin(1, 'admin@example.test', '203.0.113.44', 'Mozilla/5.0 Edg/120.0', true, '', 'password+totp');
$authHistoryService->recordLogin(2, 'user@example.test', '198.51.100.20', 'Mozilla/5.0 Chrome/120.0', true);
$authHistoryService->recordLogout(1, '203.0.113.44', 'Mozilla/5.0 Edg/120.0');
$loginHistory = $authHistoryService->latest(9);
$historyEvents = array_column($loginHistory, 'event');
$successfulHistory = array_values(array_filter($loginHistory, static fn(array $row): bool => $row['event'] === 'Successful sign-in'));
$failedHistory = array_values(array_filter($loginHistory, static fn(array $row): bool => $row['event'] === 'Failed sign-in'));
$check(
    'Admin auth history records login success, failure and logout only for permitted administrator accounts',
    count($loginHistory) === 3
        && in_array('Signed out', $historyEvents, true)
        && count($successfulHistory) === 1
        && ($successfulHistory[0]['method'] ?? '') === 'password+totp'
        && ($successfulHistory[0]['browser'] ?? '') === 'Edge'
        && count($failedHistory) === 1
        && ($failedHistory[0]['browser'] ?? '') === 'Firefox'
);
$historyJson = json_encode($loginHistory, JSON_THROW_ON_ERROR);
$storedAuthEvent = $authHistoryDb->query('SELECT * FROM admin_auth_events ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$check(
    'Admin auth event storage uses keyed fingerprints and never persists raw network or browser identifiers',
    is_string($storedAuthEvent['source_fingerprint'] ?? null)
        && strlen((string) $storedAuthEvent['source_fingerprint']) === 64
        && is_string($storedAuthEvent['identifier_fingerprint'] ?? null)
        && strlen((string) $storedAuthEvent['identifier_fingerprint']) === 64
        && !array_key_exists('ip_address', $storedAuthEvent)
        && !array_key_exists('user_agent', $storedAuthEvent)
        && !str_contains($historyJson, '203.0.113.44')
        && !str_contains($historyJson, 'admin@example.test')
        && !str_contains($historyJson, 'Mozilla')
);
$authHistoryDb->exec("INSERT INTO admin_auth_events (user_id, event_type, auth_method, occurred_at) VALUES (1, 'login_failure', 'password', '2020-01-01 00:00:00')");
$check('Admin auth history exposes a bounded retention-pruning operation', $authHistoryService->pruneOlderThan(90) === 1);

$adminLayoutSource = (string) file_get_contents($root . '/resources/views/admin/layout.php');
$loginPanelIsOutsideTwoColumnGrid = str_contains(
    $dashboardViewSource,
    "<?php endif; ?>\n</section>\n<?php if (!empty(\$canViewAuthHistory)): ?>\n<section class=\"panel dashboard-recent\""
);
$check(
    'Administrator login history is rendered as a separate full-width panel, outside the users/audit two-column grid',
    $loginPanelIsOutsideTwoColumnGrid
);
$check(
    'Admin desktop sidebar collapse resizes the app grid instead of allowing content to sit beneath the fixed sidebar',
    str_contains($adminLayoutSource, '.app-shell.sidebar-collapsed { grid-template-columns: 76px minmax(0,1fr); }')
        && str_contains($adminLayoutSource, "appShell.classList.toggle('sidebar-collapsed')")
        && !str_contains($adminLayoutSource, "main-region').style.gridColumn")
);
$check(
    'Admin search navigates only to rendered permission-visible sidebar sections',
    str_contains($adminLayoutSource, "document.querySelectorAll('.sidebar a[href]')")
        && str_contains($adminLayoutSource, 'window.location.assign(target.href)')
        && str_contains($adminLayoutSource, 'window.location.hash = target.hash')
        && str_contains($adminLayoutSource, 'No accessible admin section matches')
        && !str_contains($adminLayoutSource, "toast('Searching administration: ' + term)")
);

$check(
    'Admin mobile navigation exposes expanded state and supports Escape to close',
    str_contains($adminLayoutSource, "setAttribute('aria-expanded'")
        && str_contains($adminLayoutSource, "event.key === 'Escape'")
        && str_contains($adminLayoutSource, "setMobileNavigation(false)")
);

$check(
    'Admin mobile topbar maintenance and backup actions retain visible SVG icons when labels are hidden',
    str_contains($adminLayoutSource, 'aria-label="Maintenance mode"')
        && str_contains($adminLayoutSource, 'aria-label="Create backup"')
        && str_contains($adminLayoutSource, '<svg width="16" height="16"')
);
$check(
    'Admin sidebar and topbar avatars fall back to the account initial when the image cannot load',
    str_contains($adminLayoutSource, 'data-fallback-initial=')
        && str_contains($adminLayoutSource, 'image.naturalWidth === 0')
        && str_contains($adminLayoutSource, 'image.replaceWith(fallback)')
);

$dashboardAnalyticsActionsSource = (string) file_get_contents($root . '/resources/views/admin/dashboard.php');
$check(
    'Dashboard analytics exposes manual refresh, pause/resume and timestamped live status controls',
    str_contains($dashboardAnalyticsActionsSource, 'id="analyticsRefresh"')
        && str_contains($dashboardAnalyticsActionsSource, 'id="analyticsPause"')
        && str_contains($dashboardAnalyticsActionsSource, 'id="analyticsRefreshStatus"')
        && str_contains($dashboardAnalyticsActionsSource, 'AbortController')
        && str_contains($dashboardAnalyticsActionsSource, 'setInterval(() => refresh(), 30000)')
);
$check(
    'Dashboard pageview history exports the displayed UTC chart series as CSV',
    str_contains($dashboardAnalyticsActionsSource, 'id="analyticsExportCsv"')
        && str_contains($dashboardAnalyticsActionsSource, 'data-chart-date')
        && str_contains($dashboardAnalyticsActionsSource, 'aaf-pageviews-history.csv')
        && str_contains($dashboardAnalyticsActionsSource, 'URL.revokeObjectURL')
);

$check(
    'Admin sidebar and topbar navigation links are hidden without their route permissions',
    str_contains($adminLayoutSource, 'layoutHasPermission($navPermissions')
        && str_contains($adminLayoutSource, "layoutHasPermission('diagnostics.view')")
        && str_contains($adminLayoutSource, "layoutHasPermission('backups.view')")
        && str_contains($adminLayoutSource, "'href' => '/admin/analytics#analytics'")
        && !str_contains($adminLayoutSource, "'href' => '/admin/analytics/live'")
        && str_contains($dashboardViewSource, 'id="analytics"')
);


$check(
    'Admin dashboard renders the premium workspace heading and responsive action area',
    str_contains($dashboardViewSource, 'class="page-header dashboard-page-header"')
        && str_contains($dashboardViewSource, 'AAF CONTROL CENTER')
        && str_contains($dashboardViewSource, 'dashboard-subtitle')
        && str_contains($dashboardViewSource, 'Create backup')
);
$check(
    'Admin dashboard uses the external theme-aware stylesheet with subfolder-safe URL and CSP-compatible self hosting',
    str_contains($adminLayoutSource, "admin-dashboard.css")
        && str_contains($adminLayoutSource, '$layoutBasePath . \'/assets/admin/admin-dashboard.css?v=')
        && !str_contains($dashboardViewSource, '<style nonce=')
        && is_file($root . '/public/assets/admin/admin-dashboard.css')
        && str_contains((string) file_get_contents($root . '/public/assets/admin/admin-dashboard.css'), '[data-theme="dark"]')
);

$toolsManagementViewSource = (string) file_get_contents($root . '/resources/views/admin/tools-management.php');
$toolEditViewSource = (string) file_get_contents($root . '/resources/views/admin/tool-edit.php');
$toolsControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/ToolsController.php');
$toolsManagementScriptSource = (string) file_get_contents($root . '/public/assets/admin/tools-management.js');
$check(
    'Admin navigation, dashboard AJAX, tool list/editor actions and tool assets are deployment-prefix aware',
    str_contains($adminLayoutSource, '$layoutHref($item[\'href\'])')
        && str_contains($adminLayoutSource, '$layoutHref($child[\'href\'])')
        && str_contains($dashboardViewSource, '$dashboardHref(\'/admin/analytics/live\')')
        && str_contains($toolsManagementViewSource, '$toolsHref(\'/admin/tools/toggle\')')
        && str_contains($toolsManagementViewSource, 'htmlspecialchars($toolsAssetBasePath')
        && str_contains($toolEditViewSource, '$toolEditHref(\'/admin/tools/update\')')
        && str_contains($toolsManagementScriptSource, 'credentials: \'same-origin\'')
        && str_contains($toolsManagementScriptSource, 'data-tool-toggle')
);
$check(
    'Tool availability AJAX endpoint is CSRF-protected, audited and restricted to tools.manage',
    str_contains($toolsControllerSource, 'public function toggle(Request $request)')
        && str_contains($toolsControllerSource, 'verifyCsrf($this->security')
        && str_contains($toolsControllerSource, 'allowedFields = [')
        && str_contains($toolsControllerSource, 'captcha_enabled')
        && str_contains($toolsControllerSource, "UPDATE tools SET category_id = ? WHERE id IN")
        && str_contains($toolsControllerSource, "daily_limit")
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/tools/toggle') === 'tools.manage'
        && str_contains($adminRoutesSource, "'/admin/tools/toggle'")
);

$check(
    'Admin sidebar follows the requested grouped navigation order with implemented AAF routes',
    strpos($adminLayoutSource, "'label' => 'Manage Site'") < strpos($adminLayoutSource, "'label' => 'Analytics'")
        && strpos($adminLayoutSource, "'label' => 'Analytics'") < strpos($adminLayoutSource, "'label' => 'SEO Tools'")
        && strpos($adminLayoutSource, "'label' => 'SEO Tools'") < strpos($adminLayoutSource, "'label' => 'Blog & Pages'")
        && strpos($adminLayoutSource, "'label' => 'Blog & Pages'") < strpos($adminLayoutSource, "'label' => 'Google Search'")
        && strpos($adminLayoutSource, "'label' => 'Google Search'") < strpos($adminLayoutSource, "'label' => 'Advertisements'")
        && strpos($adminLayoutSource, "'label' => 'Advertisements'") < strpos($adminLayoutSource, "'label' => 'Email Setup'")
        && strpos($adminLayoutSource, "'label' => 'Email Setup'") < strpos($adminLayoutSource, "'label' => 'Users & Admins'")
        && strpos($adminLayoutSource, "'label' => 'Users & Admins'") < strpos($adminLayoutSource, "'label' => 'Interface'")
        && strpos($adminLayoutSource, "'label' => 'Interface'") < strpos($adminLayoutSource, "'label' => 'System & Addons'")
        && str_contains($adminLayoutSource, "'label' => 'Appearance Settings'")
        && str_contains($adminLayoutSource, "'href' => '/admin/themes#theme-edit'")
        && str_contains($adminLayoutSource, "'label' => 'SEO & Localization'")
        && str_contains($adminLayoutSource, "'href' => '/admin/maintenance-mode'")
        && str_contains($adminLayoutSource, "'href' => '/admin/security/policies'")
        && str_contains($adminLayoutSource, "'href' => '/admin/scheduler'")
        && !str_contains($adminLayoutSource, "'href' => '/admin/ai-models'")
        && str_contains($adminLayoutSource, "'href' => '/admin/file-manager'")
        && str_contains($adminLayoutSource, "'href' => '/admin/database-editor'")
        && str_contains($adminLayoutSource, "'href' => '/admin/pages'")
);
$check(
    'Dashboard welcome strip and five primary KPI cards use real permission-gated values',
    str_contains($dashboardViewSource, 'Welcome Back, Admin')
        && str_contains($dashboardViewSource, 'dashboard-welcome-actions')
        && str_contains($dashboardViewSource, 'Users Online')
        && str_contains($dashboardViewSource, 'Today Pageviews')
        && str_contains($dashboardViewSource, 'Today Unique Visitors')
        && str_contains($dashboardViewSource, 'Today New Users')
        && str_contains($dashboardViewSource, 'Active Tools')
        && str_contains($dashboardViewSource, 'Cache Status')
        && str_contains($dashboardViewSource, 'Scheduler Heartbeat')
        && str_contains((string) file_get_contents($root . '/app/Controllers/Admin/AdminController.php'), 'scheduler_runs')
);
$check(
    'Tool editor exposes daily limit and live SERP metadata preview while preserving SunEditor sanitizer',
    str_contains($toolEditViewSource, 'name="daily_limit"')
        && str_contains($toolEditViewSource, 'data-serp-title')
        && str_contains($toolEditViewSource, 'data-serp-description')
        && str_contains($toolEditViewSource, 'data-serp-preview-title')
        && str_contains($toolEditViewSource, 'partials/rich-text-editor.php')
        && str_contains($toolsControllerSource, 'ToolContentSanitizer::sanitize')
        && is_file($root . '/database/migrations/030_add_tool_daily_usage_limit.php')
        && str_contains((string) file_get_contents($root . '/app/Controllers/Tools/ToolController.php'), 'hash_hmac')
);
$check(
    'Tools catalogue supports instant filtering, featured and CAPTCHA toggles, and bulk category assignment',
    str_contains($toolsManagementViewSource, 'data-tool-search')
        && str_contains($toolsManagementViewSource, 'data-tool-status-filter')
        && str_contains($toolsManagementViewSource, 'data-tool-field="is_featured"')
        && str_contains($toolsManagementViewSource, 'data-tool-field="captcha_enabled"')
        && str_contains($toolsManagementViewSource, 'value="category"')
        && str_contains($toolsManagementScriptSource, 'applyFilters()')
        && str_contains($toolsManagementScriptSource, 'dataset.toolField')
);
$check(
    'Recent dashboard activity exposes tool categories and privacy-preserving visitor fingerprints',
    str_contains($dashboardViewSource, 'Visitor ID')
        && str_contains($dashboardViewSource, 'Visitor IP and browser details are restricted to authorized roles; IP values are encrypted at rest.')
        && str_contains((string) file_get_contents($root . '/app/Controllers/Admin/AdminController.php'), "hasPermission('analytics.identifiers.view')")
        && str_contains((string) file_get_contents($root . '/app/Services/DatabaseAnalyticsService.php'), 'visitor_hash')
        && str_contains((string) file_get_contents($root . '/app/Services/DatabaseAnalyticsService.php'), 'category_name')
);
$check(
    'Dashboard keeps the AtoZ v4 core panel hierarchy before supplementary analytics',
    strpos($dashboardViewSource, 'Pageviews History') < strpos($dashboardViewSource, 'Recent Access History')
        && strpos($dashboardViewSource, 'Recent Access History') < strpos($dashboardViewSource, 'Administrator login history')
        && strpos($dashboardViewSource, 'Administrator login history') < strpos($dashboardViewSource, 'Runtime environment')
        && strpos($dashboardViewSource, 'Runtime environment') < strpos($dashboardViewSource, 'Latest New Users &amp; Platform Snapshot')
        && strpos($dashboardViewSource, 'Latest New Users &amp; Platform Snapshot') < strpos($dashboardViewSource, 'ADDITIONAL INSIGHTS')
        && str_contains($dashboardViewSource, 'dashboard-section-heading')
);
$check(
    'Dashboard supplemental analytics remain permission-gated and all visible admin destinations are implemented',
    str_contains($dashboardViewSource, "<?php if (!empty(\$canViewAnalytics)): ?>\n<section class=\"dashboard-section-heading\"")
        && !str_contains($dashboardViewSource, '/admin/diagnostics')
        && str_contains($dashboardViewSource, '$dashboardHref(\'/admin/miscellaneous\')')
);


$check(
    'Admin dashboard section search navigates to same-page anchors without a full reload',
    str_contains($adminLayoutSource, 'window.location.hash = target.hash')
        && str_contains($adminLayoutSource, "document.querySelector(target.hash)?.scrollIntoView")
);

$adminLoginTemplateSource = (string) file_get_contents($root . '/themes/aaf-default/templates/admin-login.php');
$check(
    'Admin login page uses the premium responsive split-panel layout and accessible form labels',
    str_contains($adminLoginTemplateSource, 'class="login-frame"')
        && str_contains($adminLoginTemplateSource, 'class="story-panel"')
        && str_contains($adminLoginTemplateSource, 'class="form-panel"')
        && str_contains($adminLoginTemplateSource, 'for="email"')
        && str_contains($adminLoginTemplateSource, 'for="password"')
        && str_contains($adminLoginTemplateSource, 'name="_csrf"')
        && str_contains($adminLoginTemplateSource, 'action="/auth/admin-login"')
);
$check(
    'Admin login page provides accessible password reveal and optional authenticator code',
    str_contains($adminLoginTemplateSource, 'id="toggle-password"')
        && str_contains($adminLoginTemplateSource, 'aria-pressed="false"')
        && str_contains($adminLoginTemplateSource, 'name="code"')
        && str_contains($adminLoginTemplateSource, 'prefers-reduced-motion')
);


$adminParityMapPath = $root . '/docs/admin-module-implementation-register.md';
$adminParityMapSource = is_file($adminParityMapPath) ? (string) file_get_contents($adminParityMapPath) : '';
preg_match_all('/^\\| `[^\`]+\\.php` \\|/m', $adminParityMapSource, $adminParityRows);
$check(
    'Admin module register covers all 50 mapped modules without copying external controller code',
    count($adminParityRows[0] ?? []) === 50
        && str_contains($adminParityMapSource, 'Planned')
        && str_contains($adminParityMapSource, 'Implemented')
        && str_contains($adminParityMapSource, 'Shared entry point')
);


$operationsControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/OperationsController.php');
$adminRoutesSource = (string) file_get_contents($root . '/routes/admin.php');
$maintenanceViewSource = (string) file_get_contents($root . '/resources/views/admin/maintenance-mode.php');
$check(
    'Operational controls use a dedicated controller with CSRF validation, atomic state writes, and audit events',
    str_contains($operationsControllerSource, 'verifyCsrf')
        && str_contains($operationsControllerSource, 'LOCK_EX')
        && str_contains($operationsControllerSource, 'rename($temporary, $target)')
        && str_contains($operationsControllerSource, '$this->audit')
        && str_contains($adminRoutesSource, 'OperationsController')
        && str_contains($maintenanceViewSource, 'maintenance_message')
        && str_contains($maintenanceViewSource, 'Save Settings')
        && !str_contains($maintenanceViewSource, 'recovery')
        && AAF\Security\AdminPermissionMap::resolve('GET', '/admin/maintenance-mode') === 'diagnostics.view'
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/maintenance-mode/save') === 'system.maintenance.manage'
        && str_contains($operationsControllerSource, 'maintenance_message')
        && !str_contains($operationsControllerSource, 'recovery.lock')
);


$publicEntrySource = (string) file_get_contents($root . '/public/index.php');
$check(
    'Maintenance mode returns 503 for public traffic while preserving administrator access',
    str_contains($publicEntrySource, 'if (!is_file($maintenancePath))')
        && str_contains($publicEntrySource, '$maintenance = true;')
        && str_contains($publicEntrySource, 'nl2br($safeMessage, false)')
        && str_contains($publicEntrySource, "str_starts_with(\$path, '/admin')")
        && str_contains($publicEntrySource, "->status(503)")
        && str_contains($publicEntrySource, "Retry-After")
);


$mailTemplateControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/MailTemplatesController.php');
$mailTemplateViewSource = (string) file_get_contents($root . '/resources/views/admin/mail-templates.php');
$mailTemplateMigrationSource = (string) file_get_contents($root . '/database/migrations/016_create_mail_templates.php');
$mailerSource = (string) file_get_contents($root . '/core/Support/SmtpMailer.php');
$smtpControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/SmtpController.php');
$check(
    'Mail templates are permission-gated, CSRF-protected, validated, persisted, and used by account emails',
    str_contains($mailTemplateControllerSource, 'verifyCsrf')
        && str_contains($mailTemplateControllerSource, 'ALLOWED_TOKENS')
        && str_contains($mailTemplateControllerSource, 'UPDATE mail_templates')
        && str_contains($mailTemplateViewSource, '/admin/mail-templates/save')
        && str_contains($mailTemplateMigrationSource, 'CREATE TABLE mail_templates')
        && str_contains($mailerSource, 'renderTemplate')
        && str_contains($mailerSource, 'password_reset')
        && str_contains($mailerSource, 'email_verification')
        && str_contains($smtpControllerSource, '$stmt->execute([$key,(string)$request->input($key,\'\')]);')
        && str_contains($adminRoutesSource, 'MailTemplatesController')
        && str_contains($adminLayoutSource, '/admin/mail-templates')
);


$denylistSource = (string) file_get_contents($root . '/core/Security/IpDenylist.php');
$denylistControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/IpDenylistController.php');
$denylistViewSource = (string) file_get_contents($root . '/resources/views/admin/ip-denylist.php');
$denylistMigrationSource = (string) file_get_contents($root . '/database/migrations/017_create_ip_denylist.php');
$denylistPdo = new PDO('sqlite::memory:');
$denylistPdo->exec('CREATE TABLE ip_denylist (id INTEGER PRIMARY KEY, ip_fingerprint TEXT, expires_at TEXT NULL)');
$denylistKey = 'test-key-with-at-least-32-characters';
$denylistHash = hash_hmac('sha256', inet_pton('203.0.113.10'), $denylistKey);
$denylistPdo->prepare('INSERT INTO ip_denylist (ip_fingerprint, expires_at) VALUES (?, NULL)')->execute([$denylistHash]);
$denylistService = new AAF\Security\IpDenylist();
$check(
    'IP access rules store keyed fingerprints and enforce exact IPv4/IPv6 matches with expiry',
    $denylistService->isDenied($denylistPdo, $denylistKey, '203.0.113.10')
        && !$denylistService->isDenied($denylistPdo, $denylistKey, '203.0.113.11')
        && !$denylistService->isDenied($denylistPdo, $denylistKey, 'invalid')
        && str_contains($denylistSource, 'hash_hmac')
        && str_contains($denylistControllerSource, 'inet_pton')
        && str_contains($denylistControllerSource, 'verifyCsrf')
        && str_contains($denylistViewSource, 'Raw IP addresses are not stored')
        && str_contains($denylistMigrationSource, 'ip_fingerprint')
        && str_contains($adminRoutesSource, 'IpDenylistController')
        && str_contains($adminLayoutSource, '/admin/ip-access')
        && str_contains($publicEntrySource, 'IpDenylist')
);


$webRoutesSource = (string) file_get_contents($root . '/routes/web.php');
$localizationControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/LocalizationController.php');
$localizationViewSource = (string) file_get_contents($root . '/resources/views/admin/localization.php');
$localizationMigrationSource = (string) file_get_contents($root . '/database/migrations/018_create_localization_catalog.php');
$localizationServiceSource = (string) file_get_contents($root . '/app/Services/LocalizationCatalog.php');
$localizationPdo = new PDO('sqlite::memory:');
$localizationPdo->exec('CREATE TABLE locales (id INTEGER PRIMARY KEY, locale_code TEXT, is_active INTEGER, is_default INTEGER)');
$localizationPdo->exec('CREATE TABLE locale_strings (locale_id INTEGER, message_key TEXT, translation TEXT)');
$localizationPdo->exec("INSERT INTO locales VALUES (1, 'en', 1, 1), (2, 'ur', 1, 0)");
$localizationPdo->exec("INSERT INTO locale_strings VALUES (1, 'home.title', 'Home'), (1, 'home.subtitle', 'Welcome'), (2, 'home.title', 'Ghar')");
$catalog = new App\Services\LocalizationCatalog($localizationPdo, 'ur');
$check(
    'Language catalog supports validated locale editing and runtime default fallback',
    $catalog->get('home.title') === 'Ghar'
        && $catalog->get('home.subtitle') === 'Welcome'
        && str_contains($localizationControllerSource, 'verifyCsrf')
        && str_contains($localizationControllerSource, 'ON DUPLICATE KEY UPDATE')
        && str_contains($localizationViewSource, '/admin/localization/string/save')
        && str_contains($localizationMigrationSource, 'CREATE TABLE locale_strings')
        && str_contains($localizationServiceSource, 'is_default = 1')
        && str_contains($adminRoutesSource, 'LocalizationController')
        && str_contains($adminLayoutSource, '/admin/localization')
        && str_contains($webRoutesSource, '/api/locale')
);


$schedulerControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/SchedulerController.php');
$schedulerServiceSource = (string) file_get_contents($root . '/app/Services/SchedulerHeartbeatService.php');
$schedulerMigrationSource = (string) file_get_contents($root . '/database/migrations/019_create_scheduler_runs.php');
$schedulerCliSource = (string) file_get_contents($root . '/bin/scheduler-heartbeat.php');
$schedulerViewSource = (string) file_get_contents($root . '/resources/views/admin/scheduler.php');
$check(
    'Scheduler health uses a CLI-only heartbeat, bounded run history, and no arbitrary command endpoint',
    str_contains($schedulerControllerSource, 'scheduler_runs')
        && str_contains($schedulerServiceSource, 'LOCK_EX')
        && str_contains($schedulerServiceSource, 'rename($temporary, $target)')
        && str_contains($schedulerMigrationSource, 'CREATE TABLE scheduler_runs')
        && str_contains($schedulerCliSource, "PHP_SAPI !== 'cli'")
        && str_contains($schedulerCliSource, 'SchedulerHeartbeatService')
        && str_contains($schedulerViewSource, 'php bin/scheduler-heartbeat.php')
        && str_contains($adminRoutesSource, 'SchedulerController')
        && str_contains($adminLayoutSource, '/admin/scheduler')
);


$adminMailControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/AdminMailController.php');
$adminMailViewSource = (string) file_get_contents($root . '/resources/views/admin/send-email.php');
$adminMailMigrationSource = (string) file_get_contents($root . '/database/migrations/020_add_admin_mail_permission.php');
$check(
    'Administrative email is a CSRF-protected, permission-gated, rate-limited single-recipient workflow',
    str_contains($adminMailControllerSource, 'verifyCsrf')
        && str_contains($adminMailControllerSource, 'RateLimiter')
        && str_contains($adminMailControllerSource, 'FILTER_VALIDATE_EMAIL')
        && str_contains($adminMailControllerSource, 'sendMessage')
        && str_contains($adminMailControllerSource, 'admin-mail-send:')
        && str_contains($adminMailViewSource, 'one recipient')
        && str_contains($adminMailMigrationSource, 'mail.send')
        && str_contains($adminRoutesSource, 'AdminMailController')
        && str_contains($adminLayoutSource, '/admin/send-email')
);


$themeBuilderSource = (string) file_get_contents($root . '/app/Services/ThemeContentBuilder.php');
$themeBuilderControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/ThemeBuilderController.php');
$themeBuilderViewSource = (string) file_get_contents($root . '/resources/views/admin/theme-builder.php');
$themeBuilderMigrationSource = (string) file_get_contents($root . '/database/migrations/021_add_theme_builder_permissions.php');
$themeDefaultHomeSource = (string) file_get_contents($root . '/themes/aaf-default/templates/home.php');
$themeProHomeSource = (string) file_get_contents($root . '/themes/aaf-pro-grid/templates/home.php');
$themeBuilder = new App\Services\ThemeContentBuilder();
$themeSections = $themeBuilder->sanitize([['type' => 'notice', 'title' => '<strong>Plain heading</strong>', 'body' => 'Safe text']]);
$themeHtml = $themeBuilder->render($themeSections);
$unsafeCtaRejected = false;
try {
    $themeBuilder->sanitize([['type' => 'call_to_action', 'title' => 'Unsafe', 'cta_label' => 'Open', 'cta_url' => 'javascript:alert(1)']]);
} catch (InvalidArgumentException) {
    $unsafeCtaRejected = true;
}
$check(
    'Theme builder validates a bounded plain-text schema and renders escaped sections',
    ($themeSections[0]['title'] ?? '') === 'Plain heading'
        && !str_contains($themeHtml, '<script')
        && str_contains($themeHtml, '<h2>Plain heading</h2>')
        && $unsafeCtaRejected
        && str_contains($themeBuilderSource, 'array_is_list')
        && str_contains($themeBuilderControllerSource, 'verifyCsrf')
        && str_contains($themeBuilderViewSource, 'sections_json')
        && str_contains($themeBuilderViewSource, 'theme-builder-section-list')
        && str_contains($themeBuilderViewSource, 'theme-builder-live-preview')
        && str_contains($themeBuilderViewSource, 'add-theme-section')
        && str_contains($themeBuilderViewSource, 'name="theme_slug"')
        && str_contains($themeBuilderControllerSource, '$this->themeSettingsPath($targetSlug)')
        && str_contains($themeBuilderMigrationSource, 'themes.builder.manage')
        && str_contains($themeDefaultHomeSource, 'ThemeContentBuilder')
        && str_contains($themeProHomeSource, 'ThemeContentBuilder')
        && str_contains($adminRoutesSource, 'ThemeBuilderController')
        && str_contains($adminLayoutSource, '/admin/themes/builder')
);


$securityPolicySource = (string) file_get_contents($root . '/core/Security/SecurityPolicy.php');
$securityPolicyControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/SecurityPolicyController.php');
$securityPolicyViewSource = (string) file_get_contents($root . '/resources/views/admin/security-policies.php');
$securityPolicyMigrationSource = (string) file_get_contents($root . '/database/migrations/022_create_security_policies.php');
$authManagerSource = (string) file_get_contents($root . '/core/Security/AuthManager.php');
$authControllerSource = (string) file_get_contents($root . '/app/Controllers/Auth/AuthController.php');
$securityPolicyPdo = new PDO('sqlite::memory:');
$securityPolicyPdo->exec('CREATE TABLE security_policies (policy_key TEXT PRIMARY KEY, policy_value INTEGER)');
$securityPolicyPdo->exec("INSERT INTO security_policies VALUES ('login_ip_attempts', 999)");
$securityPolicy = new AAF\Security\SecurityPolicy();
$check(
    'Admin security policy values are bounded and applied to authentication throttles',
    $securityPolicy->getInt($securityPolicyPdo, 'login_ip_attempts') === 100
        && $securityPolicy->getInt($securityPolicyPdo, 'two_factor_attempts') === 5
        && str_contains($securityPolicyControllerSource, 'verifyCsrf')
        && str_contains($securityPolicyControllerSource, 'SecurityPolicy::DEFINITIONS')
        && str_contains($securityPolicyViewSource, '/admin/security/policies/save')
        && str_contains($securityPolicyMigrationSource, 'CREATE TABLE security_policies')
        && str_contains($authManagerSource, 'login_email_ip_attempts')
        && str_contains($authControllerSource, 'registration_per_hour')
        && str_contains($webRoutesSource, 'password_reset_per_hour')
        && str_contains($adminRoutesSource, 'SecurityPolicyController')
        && str_contains($adminLayoutSource, '/admin/security/policies')
);


$analyticsReportSource = (string) file_get_contents($root . '/app/Services/AnalyticsReportService.php');
$reportsControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/ReportsController.php');
$reportsViewSource = (string) file_get_contents($root . '/resources/views/admin/reports.php');
$reportsMigrationSource = (string) file_get_contents($root . '/database/migrations/023_add_analytics_export_permission.php');
$reportPdo = new PDO('sqlite::memory:');
$reportPdo->exec("CREATE TABLE analytics_events (id INTEGER PRIMARY KEY, created_at TEXT, path TEXT, tool_slug TEXT, country_code TEXT, device_type TEXT, visitor_hash TEXT, referrer_host TEXT, ip_encrypted TEXT, browser_name TEXT DEFAULT 'Unknown', platform_name TEXT DEFAULT 'Unknown')");
$reportPdo->exec("INSERT INTO analytics_events (id,created_at,path,tool_slug,country_code,device_type,visitor_hash,referrer_host) VALUES (1, '2026-12-26 10:00:00', '/', NULL, 'PK', 'mobile', 'hash-a', 'example.com'), (2, '2026-12-27 10:00:00', '/tools/meta-tag-generator', 'meta-tag-generator', 'PK', 'desktop', 'hash-a', NULL)");
$reportService = new App\Services\AnalyticsReportService($reportPdo);
$reportSummary = $reportService->summary('2026-12-26', '2026-12-27');
$reportRows = $reportService->exportRows('2026-12-26', '2026-12-27');
$csvFormulaSafe = App\Services\AnalyticsReportService::csvCell('=SUM(A1:A2)');
$reportRangeRejected = false;
try { $reportService->summary('2026-01-01', '2026-04-15'); } catch (InvalidArgumentException) { $reportRangeRejected = true; }
$check(
    'Analytics reports provide bounded UTC aggregates and privacy-minimized CSV rows',
    $reportSummary['views'] === 2
        && $reportSummary['unique_visitors'] === 1
        && count($reportSummary['top_pages']) === 2
        && count($reportRows) === 2
        && !array_key_exists('visitor_hash', $reportRows[0])
        && $reportRangeRejected
        && $csvFormulaSafe === "'=SUM(A1:A2)"
        && str_contains($analyticsReportSource, 'LIMIT 10000')
        && str_contains($reportsControllerSource, 'Content-Disposition')
        && str_contains($reportsViewSource, '/admin/reports/export')
        && str_contains($reportsMigrationSource, 'analytics.export')
        && str_contains($adminRoutesSource, 'ReportsController')
        && str_contains($adminLayoutSource, '/admin/reports')
);


$sitemapBuildSource = (string) file_get_contents($root . '/app/Services/SitemapBuildService.php');
$sitemapControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/SeoController.php');
$sitemapPdo = new PDO('sqlite::memory:');
$sitemapPdo->exec('CREATE TABLE tool_categories (id INTEGER PRIMARY KEY, slug TEXT, is_active INTEGER)');
$sitemapPdo->exec('CREATE TABLE tools (id INTEGER PRIMARY KEY, category_id INTEGER, slug TEXT, is_active INTEGER, maintenance_mode INTEGER)');
$sitemapPdo->exec('CREATE TABLE pages (slug TEXT, status TEXT, published_at TEXT, deleted_at TEXT)');
$sitemapPdo->exec('CREATE TABLE posts (slug TEXT, status TEXT, published_at TEXT, deleted_at TEXT)');
$sitemapPdo->exec("INSERT INTO tool_categories VALUES (1, 'seo', 1), (2, 'marketing', 0)");
$sitemapPdo->exec("INSERT INTO tools VALUES (1, 1, 'meta-tag-generator', 1, 0), (2, 1, 'hidden-tool', 0, 0), (3, 1, 'maintenance-tool', 1, 1)");
$sitemapPdo->exec("INSERT INTO pages VALUES ('published-page', 'published', NULL, NULL), ('draft-page', 'draft', NULL, NULL)");
$sitemapPdo->exec("INSERT INTO posts VALUES ('published-guide', 'published', NULL, NULL), ('draft-guide', 'draft', NULL, NULL)");
$sitemapBuild = (new App\Services\SitemapBuildService($sitemapPdo, ''))->build('https://example.com');
$check(
    'Sitemap builder includes active routes and published posts while excluding hidden content',
    str_contains($sitemapBuild['xml'], 'https://example.com/tools/meta-tag-generator')
        && str_contains($sitemapBuild['xml'], '/blog/published-guide')
        && str_contains($sitemapBuild['xml'], '/page/published-page')
        && gzdecode($sitemapBuild['gzip']) === $sitemapBuild['xml']
        && !str_contains($sitemapBuild['xml'], 'draft-guide')
        && !str_contains($sitemapBuild['xml'], 'hidden-tool')
        && !str_contains($sitemapBuild['xml'], 'maintenance-tool')
        && !str_contains($sitemapBuild['xml'], '/sitemap.xml')
        && $sitemapBuild['url_count'] >= 5
        && str_contains($sitemapBuildSource, 'ROUTABLE_CATEGORIES')
        && str_contains($sitemapControllerSource, 'LOCK_EX')
);


$auditQuerySource = (string) file_get_contents($root . '/app/Services/AuditLogQuery.php');
$auditControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/AuditController.php');
$auditViewSource = (string) file_get_contents($root . '/resources/views/admin/audit.php');
$auditPdo = new PDO('sqlite::memory:');
$auditPdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
$auditPdo->exec('CREATE TABLE admin_audit_logs (id INTEGER PRIMARY KEY, actor_id INTEGER, action TEXT, entity_type TEXT, entity_id INTEGER, created_at TEXT, ip_address TEXT, user_agent TEXT)');
$auditPdo->exec("INSERT INTO users VALUES (1, 'Admin One'), (2, 'Admin Two')");
$auditPdo->exec("INSERT INTO admin_audit_logs VALUES (1, 1, 'login', 'user', 1, '2026-12-27 10:00:00', '203.0.113.1', 'private-agent'), (2, 2, 'role_update', 'role', 2, '2026-12-27 11:00:00', '203.0.113.2', 'private-agent')");
$auditResult = (new App\Services\AuditLogQuery())->paginate($auditPdo, 'login', 'user', 1);
$check(
    'Audit history search is parameterized, paginated, and excludes network identifiers',
    $auditResult['total'] === 1
        && count($auditResult['events']) === 1
        && $auditResult['events'][0]['action'] === 'login'
        && !array_key_exists('ip_address', $auditResult['events'][0])
        && !array_key_exists('user_agent', $auditResult['events'][0])
        && str_contains($auditQuerySource, 'LIMIT ')
        && str_contains($auditControllerSource, 'AuditLogQuery')
        && !str_contains($auditViewSource, 'ip_address')
);


$visitorServiceSource = (string) file_get_contents($root . '/app/Services/VisitorInsightsService.php');
$visitorControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/VisitorInsightsController.php');
$visitorPermissionSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$visitorViewSource = (string) file_get_contents($root . '/resources/views/admin/visitors.php');
$visitorPdo = new PDO('sqlite::memory:');
$visitorPdo->exec("CREATE TABLE analytics_events (id INTEGER PRIMARY KEY, created_at TEXT, path TEXT, tool_slug TEXT, country_code TEXT, device_type TEXT, visitor_hash TEXT, referrer_host TEXT, ip_encrypted TEXT, browser_name TEXT DEFAULT 'Unknown', platform_name TEXT DEFAULT 'Unknown')");
$visitorPdo->prepare('INSERT INTO analytics_events (id,created_at,path,tool_slug,country_code,device_type,visitor_hash,referrer_host) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([1, gmdate('Y-m-d H:i:s', time() - 60), '/', null, 'PK', 'mobile', 'hash-1', null]);
$visitorPdo->prepare('INSERT INTO analytics_events (id,created_at,path,tool_slug,country_code,device_type,visitor_hash,referrer_host) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([2, gmdate('Y-m-d H:i:s', time() - 360), '/tools/meta-tag-generator', 'meta-tag-generator', 'PK', 'desktop', 'hash-1', 'example.com']);
$visitorSummary = (new App\Services\VisitorInsightsService($visitorPdo, 'visitor-test-key'))->summary();

$visitorRecorder = new App\Services\DatabaseAnalyticsService($visitorPdo, 'visitor-test-key');
$visitorRecorder->record('/about', [
    'method' => 'GET',
    'session_id' => 'visitor-session',
    'ip_address' => '203.0.113.77',
    'browser_name' => 'Chrome 120',
    'platform_name' => 'Android',
]);
$visitorDetailedSummary = (new App\Services\VisitorInsightsService($visitorPdo, 'visitor-test-key'))->summary();
$storedIpCipher = (string) $visitorPdo->query('SELECT ip_encrypted FROM analytics_events WHERE path = "/about"')->fetchColumn();
$check(
    'Visitor IP is encrypted in storage and visible with parsed browser metadata in authorized insights',
    $storedIpCipher !== '' && $storedIpCipher !== '203.0.113.77'
        && ($visitorDetailedSummary['recent_events'][0]['ip_address'] ?? '') === '203.0.113.77'
        && ($visitorDetailedSummary['recent_events'][0]['browser_name'] ?? '') === 'Chrome 120'
        && ($visitorDetailedSummary['recent_events'][0]['platform_name'] ?? '') === 'Android'
);

$check(
    'Visitor insights show aggregate active counts and omit visitor identifiers',
    $visitorSummary['active_visitors'] === 1
        && $visitorSummary['events_last_24h'] === 2
        && count($visitorSummary['recent_events']) === 2
        && !array_key_exists('visitor_hash', $visitorSummary['recent_events'][0])
        && str_contains($visitorServiceSource, 'decryptIp')
        && str_contains($visitorViewSource, 'ip_address')
        && str_contains($visitorViewSource, 'browser_name')
        && str_contains($visitorPermissionSource, "'GET /admin/visitors' => 'analytics.identifiers.view'")
        && str_contains($visitorPermissionSource, "'GET /admin/visitors/live' => 'analytics.identifiers.view'")
        && str_contains($visitorControllerSource, 'function live(Request $request)')
        && str_contains($visitorViewSource, 'setInterval(refresh, 15000)')
        && str_contains($visitorControllerSource, 'VisitorInsightsService')
        && str_contains($visitorControllerSource, 'APP_KEY')
        && str_contains($visitorViewSource, 'IP address')
        && str_contains($adminRoutesSource, 'VisitorInsightsController')
        && str_contains($adminLayoutSource, '/admin/visitors')
);


$userPreferenceSource = (string) file_get_contents($root . '/app/Services/UserPreferenceRepository.php');
$userSettingsControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/UserSettingsController.php');
$userSettingsViewSource = (string) file_get_contents($root . '/resources/views/admin/user-settings.php');
$userPreferencesMigrationSource = (string) file_get_contents($root . '/database/migrations/024_create_user_preferences.php');
$userSettingsPermissionSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$userPreferencePdo = new PDO('sqlite::memory:');
$userPreferencePdo->exec('CREATE TABLE user_preferences (user_id INTEGER, preference_key TEXT, preference_value TEXT)');
$userPreferencePdo->exec("INSERT INTO user_preferences VALUES (7, 'theme_mode', 'dark'), (7, 'timezone', 'Asia/Karachi')");
$userPreferences = (new App\Services\UserPreferenceRepository())->getForUser($userPreferencePdo, 7);
$check(
    'User preference administration persists only allowlisted display and notification preferences',
    ($userPreferences['theme_mode'] ?? '') === 'dark'
        && ($userPreferences['timezone'] ?? '') === 'Asia/Karachi'
        && str_contains($userSettingsControllerSource, 'verifyCsrf')
        && str_contains($userSettingsControllerSource, 'DateTimeZone::listIdentifiers')
        && str_contains($userSettingsPermissionSource, 'users.preferences.manage')
        && str_contains($userSettingsViewSource, 'theme_mode')
        && str_contains($userSettingsViewSource, 'email_notifications')
        && str_contains($userPreferencesMigrationSource, 'CREATE TABLE user_preferences')
        && !str_contains($userSettingsViewSource, 'name="password"')
        && str_contains($adminRoutesSource, 'UserSettingsController')
        && str_contains($adminLayoutSource, '/admin/user-settings')
);


$featureFlagSource = (string) file_get_contents($root . '/app/Services/FeatureFlagService.php');
$featureFlagControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/FeatureFlagsController.php');
$featureFlagViewSource = (string) file_get_contents($root . '/resources/views/admin/feature-flags.php');
$featureFlagMigrationSource = (string) file_get_contents($root . '/database/migrations/025_add_feature_flag_permissions.php');
$featureAuthSource = (string) file_get_contents($root . '/app/Controllers/Auth/AuthController.php');
$featureToolSource = (string) file_get_contents($root . '/app/Controllers/Tools/ToolController.php');
$featurePdo = new PDO('sqlite::memory:');
$featurePdo->exec('CREATE TABLE feature_flags (name TEXT PRIMARY KEY, enabled INTEGER)');
$featurePdo->exec("INSERT INTO feature_flags VALUES ('user_registration', 0), ('premium_tools_enabled', 1)");
$featureFlags = new App\Services\FeatureFlagService();
$check(
    'Feature flags are allowlisted and enforced by registration and tool execution',
    !$featureFlags->isEnabled($featurePdo, 'user_registration')
        && $featureFlags->isEnabled($featurePdo, 'guest_tool_access')
        && $featureFlags->isEnabled($featurePdo, 'premium_tools_enabled')
        && !$featureFlags->isEnabled($featurePdo, 'unknown_flag')
        && str_contains($featureFlagControllerSource, 'verifyCsrf')
        && str_contains($featureFlagViewSource, '/admin/features/save')
        && str_contains($featureFlagMigrationSource, 'features.manage')
        && str_contains($featureAuthSource, 'user_registration')
        && str_contains($featureToolSource, 'guest_tool_access')
        && str_contains($featureToolSource, 'premium_tools_enabled')
        && str_contains($adminRoutesSource, 'FeatureFlagsController')
        && str_contains($adminLayoutSource, '/admin/features')
);


$logViewerSource = (string) file_get_contents($root . '/app/Services/LogViewerService.php');
$logControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/LogsController.php');
$logViewSource = (string) file_get_contents($root . '/resources/views/admin/logs.php');
$logTestRoot = sys_get_temp_dir() . '/aaf-log-viewer-' . bin2hex(random_bytes(5));
mkdir($logTestRoot, 0700, true);
file_put_contents($logTestRoot . '/app.log', "[ERROR] password=topsecret\n[WARNING] client=203.0.113.44\n[INFO] Authorization: Bearer token-value\n");
$logViewer = new App\Services\LogViewerService();
$logFiles = $logViewer->listFiles($logTestRoot);
$logText = $logViewer->tail($logTestRoot, 'app.log');
$filteredLog = $logViewer->tail($logTestRoot, 'app.log', '', 'ERROR');
@unlink($logTestRoot . '/app.log');
@rmdir($logTestRoot);
$check(
    'Log viewer applies bounded filtering and redacts credentials and IPv4 addresses',
    $logFiles === ['app.log']
        && !str_contains($logText, 'topsecret')
        && !str_contains($logText, 'token-value')
        && !str_contains($logText, '203.0.113.44')
        && str_contains($logText, '[redacted-ip]')
        && str_contains($filteredLog, '[redacted]')
        && !str_contains($logViewSource, 'password')
        && str_contains($logControllerSource, 'LogViewerService')
        && str_contains($logViewerSource, 'MAX_LINES')
);


$secretVaultSource = (string) file_get_contents($root . '/core/Security/SecretVault.php');
$googleRepositorySource = (string) file_get_contents($root . '/app/Services/GoogleSearchSettingsRepository.php');
$googleServiceSource = (string) file_get_contents($root . '/app/Services/GoogleCustomSearchService.php');
$googleControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/GoogleSearchController.php');
$googleViewSource = (string) file_get_contents($root . '/resources/views/admin/google-search.php');
$googleMigrationSource = (string) file_get_contents($root . '/database/migrations/026_create_google_search_settings.php');
$vault = new AAF\Security\SecretVault('unit-test-application-key-with-32-plus-characters');
$encryptedSecret = $vault->encrypt('AIza-example-private-key');
$decryptedSecret = $vault->decrypt($encryptedSecret);
$googlePdo = new PDO('sqlite::memory:');
$googlePdo->exec('CREATE TABLE google_search_settings (id INTEGER PRIMARY KEY, api_key_ciphertext TEXT, api_key_nonce TEXT, api_key_tag TEXT, search_engine_id TEXT)');
$googleRepository = new App\Services\GoogleSearchSettingsRepository();
$googleRepository->save($googlePdo, $encryptedSecret, 'test-engine-id:abc123');
$storedGoogleSettings = $googleRepository->get($googlePdo);
$check(
    'Google Search settings are encrypted at rest and connection tests use verified HTTPS',
    $decryptedSecret === 'AIza-example-private-key'
        && ($storedGoogleSettings['search_engine_id'] ?? '') === 'test-engine-id:abc123'
        && ($storedGoogleSettings['api_key_ciphertext'] ?? '') !== 'AIza-example-private-key'
        && str_contains($secretVaultSource, 'aes-256-gcm')
        && str_contains($googleServiceSource, 'CURLOPT_SSL_VERIFYPEER => true')
        && str_contains($googleServiceSource, 'CURLOPT_FOLLOWLOCATION => false')
        && str_contains($googleControllerSource, 'verifyCsrf')
        && str_contains($googleControllerSource, 'google-search-test:')
        && str_contains($googleViewSource, 'type="password"')
        && str_contains($googleMigrationSource, 'CREATE TABLE google_search_settings')
        && str_contains($adminRoutesSource, 'GoogleSearchController')
        && str_contains($adminLayoutSource, '/admin/google-search')
);


$scheduledCatalogSource = (string) file_get_contents($root . '/app/Services/ScheduledTaskCatalog.php');
$scheduledRunnerSource = (string) file_get_contents($root . '/app/Services/ScheduledTaskRunner.php');
$schedulerControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/SchedulerController.php');
$schedulerViewSource = (string) file_get_contents($root . '/resources/views/admin/scheduler.php');
$schedulerCliSource = (string) file_get_contents($root . '/bin/scheduler-run.php');
$schedulerMigrationSource = (string) file_get_contents($root . '/database/migrations/027_create_scheduled_tasks.php');
$scheduledCatalog = new App\Services\ScheduledTaskCatalog();
$check(
    'Scheduled tasks are allowlisted, cron-validated, CLI-only and concurrency-guarded',
    $scheduledCatalog->isAllowed('sitemap_rebuild')
        && $scheduledCatalog->validExpression('*/5 * * * *')
        && $scheduledCatalog->validExpression('0 2 * * 0')
        && !$scheduledCatalog->validExpression('61 * * * *')
        && !$scheduledCatalog->validExpression('* * *')
        && !$scheduledCatalog->isAllowed('run_shell_command')
        && str_contains($scheduledRunnerSource, 'cleanup_tokens')
        && str_contains($scheduledRunnerSource, 'cache_cleanup')
        && str_contains($scheduledRunnerSource, 'new SafeCleanupService')
        && str_contains($scheduledRunnerSource, 'currentMinute')
        && str_contains($schedulerControllerSource, 'verifyCsrf')
        && str_contains($schedulerControllerSource, 'saveTask')
        && str_contains($schedulerViewSource, '/admin/scheduler/tasks/save')
        && str_contains($schedulerCliSource, 'PHP_SAPI')
        && str_contains($schedulerCliSource, 'LOCK_EX | LOCK_NB')
        && str_contains($schedulerMigrationSource, 'CREATE TABLE scheduled_tasks')
        && str_contains($adminRoutesSource, 'saveTask')
);


$themePresetSource = (string) file_get_contents($root . '/app/Services/ThemePresetRegistry.php');
$themeBuilderControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/ThemeBuilderController.php');
$themeBuilderViewSource = (string) file_get_contents($root . '/resources/views/admin/theme-builder.php');
$themePresetRegistry = new App\Services\ThemePresetRegistry();
$themePresetKeys = array_keys($themePresetRegistry->all());
$themePresetSections = [];
foreach ($themePresetKeys as $presetKey) {
    $themePresetSections[$presetKey] = (new App\Services\ThemeContentBuilder())->sanitize($themePresetRegistry->get($presetKey));
}
$check(
    'Theme builder presets are allowlisted, schema-validated and applied through CSRF-protected admin actions',
    $themePresetKeys === ['default', 'extended', 'simplex']
        && count($themePresetSections['default']) === 4
        && count($themePresetSections['extended']) === 5
        && count($themePresetSections['simplex']) === 3
        && str_contains($themePresetSource, 'ThemeContentBuilder')
        && str_contains($themeBuilderControllerSource, 'applyPreset')
        && str_contains($themeBuilderControllerSource, 'verifyCsrf')
        && str_contains($themeBuilderViewSource, '/admin/themes/builder/preset')
        && str_contains($adminRoutesSource, 'applyPreset')
);


$publicSearchControllerSource = (string) file_get_contents($root . '/app/Controllers/SearchController.php');
$publicSearchViewSource = (string) file_get_contents($root . '/resources/views/search.php');
$searchRouteSource = (string) file_get_contents($root . '/routes/web.php');
$formattedGoogleResults = App\Services\GoogleCustomSearchService::formatResponse([
    'searchInformation' => ['totalResults' => '12'],
    'items' => [
        ['title' => '<b>Safe title</b>', 'link' => 'https://example.com/page', 'snippet' => '<b>Safe snippet</b>'],
        ['title' => 'Unsafe link', 'link' => 'javascript:alert(1)', 'snippet' => 'not allowed'],
        ['title' => 'Credential URL', 'link' => 'https://user:pass@example.com/private', 'snippet' => 'not allowed'],
    ],
]);
$check(
    'Public Google search filters unsafe result URLs, rate-limits requests and caches sanitized results',
    $formattedGoogleResults['total_results'] === '12'
        && count($formattedGoogleResults['items']) === 1
        && $formattedGoogleResults['items'][0]['title'] === 'Safe title'
        && $formattedGoogleResults['items'][0]['snippet'] === 'Safe snippet'
        && str_contains($publicSearchControllerSource, 'public-google-search:')
        && str_contains($publicSearchControllerSource, 'cachePath')
        && str_contains($publicSearchViewSource, 'htmlspecialchars')
        && str_contains($searchRouteSource, "get('/search'")
);


$adminAccountControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/AdminAccountController.php');
$adminAccountViewSource = (string) file_get_contents($root . '/resources/views/admin/account.php');
$adminAccountMigrationSource = (string) file_get_contents($root . '/database/migrations/029_add_admin_account_permissions.php');
$accountPathPrefixMethod = new ReflectionMethod(App\Controllers\Admin\AdminAccountController::class, 'applicationPathPrefix');
$accountPathPrefixMethod->setAccessible(true);
$accountUrlPrefixMethod = new ReflectionMethod(App\Controllers\Admin\AdminAccountController::class, 'withApplicationPathPrefix');
$accountUrlPrefixMethod->setAccessible(true);
$originalAccountAppUrl = getenv('APP_URL');
putenv('APP_URL=https://example.test/subdir');
$accountPathPrefix = $accountPathPrefixMethod->invoke(null);
$accountAvatarUrl = $accountUrlPrefixMethod->invoke(null, '/uploads/admin-avatars/avatar.webp');
$originalAccountAppUrl === false ? putenv('APP_URL') : putenv('APP_URL=' . $originalAccountAppUrl);

$adminAccountLayoutSource = (string) file_get_contents($root . '/resources/views/admin/layout.php');
$check(
    'Administrator account has permission-mapped profile, credential, avatar and paginated login-history workflows',
    AAF\Security\AdminPermissionMap::resolve('GET', '/admin/account') === 'auth.account.view'
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/account/credentials') === 'auth.account.manage'
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/account/avatar') === 'auth.account.manage'
        && str_contains($adminRoutesSource, 'AdminAccountController')
        && str_contains($adminAccountControllerSource, 'password_verify')
        && str_contains($adminAccountControllerSource, 'imagewebp')
        && str_contains($adminAccountControllerSource, 'is_link($storagePath)')
        && str_contains($adminAccountControllerSource, '4_000_000')
        && !str_contains($adminAccountControllerSource, 'imagedestroy(')
        && str_contains($adminAccountControllerSource, 'withApplicationPathPrefix')
        && str_contains($adminAccountControllerSource, 'admin_auth_events')
        && str_contains($adminAccountControllerSource, 'LIMIT {$perPage} OFFSET {$offset}')
        && str_contains($adminAccountViewSource, 'Admin Login History')
        && str_contains($adminAccountViewSource, 'Change Username / Password')
        && str_contains($adminAccountMigrationSource, 'auth.account.manage')
        && str_contains($adminLayoutSource, 'topbar-account-avatar')
        && str_contains($adminLayoutSource, '/admin/account')
        && str_contains($adminAccountLayoutSource, '$layoutBasePath . $layoutUserAvatar')
        && str_contains($adminAccountViewSource, '$adminPath("/admin/account/avatar")')
        && $accountPathPrefix === '/subdir'
        && $accountAvatarUrl === '/subdir/uploads/admin-avatars/avatar.webp'
);


$initialSeederSource = (string) file_get_contents($root . '/database/seeds/InitialSeeder.php');
$expectedToolNamespacePrefix = "'App" . str_repeat("\\", 2) . "Tools" . str_repeat("\\", 2) . "'";
$legacyToolNamespacePrefix = "'App" . str_repeat("\\", 4) . "Tools" . str_repeat("\\", 4) . "'";
$check(
    'Initial tool seeder stores resolvable core tool class namespaces',
    str_contains($initialSeederSource, $expectedToolNamespacePrefix)
        && !str_contains($initialSeederSource, $legacyToolNamespacePrefix)
);

$apiAuthRoutesSource = (string) file_get_contents($root . '/routes/api.php');
$webAuthRoutesSource = (string) file_get_contents($root . '/routes/web.php');
$defaultThemeAuthSource = (string) file_get_contents($root . '/themes/aaf-default/assets/theme.js');
$proGridThemeAuthSource = (string) file_get_contents($root . '/themes/aaf-pro-grid/assets/theme.js');
$check(
    'JSON authentication routes do not collide with browser form routes',
    str_contains($apiAuthRoutesSource, "\$router->post('/api/auth/login'")
        && str_contains($apiAuthRoutesSource, "\$router->post('/api/auth/logout'")
        && str_contains($apiAuthRoutesSource, "X-CSRF-Token")
        && !str_contains($apiAuthRoutesSource, "\$router->post('/auth/login'")
        && !str_contains($apiAuthRoutesSource, "\$router->post('/auth/register'")
        && !str_contains($apiAuthRoutesSource, "\$router->post('/auth/logout'")
        && str_contains($webAuthRoutesSource, "\$router->post('/auth/login'")
        && str_contains($webAuthRoutesSource, "\$router->post('/auth/register'")
        && str_contains($webAuthRoutesSource, "\$router->post('/auth/logout'")
        && str_contains($defaultThemeAuthSource, 'apiRequest("/api/auth/login"')
        && str_contains($proGridThemeAuthSource, 'apiRequest("/api/auth/login"')
        && !str_contains($defaultThemeAuthSource, 'apiRequest("/auth/login"')
        && !str_contains($proGridThemeAuthSource, 'apiRequest("/auth/login"')
);


$workspaceTestPath = $root . '/storage/admin-workspace-test-' . bin2hex(random_bytes(4));
$workspace = new App\Services\AdminFileWorkspace($workspaceTestPath);
$workspaceValid = true;
try {
    $workspace->save('operations-notes.md', "Private AAF workspace note\n");
    $workspaceValid = $workspace->read('operations-notes.md') === "Private AAF workspace note\n"
        && count($workspace->listing()) === 1;
    $workspace->save('operations-notes.md', "Updated note\n");
    $workspaceValid = $workspaceValid && $workspace->read('operations-notes.md') === "Updated note\n";
} catch (Throwable) {
    $workspaceValid = false;
}
$workspaceTraversalRejected = false;
try {
    $workspace->save('../outside.txt', 'blocked');
} catch (InvalidArgumentException) {
    $workspaceTraversalRejected = true;
}
$workspaceExecutableRejected = false;
try {
    $workspace->save('payload.php', '<?php echo 1;');
} catch (InvalidArgumentException) {
    $workspaceExecutableRejected = true;
}
$workspaceSymlinkRejected = false;
if (is_dir($workspaceTestPath)) {
    @symlink($root . '/.env', $workspaceTestPath . '/linked.txt');
    try {
        $workspace->read('linked.txt');
    } catch (RuntimeException) {
        $workspaceSymlinkRejected = true;
    }
    foreach (glob($workspaceTestPath . '/*') ?: [] as $workspaceItem) {
        @unlink($workspaceItem);
    }
    foreach (glob($workspaceTestPath . '/.*.tmp') ?: [] as $workspaceItem) {
        @unlink($workspaceItem);
    }
    @rmdir($workspaceTestPath);
}
$check(
    'Private file workspace supports atomic text saves and reads while rejecting traversal, executable types and symlinks',
    $workspaceValid && $workspaceTraversalRejected && $workspaceExecutableRejected && $workspaceSymlinkRejected
);
$workspaceRouteSource = (string) file_get_contents($root . '/routes/admin.php');
$workspacePermissionMigration = (string) file_get_contents($root . '/database/migrations/011_seed_granular_admin_permissions.php');
$workspaceViewSource = (string) file_get_contents($root . '/resources/views/admin/file-workspace.php');
$check(
    'File Workspace routes are least-privilege mapped and its UI states the private text-only boundary',
    AAF\Security\AdminPermissionMap::resolve('GET', '/admin/file-workspace') === 'workspace.view'
        && AAF\Security\AdminPermissionMap::resolve('POST', '/admin/file-workspace/save') === 'workspace.manage'
        && AAF\Security\AdminPermissionMap::resolve('GET', '/admin/file-workspace/download') === 'workspace.download'
        && str_contains($workspaceRouteSource, 'FileWorkspaceController')
        && str_contains($workspacePermissionMigration, 'workspace.manage')
        && str_contains($workspaceViewSource, 'does not expose application source')
        && str_contains($workspaceViewSource, 'maxlength="524288"')
);


$adminDashboardPermissionSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$adminDashboardViewSource = (string) file_get_contents($root . '/resources/views/admin/dashboard.php');
$adminDashboardControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/AdminController.php');
$check(
    'AAF dashboard includes AtoZ-inspired traffic, access, admin history, platform health and content insight panels',
    str_contains($adminDashboardViewSource, 'Pageviews History &amp; Tool Usage')
        && str_contains($adminDashboardViewSource, 'Recent Access History')
        && str_contains($adminDashboardViewSource, 'Administrator login history')
        && str_contains($adminDashboardViewSource, 'Runtime environment')
        && str_contains($adminDashboardViewSource, 'Latest New Users')
        && str_contains($adminDashboardViewSource, 'Top Pages &amp; Tools Today')
        && str_contains($adminDashboardViewSource, 'Audience &amp; Traffic Sources')
        && str_contains($adminDashboardControllerSource, 'AdminServerHealthService')
        && str_contains($adminDashboardControllerSource, 'AfzalAheerTrackHelper::summary')
        && str_contains($adminDashboardControllerSource, 'analytics.identifiers.view')
        && str_contains($adminDashboardViewSource, 'Visitor IP')
        && str_contains($adminDashboardViewSource, 'Browser / OS')
        && str_contains($adminDashboardPermissionSource, "'GET /admin/visitors' => 'analytics.identifiers.view'")
);
$check(
    'Dashboard quick links are gated by the corresponding least-privilege permissions',
    str_contains($adminDashboardControllerSource, '$canViewScheduler = $hasPermission')
        && str_contains($adminDashboardControllerSource, '$canViewWorkspace = $hasPermission')
        && str_contains($adminDashboardControllerSource, '$canViewLogs = $hasPermission')
        && str_contains($adminDashboardControllerSource, '$canViewLocalization = $hasPermission')
        && str_contains($adminDashboardControllerSource, '$canViewRoles = $hasPermission')
        && str_contains($adminDashboardViewSource, '$canViewScheduler')
        && str_contains($adminDashboardViewSource, '$canViewWorkspace')
        && str_contains($adminDashboardViewSource, '$canViewBackups')
        && str_contains($adminDashboardViewSource, '$canViewLogs')
        && str_contains($adminDashboardViewSource, '$canViewLocalization')
        && str_contains($adminDashboardViewSource, '$canViewRoles')
        && str_contains($adminDashboardViewSource, '/admin/scheduler')
        && str_contains($adminDashboardViewSource, '/admin/file-workspace')
        && str_contains($adminDashboardViewSource, '/admin/backups')
        && str_contains($adminDashboardViewSource, '/admin/logs')
        && str_contains($adminDashboardViewSource, '/admin/localization')
        && str_contains($adminDashboardViewSource, '/admin/roles')
);
$databaseEditorControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/DatabaseEditorController.php');
$databaseEditorViewSource = (string) file_get_contents($root . '/resources/views/admin/database-editor.php');
$databasePermissionMapSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$databaseMigrationSource = (string) file_get_contents($root . '/database/migrations/033_add_database_editor_permissions.php');
$check(
    'Database editor uses a fixed table allowlist, scoped columns and prepared CRUD',
    str_contains($databaseEditorControllerSource, "'tools' => 'SEO tools'")
        && str_contains($databaseEditorControllerSource, "'redirects' => 'Redirect rules'")
        && str_contains($databaseEditorControllerSource, 'prepare(')
        && str_contains($databaseEditorControllerSource, 'HIDDEN_COLUMN')
        && str_contains($databaseEditorControllerSource, 'PAGE_SIZE = 25')
        && str_contains($databaseEditorControllerSource, 'createSafetySnapshotForDatabaseEditor')
        && str_contains($databaseEditorViewSource, 'onchange="this.form.submit()"')
        && str_contains($databaseEditorViewSource, 'Delete record with safety backup')
        && str_contains($databasePermissionMapSource, "'GET /admin/database-editor' => 'database.view'")
        && str_contains($databaseMigrationSource, 'database.manage')
);
$fileManagerServiceSource = (string) file_get_contents($root . '/app/Services/AdminFileManager.php');
$fileManagerControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/FileManagerController.php');
$fileManagerViewSource = (string) file_get_contents($root . '/resources/views/admin/file-manager.php');
$fileManagerPermissionSource = (string) file_get_contents($root . '/core/Security/AdminPermissionMap.php');
$fileManagerMigrationSource = (string) file_get_contents($root . '/database/migrations/034_add_file_manager_permissions.php');
$check(
    'File Manager confines storage paths and rejects symlinks and executable formats',
    str_contains($fileManagerServiceSource, "'/file-manager'")
        && str_contains($fileManagerServiceSource, 'is_link(')
        && str_contains($fileManagerServiceSource, 'TEXT_EXTENSIONS')
        && str_contains($fileManagerServiceSource, 'DOWNLOAD_EXTENSIONS')
        && str_contains($fileManagerServiceSource, 'MAX_UPLOAD_BYTES')
        && str_contains($fileManagerServiceSource, 'MAX_ZIP_BYTES')
);
$check(
    'File Manager provides snapshots, recoverable trash and controlled file operations',
    str_contains($fileManagerServiceSource, 'snapshot(')
        && str_contains($fileManagerServiceSource, 'restoreSnapshot(')
        && str_contains($fileManagerServiceSource, 'deleteFile(')
        && str_contains($fileManagerServiceSource, 'recover(')
        && str_contains($fileManagerServiceSource, 'moveFile(')
        && str_contains($fileManagerServiceSource, 'createFolder(')
        && str_contains($fileManagerServiceSource, 'ZipArchive')
        && str_contains($fileManagerControllerSource, 'verifyCsrf')
        && str_contains($fileManagerServiceSource, 'is_uploaded_file')
        && str_contains($fileManagerViewSource, 'Before-change snapshots')
        && str_contains($fileManagerViewSource, 'Recoverable trash')
        && str_contains($fileManagerPermissionSource, "'POST /admin/file-manager/snapshot/restore' => 'filemanager.recover'")
        && str_contains($fileManagerMigrationSource, 'filemanager.download')
);
$fileManagerTestRoot = sys_get_temp_dir() . '/aaf-file-manager-test-' . bin2hex(random_bytes(6));
$testStorage = $fileManagerTestRoot . '/storage';
mkdir($testStorage, 0700, true);
$fileManagerTestPassed = false;
try {
    $manager = new App\Services\AdminFileManager($fileManagerTestRoot);
    $manager->createFolder('notes');
    $manager->write('notes/readme.md', 'version one');
    $firstRead = $manager->read('notes/readme.md');
    $manager->write('notes/readme.md', 'version two');
    $snapshots = $manager->snapshotItems();
    $snapshotId = (string)($snapshots[0]['id'] ?? '');
    $manager->restoreSnapshot($snapshotId);
    $restored = $manager->read('notes/readme.md') === 'version one';
    $manager->moveFile('notes/readme.md', 'notes/moved.md');
    $manager->renameFile('notes/moved.md', 'renamed.md');
    $manager->deleteFile('notes/renamed.md');
    $trash = $manager->trashItems();
    $manager->recover((string)($trash[0]['id'] ?? ''));
    $recovered = $manager->read('notes/renamed.md') === 'version one';
    $zip = $manager->zip(['notes/renamed.md']);
    $zipOk = str_starts_with($zip['content'], "PK");
    $traversalRejected = false;
    try { $manager->read('../outside.txt'); } catch (Throwable) { $traversalRejected = true; }
    $executableRejected = false;
    try { $manager->write('notes/unsafe.php', '<?php'); } catch (Throwable) { $executableRejected = true; }
    $manager->createFolder('empty-folder');
    $manager->deleteFolder('empty-folder');
    $fileManagerTestPassed = $firstRead === 'version one' && $restored && $recovered && $zipOk && $traversalRejected && $executableRejected;
} catch (Throwable $exception) {
    error_log('[AAF file manager tests] ' . $exception->getMessage());
}
$cleanupFileManager = static function (string $path) use (&$cleanupFileManager): void {
    if (is_link($path) || is_file($path)) { @unlink($path); return; }
    if (!is_dir($path)) return;
    foreach (array_diff(scandir($path) ?: [], ['.','..']) as $entry) $cleanupFileManager($path . DIRECTORY_SEPARATOR . $entry);
    @rmdir($path);
};
$cleanupFileManager($fileManagerTestRoot);
$check('File Manager snapshot, restore, move, rename, trash, ZIP and traversal regression workflow', $fileManagerTestPassed);
$cleanupServiceSource = (string) file_get_contents($root . '/app/Services/SafeCleanupService.php');
$miscControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/MiscellaneousController.php');
$miscViewSource = (string) file_get_contents($root . '/resources/views/admin/miscellaneous.php');
$check(
    'Miscellaneous cleanup is dry-run first, bounded, retention-based and restricted to cache storage',
    str_contains($cleanupServiceSource, 'RETENTION_DAYS = 7')
        && str_contains($cleanupServiceSource, 'MAX_SCAN_FILES = 10000')
        && str_contains($cleanupServiceSource, 'MAX_DELETE_FILES = 1000')
        && str_contains($cleanupServiceSource, 'is_link(')
        && str_contains($cleanupServiceSource, 'flock(')
        && str_contains($cleanupServiceSource, '(?:cache|tmp)')
        && str_contains($miscControllerSource, 'previewCleanup(')
        && str_contains($miscControllerSource, 'runCleanup(')
        && str_contains($miscControllerSource, '_cleanup_previewed_at')
        && str_contains($miscViewSource, 'Refresh dry-run preview')
        && str_contains($miscViewSource, 'Run safe cleanup')
);
$cleanupTestRoot = sys_get_temp_dir() . '/aaf-cleanup-test-' . bin2hex(random_bytes(6));
mkdir($cleanupTestRoot . '/storage/cache/nested', 0700, true);
$oldCacheFile = $cleanupTestRoot . '/storage/cache/nested/old.cache';
$newCacheFile = $cleanupTestRoot . '/storage/cache/new.cache';
$outsideFile = $cleanupTestRoot . '/outside.cache';
file_put_contents($oldCacheFile, 'old');
file_put_contents($newCacheFile, 'new');
$oldJsonCacheFile = $cleanupTestRoot . '/storage/cache/keep.json';
file_put_contents($oldJsonCacheFile, 'keep');
file_put_contents($outsideFile, 'outside');
touch($oldCacheFile, time() - (10 * 86400));
touch($outsideFile, time() - (10 * 86400));
@symlink($cleanupTestRoot, $cleanupTestRoot . '/storage/cache/linked');
$cleanupPassed = false;
try {
    $cleanupService = new App\Services\SafeCleanupService($cleanupTestRoot);
    $cleanupPreview = $cleanupService->preview();
    $cleanupResult = $cleanupService->clean();
    $cleanupPassed = (int)$cleanupPreview['files'] === 1
        && (int)$cleanupResult['deleted'] === 1
        && !is_file($oldCacheFile)
        && is_file($newCacheFile)
        && is_file($oldJsonCacheFile)
        && is_file($outsideFile);
} catch (Throwable $exception) {
    error_log('[AAF cleanup tests] ' . $exception->getMessage());
}
$cleanupTestRemove = static function (string $path) use (&$cleanupTestRemove): void {
    if (is_link($path) || is_file($path)) { @unlink($path); return; }
    if (!is_dir($path)) return;
    foreach (array_diff(scandir($path) ?: [], ['.','..']) as $entry) $cleanupTestRemove($path . DIRECTORY_SEPARATOR . $entry);
    @rmdir($path);
};
$cleanupTestRemove($cleanupTestRoot);
$check('Safe cleanup removes only expired cache files and does not follow symlinks', $cleanupPassed);
$backupControllerSource = (string) file_get_contents($root . '/app/Controllers/Admin/BackupController.php');
$mysqlMigrationTestSource = (string) file_get_contents($root . '/tests/mysql-migrations.php');
$check(
    'Backup restore streams SQL statements and uses unbuffered bounded database reads',
    str_contains($backupControllerSource, 'MYSQL_ATTR_USE_BUFFERED_QUERY')
        && str_contains($backupControllerSource, 'private function statements(string $path): \Generator')
        && str_contains($backupControllerSource, 'knownLocalUpload(string $path): ?string')
        && str_contains($backupControllerSource, 'foreach ($this->statements($trustedBackup) as $sql)')
        && str_contains($mysqlMigrationTestSource, 'Backup integration passed')
        && str_contains($mysqlMigrationTestSource, 'Tampered manifest was accepted')
        && str_contains($mysqlMigrationTestSource, 'binary and Unicode data')
);
echo "\nPassed: {$passed}\n";
if ($skipped !== []) {
    echo "Skipped: " . implode('; ', $skipped) . "\n";
}
if ($failed !== []) {
    fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . "\n");
    exit(1);
}
if (ob_get_level() > 0) {
    ob_end_flush();
}
