<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use AAF\Security\TwoFactorManager;

$failures = [];

$twoFactor = new TwoFactorManager();
$rfcValue = $twoFactor->totp('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1);
if ($rfcValue !== '287082') {
    $failures[] = "RFC 6238 TOTP mismatch: {$rfcValue}";
}
$hash = password_hash('Phase2-Test!', PASSWORD_ARGON2ID);
if (!is_string($hash) || !password_verify('Phase2-Test!', $hash) || !str_starts_with($hash, '$argon2id$')) {
    $failures[] = 'Argon2id password verification failed';
}
$recovery = $twoFactor->generateRecoveryCodes(10);
if (count($recovery) !== 10 || count(array_unique($recovery)) !== 10) {
    $failures[] = 'Recovery code generation failed';
}

if ($failures !== []) {
    fwrite(STDERR, implode("\n", $failures) . "\n");
    exit(1);
}
echo "Phase 2 unit checks passed: TOTP, Argon2id, recovery codes\n";
