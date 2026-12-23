<?php

/**
 * core/Security/OAuthManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

use RuntimeException;

/**
 * OAuthManager class implementation.
 */
final class OAuthManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * Execute the createPkcePair operation.
     *
     * @return mixed
     */
    public function createPkcePair(): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        return [$verifier, $challenge];
    }

    /**
     * Execute the authorizationUrl operation.
     *
     * @return mixed
     */
    public function authorizationUrl(string $provider, string $state, string $codeChallenge): string
    {
        $provider = strtolower($provider);
        $config = $this->config[$provider] ?? null;
        if (!is_array($config)) {
            throw new RuntimeException('Unknown OAuth provider');
        }
        if (($config['client_id'] ?? '') === '' || ($config['redirect_uri'] ?? '') === '') {
            throw new RuntimeException('OAuth provider is not configured');
        }
        return match ($provider) {
            'google' => 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
                'client_id' => $config['client_id'], 'redirect_uri' => $config['redirect_uri'],
                'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state,
            ]),
            'facebook' => 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query([
                'client_id' => $config['client_id'], 'redirect_uri' => $config['redirect_uri'],
                'response_type' => 'code', 'scope' => 'email', 'state' => $state,
            ]),
            'twitter' => 'https://twitter.com/i/oauth2/authorize?' . http_build_query([
                'response_type' => 'code', 'client_id' => $config['client_id'],
                'redirect_uri' => $config['redirect_uri'], 'scope' => 'users.read tweet.read',
                'state' => $state, 'code_challenge' => $codeChallenge, 'code_challenge_method' => 'S256',
            ]),
            default => throw new RuntimeException('Unknown OAuth provider'),
        };
    }

    /**
     * Execute the exchangeCode operation.
     *
     * @return mixed
     */
    public function exchangeCode(string $provider, string $code, string $codeVerifier = ''): array
    {
        $provider = strtolower($provider);
        $config = $this->config[$provider] ?? null;
        if (!is_array($config)) {
            throw new RuntimeException('Unknown OAuth provider');
        }
        [$endpoint, $fields] = match ($provider) {
            'google' => ['https://oauth2.googleapis.com/token', [
                'grant_type' => 'authorization_code', 'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'] ?? '', 'code' => $code,
                'redirect_uri' => $config['redirect_uri'], 'code_verifier' => $codeVerifier,
            ]],
            'facebook' => ['https://graph.facebook.com/v18.0/oauth/access_token', [
                'grant_type' => 'authorization_code', 'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'] ?? '', 'code' => $code,
                'redirect_uri' => $config['redirect_uri'],
            ]],
            'twitter' => ['https://api.twitter.com/2/oauth2/token', [
                'grant_type' => 'authorization_code', 'client_id' => $config['client_id'],
                'code' => $code, 'redirect_uri' => $config['redirect_uri'],
                'code_verifier' => $codeVerifier,
            ]],
            default => throw new RuntimeException('Unknown OAuth provider'),
        };
        if (!function_exists('curl_init')) {
            throw new RuntimeException('cURL is required for OAuth');
        }
        $curl = curl_init($endpoint);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if (!is_string($body) || $status < 200 || $status >= 300) {
            throw new RuntimeException('OAuth token exchange failed');
        }
        $json = json_decode($body, true);
        if (!is_array($json)) {
            throw new RuntimeException('Invalid OAuth response');
        }
        return $json;
    }
}
