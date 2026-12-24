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
$lockFile = $basePath . '/storage/install.lock';
if (is_file($lockFile)) {
    http_response_code(403);
    echo 'Installation is locked.';
    exit;
}

require $basePath . '/vendor/autoload.php';

$step = max(1, min(4, (int) ($_POST['step'] ?? $_GET['step'] ?? 1)));
$errors = [];
$success = [];

$requiredExtensions = ['pdo', 'mbstring', 'openssl', 'json'];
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
    $basePath . '/addons',
    $basePath . '/themes',
], static fn(string $directory): bool => is_dir($directory) && is_writable($directory));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['_csrf'] ?? '');
    if ($submittedToken === '' || !hash_equals((string) $_SESSION['_aaf_csrf'], $submittedToken)) {
        http_response_code(419);
        exit('Invalid CSRF token. Reload the installer and try again.');
    }
    if ($step === 2) {
        $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $port = (int) ($_POST['db_port'] ?? 3306);
        $database = trim((string) ($_POST['db_database'] ?? ''));
        $username = (string) ($_POST['db_username'] ?? '');
        $password = (string) ($_POST['db_password'] ?? '');
        if (!$pdoMysql) {
            $errors[] = 'PDO MySQL driver is not available.';
        } elseif ($database === '') {
            $errors[] = 'Database name is required.';
        } else {
            try {
                new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $_SESSION['aaf_install_db'] = compact('host', 'port', 'database', 'username', 'password');
                $success[] = 'Database connection succeeded.';
                $step = 3;
            } catch (Throwable $exception) {
                $errors[] = 'Database connection failed.';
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
        if (!is_array($db) || !is_array($admin)) {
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
                $migrator->migrate();

                // Safe fallback from Argon2id to Bcrypt (PASSWORD_DEFAULT) if Argon2id is unsupported
                $hashAlgo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
                $passwordHash = password_hash((string) $admin['adminPassword'], $hashAlgo);
                if (!is_string($passwordHash)) {
                    throw new RuntimeException('Password hashing failed.');
                }

                (new Database\Seeds\InitialSeeder())->run($pdo, (string) $admin['adminName'], (string) $admin['adminEmail'], $passwordHash);
                $env = [
                    'APP_NAME="AAF SEO Platform"',
                    'APP_ENV=production',
                    'APP_DEBUG=false',
                    'APP_URL=' . rtrim((string) ($_POST['app_url'] ?? 'http://localhost'), '/'),
                    'DB_HOST=' . $db['host'],
                    'DB_PORT=' . $db['port'],
                    'DB_DATABASE=' . $db['database'],
                    'DB_USERNAME=' . $db['username'],
                    'DB_PASSWORD=' . $db['password'],
                    'SESSION_SAVE_PATH=storage/sessions',
                    'APP_KEY=' . bin2hex(random_bytes(32)),
                ];
                file_put_contents($basePath . '/.env', implode(PHP_EOL, $env) . PHP_EOL, LOCK_EX);
                file_put_contents($lockFile, gmdate(DATE_ATOM), LOCK_EX);
                $success[] = 'Installation completed.';
            } catch (Throwable $exception) {
                $errors[] = 'Installation failed: ' . $exception->getMessage();
            }
        }
    }
}

$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>AAF Installation</title>
<style>body{font-family:system-ui;max-width:48rem;margin:2rem auto;padding:1rem}fieldset{margin:1rem 0}label{display:block;margin:.5rem 0}.ok{color:#166534}.error{color:#991b1b}.steps{display:flex;gap:.5rem}</style></head>
<body>
<h1>AAF Installation Wizard</h1>
<div class="steps"><strong>Step <?= $step ?> of 4</strong></div>
<?php foreach ($errors as $error): ?><p class="error"><?= $escape($error) ?></p><?php endforeach; ?>
<?php foreach ($success as $message): ?><p class="ok"><?= $escape($message) ?></p><?php endforeach; ?>
<?php if ($step === 1): ?>
<form method="get"><fieldset><legend>Requirements</legend>
<p>PHP <?= PHP_VERSION ?> <?= version_compare(PHP_VERSION, '8.2.0', '>=') ? '<span class="ok">supported</span>' : '<span class="error">unsupported</span>' ?></p>
<p>PDO MySQL: <?= $pdoMysql ? '<span class="ok">available</span>' : '<span class="error">missing</span>' ?></p>
<p>Missing extensions: <?= $missingExtensions === [] ? '<span class="ok">none</span>' : $escape(implode(', ', $missingExtensions)) ?></p>
<p>Writable directories: <?= count($writableDirectories) ?>/5</p>
</fieldset><input type="hidden" name="step" value="2"><button <?= version_compare(PHP_VERSION, '8.2.0', '<') || $pdoMysql === false || $missingExtensions !== [] ? 'disabled' : '' ?>>Continue</button></form>
<?php elseif ($step === 2): ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= $csrfToken ?>"><input type="hidden" name="step" value="2"><fieldset><legend>Database</legend>
<label>Host <input name="db_host" value="127.0.0.1" required></label>
<label>Port <input name="db_port" type="number" value="3306" required></label>
<label>Database <input name="db_database" required></label>
<label>Username <input name="db_username" required></label>
<label>Password <input name="db_password" type="password"></label>
</fieldset><button>Test connection</button></form>
<?php elseif ($step === 3): ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= $csrfToken ?>"><input type="hidden" name="step" value="3"><fieldset><legend>Super Admin</legend>
<label>Name <input name="admin_name" required></label>
<label>Email <input name="admin_email" type="email" required></label>
<label>Password <input name="admin_password" type="password" minlength="12" required></label>
</fieldset><button>Continue</button></form>
<?php else: ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= $csrfToken ?>"><input type="hidden" name="step" value="4"><fieldset><legend>Finalize</legend><label>Application URL <input name="app_url" type="url" value="http://localhost:8000/MYOWNSCRIPT" required></label><p>Review the database and administrator settings, then finalize.</p></fieldset><button <?= $pdoMysql ? '' : 'disabled' ?>>Finalize installation</button></form>
<?php endif; ?>
</body></html>
