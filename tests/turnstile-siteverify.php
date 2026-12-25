<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$passSecret = '1x0000000000000000000000000000000AA';
$failSecret = '2x0000000000000000000000000000000AA';
$dummyToken = 'XXXX.DUMMY.TOKEN.XXXX';

$pass = new App\Services\TurnstileVerifier($passSecret, 'example.com');
$fail = new App\Services\TurnstileVerifier($failSecret, 'example.com');
$wrongHost = new App\Services\TurnstileVerifier($passSecret, 'ci.example.invalid');

if (!$pass->verify($dummyToken)) {
    fwrite(STDERR, "Cloudflare Turnstile official test-key success validation failed.\n");
    exit(1);
}
if ($fail->verify($dummyToken)) {
    fwrite(STDERR, "Cloudflare Turnstile official always-fail key was incorrectly accepted.\n");
    exit(1);
}
if ($wrongHost->verify($dummyToken)) {
    fwrite(STDERR, "Cloudflare Turnstile hostname mismatch was incorrectly accepted.\n");
    exit(1);
}

echo "Cloudflare Siteverify integration passed: official success key, failure key, and hostname enforcement.\n";
