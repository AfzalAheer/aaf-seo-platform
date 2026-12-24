<?php

declare(strict_types=1);

function vendorEnv(string $key, string $default = ''): string { return (string) (getenv($key) ?: $default); }
function vendorDb(): PDO {
    $dsn = vendorEnv('VENDOR_DB_DSN');
    if ($dsn === '') throw new RuntimeException('Vendor database is not configured.');
    return new PDO($dsn, vendorEnv('VENDOR_DB_USER'), vendorEnv('VENDOR_DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
function vendorH(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function vendorAdminLoginAllowed(?PDO $pdo): bool {
    $key = vendorEnv('AAF_LICENSE_HASH_KEY');
    if (!$pdo instanceof PDO || strlen($key) < 32) return false;
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $bucket = hash_hmac('sha256', 'vendor-admin-login|' . $ip, $key);
    $pdo->prepare('INSERT INTO vendor_rate_limits (bucket_key,window_start,hits) VALUES (?,FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(UTC_TIMESTAMP())/900)*900),0) ON DUPLICATE KEY UPDATE hits=IF(window_start<VALUES(window_start),0,hits),window_start=GREATEST(window_start,VALUES(window_start))')->execute([$bucket]);
    $stmt=$pdo->prepare('SELECT hits FROM vendor_rate_limits WHERE bucket_key=?');
    $stmt->execute([$bucket]);
    return (int)$stmt->fetchColumn() < 10;
}

$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
session_name('AAF_VENDOR_ADMIN');
session_set_cookie_params(['lifetime'=>0,'path'=>'/admin','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Strict']);
ini_set('session.use_strict_mode', '1');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Content-Type: text/html; charset=utf-8');

$adminHash = vendorEnv('AAF_VENDOR_ADMIN_PASSWORD_HASH');
$loggedIn = !empty($_SESSION['vendor_admin']);
$error = '';
$notice = '';
$pdo = null;
try { $pdo = vendorDb(); } catch (Throwable $e) { $error = $e->getMessage(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf'] ?? '');
    if ($csrf === '' || !hash_equals((string) $_SESSION['csrf'], $csrf)) {
        http_response_code(419);
        $error = 'Security token expired. Reload and try again.';
    } elseif (($_POST['action'] ?? '') === 'login') {
        $password = (string) ($_POST['password'] ?? '');
        if (!vendorAdminLoginAllowed($pdo)) {
            usleep(300000);
            $error = 'Too many login attempts. Try again later.';
        } elseif ($adminHash !== '' && password_verify($password, $adminHash)) {
            session_regenerate_id(true);
            $_SESSION['vendor_admin'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $loggedIn = true;
        } else {
            if ($pdo instanceof PDO) {
                $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                $key = vendorEnv('AAF_LICENSE_HASH_KEY');
                if (strlen($key) >= 32) {
                    $bucket = hash_hmac('sha256', 'vendor-admin-login|' . $ip, $key);
                    $pdo->prepare('UPDATE vendor_rate_limits SET hits=hits+1 WHERE bucket_key=?')->execute([$bucket]);
                }
            }
            usleep(400000);
            $error = 'Invalid administrator credentials.';
        }
    } elseif (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: /admin');
        exit;
    } elseif ($loggedIn && $pdo instanceof PDO) {
        try {
            if (($_POST['action'] ?? '') === 'revoke') {
                $licenseId = (string) ($_POST['license_id'] ?? '');
                if (!preg_match('/^[a-f0-9]{32}$/', $licenseId)) throw new InvalidArgumentException('Invalid license ID.');
                $stmt = $pdo->prepare('UPDATE vendor_licenses SET revoked_at=UTC_TIMESTAMP(), revoke_reason=? WHERE license_id=? AND revoked_at IS NULL');
                $stmt->execute([substr(trim((string) ($_POST['reason'] ?? 'Revoked by vendor administrator')),0,500),$licenseId]);
                $notice = $stmt->rowCount() ? 'License revoked.' : 'License was already inactive.';
            } elseif (($_POST['action'] ?? '') === 'transfer') {
                $licenseId = (string) ($_POST['license_id'] ?? '');
                $installation = strtolower((string) ($_POST['installation_id'] ?? ''));
                $domain = strtolower(trim((string) ($_POST['domain'] ?? '')));
                if (!preg_match('/^[a-f0-9]{32}$/',$licenseId) || !preg_match('/^[a-f0-9]{32}$/',$installation)
                    || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',$domain)) {
                    throw new InvalidArgumentException('Provide a valid license, installation UUID, and public domain.');
                }
                $pdo->beginTransaction();
                $stmt=$pdo->prepare('SELECT id FROM vendor_licenses WHERE license_id=? AND revoked_at IS NULL FOR UPDATE');
                $stmt->execute([$licenseId]);
                $row=$stmt->fetch();
                if (!$row) throw new RuntimeException('Active license not found.');
                $stmt=$pdo->prepare('UPDATE vendor_licenses SET installation_id=?,domain=?,last_verified_at=UTC_TIMESTAMP() WHERE id=?');
                $stmt->execute([$installation,$domain,$row['id']]);
                $pdo->commit();
                $notice='License binding transferred. The previous installation will fail its next heartbeat.';
            } elseif (($_POST['action'] ?? '') === 'publish') {
                $version=trim((string)($_POST['version']??''));
                $channel=(string)($_POST['channel']??'stable');
                $url=trim((string)($_POST['package_url']??''));
                $sha=strtolower(trim((string)($_POST['sha256']??'')));
                if (!preg_match('/^[0-9]+\.[0-9]+\.[0-9]+(?:[-+][A-Za-z0-9.-]+)?$/',$version)
                    || !in_array($channel,['stable','beta'],true) || !filter_var($url,FILTER_VALIDATE_URL)
                    || strtolower((string)parse_url($url,PHP_URL_SCHEME))!=='https' || !preg_match('/^[a-f0-9]{64}$/',$sha)) {
                    throw new InvalidArgumentException('Version, channel, HTTPS URL and SHA-256 are required.');
                }
                $secret=base64_decode(vendorEnv('AAF_LICENSE_SIGNING_SECRET'),true);
                if ($secret===false || strlen($secret)!==SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) throw new RuntimeException('Vendor signing key is not configured.');
                $manifest=['product_id'=>vendorEnv('AAF_PRODUCT_ID','aaf-seo-platform'),'version'=>$version,'channel'=>$channel,'package_url'=>$url,'sha256'=>$sha,'published_at'=>gmdate(DATE_ATOM),'min_php'=>'8.2','notes'=>substr((string)($_POST['notes']??''),0,5000)];
                $json=json_encode($manifest,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
                $signature=base64_encode(sodium_crypto_sign_detached($json,$secret));
                $stmt=$pdo->prepare('INSERT INTO vendor_releases(product_id,version,channel,manifest_json,signature,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())');
                $stmt->execute([$manifest['product_id'],$version,$channel,$json,$signature]);
                $notice='Signed release published and available to buyer installations.';
            }
        } catch (Throwable $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            $error=$e->getMessage();
        }
    }
}

$csrf=vendorH((string)$_SESSION['csrf']);
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>AAF Vendor Control Center</title><style>
:root{color-scheme:light;--green:#059669;--ink:#10251e;--muted:#64756e;--line:#dce9e3}*{box-sizing:border-box}body{margin:0;background:#f3f8f5;color:var(--ink);font:14px/1.5 system-ui,sans-serif}.wrap{max-width:1180px;margin:36px auto;padding:0 18px}.head,.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:22px;margin-bottom:18px}.head{background:linear-gradient(120deg,#064e3b,#059669);color:#fff}.head h1{margin:0;font-size:26px}.muted{color:var(--muted)}.head .muted{color:#d1fae5}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.field{margin:10px 0}label{display:block;font-weight:650;margin-bottom:4px}input,select,textarea{width:100%;padding:10px;border:1px solid var(--line);border-radius:8px;font:inherit}button{border:0;border-radius:8px;background:var(--green);color:white;padding:10px 15px;font-weight:700;cursor:pointer}.danger{background:#b91c1c}.notice{padding:12px;background:#ecfdf5;border-radius:8px}.error{padding:12px;background:#fef2f2;color:#991b1b;border-radius:8px}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:9px;border-bottom:1px solid var(--line);font-size:12px;overflow-wrap:anywhere}.table-wrap{overflow:auto}.inline{display:inline-flex;gap:6px;align-items:center}@media(max-width:760px){.grid{grid-template-columns:1fr}.wrap{margin:16px auto}}
</style></head><body><main class="wrap"><header class="head"><h1>AAF Vendor Control Center</h1><p class="muted">Central license operations and signed release management</p></header>';
if ($error!=='') echo '<p class="error">'.vendorH($error).'</p>';
if ($notice!=='') echo '<p class="notice">'.vendorH($notice).'</p>';

if (!$loggedIn) {
    if ($adminHash==='') echo '<section class="card"><h2>Admin login is not configured</h2><p>Set AAF_VENDOR_ADMIN_PASSWORD_HASH in the vendor host secret manager. Generate it with PHP password_hash() and never commit it to Git.</p></section>';
    else echo '<section class="card" style="max-width:440px;margin:auto"><h2>Vendor administrator sign in</h2><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="login"><div class="field"><label>Admin password</label><input type="password" name="password" autocomplete="current-password" required></div><button>Sign in</button></form></section>';
} elseif (!$pdo instanceof PDO) {
    echo '<section class="card">Vendor database unavailable. Check the service configuration.</section>';
} else {
    $totalLicenses=(int)$pdo->query('SELECT COUNT(*) FROM vendor_licenses')->fetchColumn();
    $licenses=$pdo->query('SELECT license_id,product_id,sale_code_last4,installation_id,domain,item_id,buyer,activated_at,last_verified_at,revoked_at FROM vendor_licenses ORDER BY id DESC LIMIT 100')->fetchAll();
    $releaseRows=$pdo->query('SELECT version,channel,created_at FROM vendor_releases ORDER BY id DESC LIMIT 10')->fetchAll();
    echo '<div class="grid"><section class="card"><h2>License overview</h2><p><strong>Total activations:</strong> '.$totalLicenses.'</p><p class="muted">Showing the latest 100 licenses. Purchase codes are not stored in full.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="logout"><button class="danger">Sign out</button></form></section><section class="card"><h2>Publish signed release</h2><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="publish"><div class="field"><label>Version</label><input name="version" placeholder="0.6.0" required></div><div class="field"><label>Channel</label><select name="channel"><option>stable</option><option>beta</option></select></div><div class="field"><label>HTTPS package URL</label><input name="package_url" type="url" required></div><div class="field"><label>Package SHA-256</label><input name="sha256" minlength="64" maxlength="64" required></div><div class="field"><label>Release notes</label><textarea name="notes"></textarea></div><button>Sign and publish</button></form></section></div>';
    echo '<section class="card"><h2>Recent licenses</h2><div class="table-wrap"><table><thead><tr><th>License</th><th>Purchase</th><th>Domain</th><th>Installation</th><th>Status</th><th>Action</th></tr></thead><tbody>';
    foreach($licenses as $lic){
        $id=vendorH((string)$lic['license_id']);$active=$lic['revoked_at']===null;
        echo '<tr><td>'.$id.'</td><td>••••'.vendorH((string)$lic['sale_code_last4']).'</td><td>'.vendorH((string)$lic['domain']).'</td><td>'.vendorH((string)$lic['installation_id']).'</td><td>'.($active?'Active':'Revoked').'</td><td>';
        if($active) {
            echo '<form method="post" class="inline"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="revoke"><input type="hidden" name="license_id" value="'.$id.'"><input type="hidden" name="reason" value="Vendor dashboard revocation"><button class="danger">Revoke</button></form>';
            echo '<details><summary>Transfer binding</summary><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="transfer"><input type="hidden" name="license_id" value="'.$id.'"><div class="field"><label>New installation UUID</label><input name="installation_id" minlength="32" maxlength="32" required></div><div class="field"><label>New domain</label><input name="domain" required></div><button>Transfer license</button></form></details>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div></section><section class="card"><h2>Recent releases</h2><div class="table-wrap"><table><tr><th>Version</th><th>Channel</th><th>Published</th></tr>';
    foreach($releaseRows as $release) echo '<tr><td>'.vendorH((string)$release['version']).'</td><td>'.vendorH((string)$release['channel']).'</td><td>'.vendorH((string)$release['created_at']).'</td></tr>';
    echo '</table></div></section>';
}
echo '</main></body></html>';
