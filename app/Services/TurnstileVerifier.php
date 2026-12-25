<?php

declare(strict_types=1);

namespace App\Services;

use Closure;

final class TurnstileVerifier
{
    private ?Closure $transport;

    public function __construct(
        private readonly string $secret,
        private readonly ?string $expectedHostname = null,
        ?callable $transport = null
    ) {
        $this->transport = $transport !== null ? Closure::fromCallable($transport) : null;
    }

    public function isConfigured(): bool
    {
        return trim($this->secret) !== '';
    }

    public function verify(string $token, string $remoteIp = ''): bool
    {
        $token = trim($token);
        if (!$this->isConfigured() || $token === '' || strlen($token) > 2048) {
            return false;
        }

        $payload = [
            'secret' => $this->secret,
            'response' => $token,
        ];
        if (filter_var($remoteIp, FILTER_VALIDATE_IP) !== false) {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            if ($this->transport !== null) {
                $result = ($this->transport)(
                    'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                    $payload
                );
            } else {
                if (!function_exists('curl_init')) {
                    return false;
                }
                $handle = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
                if ($handle === false) {
                    return false;
                }
                curl_setopt_array($handle, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => http_build_query($payload),
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT => 6,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                ]);
                $body = curl_exec($handle);
                $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
                curl_close($handle);
                if (!is_string($body) || $status !== 200) {
                    return false;
                }
                $result = json_decode($body, true);
            }
        } catch (\Throwable) {
            return false;
        }

        if (!is_array($result) || ($result['success'] ?? false) !== true) {
            return false;
        }

        if ($this->expectedHostname !== null && $this->expectedHostname !== '') {
            $hostname = strtolower(trim((string) ($result['hostname'] ?? '')));
            if ($hostname === '' || !hash_equals(strtolower($this->expectedHostname), $hostname)) {
                return false;
            }
        }
        return true;
    }
}
