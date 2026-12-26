<?php

declare(strict_types=1);

/**
 * Standalone AAF vendor licensing API.
 *
 * Deploy this directory on a separate HTTPS host. Never deploy the Envato
 * personal token, vendor admin token, or Ed25519 secret key with buyer files.
 */
final class VendorLicenseApi
{
    private PDO $db;
    private string $productId;
    private int $itemId;
    private string $envatoToken;
    private string $signingSecret;
    private string $adminToken;
    private string $hashKey;
    private string $publicKey;

    public function __construct()
    {
        $dsn = getenv('VENDOR_DB_DSN') ?: '';
        if ($dsn === '') {
            throw new RuntimeException('VENDOR_DB_DSN is required.');
        }
        $this->db = new PDO($dsn, getenv('VENDOR_DB_USER') ?: '', getenv('VENDOR_DB_PASSWORD') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->productId = getenv('AAF_PRODUCT_ID') ?: 'aaf-seo-platform';
        $this->itemId = (int) (getenv('ENVATO_ITEM_ID') ?: 0);
        $this->envatoToken = getenv('ENVATO_PERSONAL_TOKEN') ?: '';
        $this->signingSecret = $this->decodeKey(getenv('AAF_LICENSE_SIGNING_SECRET') ?: '', SODIUM_CRYPTO_SIGN_SECRETKEYBYTES, 'AAF_LICENSE_SIGNING_SECRET');
        $this->adminToken = getenv('AAF_VENDOR_ADMIN_TOKEN') ?: '';
        $this->hashKey = getenv('AAF_LICENSE_HASH_KEY') ?: '';
        $this->publicKey = sodium_crypto_sign_publickey_from_secretkey($this->signingSecret);
        if ($this->itemId < 1 || $this->envatoToken === '' || $this->adminToken === '' || strlen($this->hashKey) < 32) {
            throw new RuntimeException('Vendor licensing secrets and the real Envato item ID must be configured.');
        }
    }

    public function dispatch(): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        try {
            if ($method === 'GET' && $path === '/health') {
                $this->respond(['status' => 'ok', 'product_id' => $this->productId]);
            }
            if ($method === 'POST' && $path === '/v1/licenses/verify') {
                $this->verifyPurchase();
            }
            if ($method === 'POST' && $path === '/v1/licenses/heartbeat') {
                $this->heartbeat();
            }
            if ($method === 'POST' && $path === '/v1/admin/licenses/deactivate') {
                $this->deactivateActivation();
            }
            if ($method === 'POST' && $path === '/v1/admin/licenses/transfer') {
                $this->deactivateActivation();
            }
            if ($method === 'POST' && $path === '/v1/admin/licenses/revoke') {
                $this->revoke();
            }
            if ($method === 'GET' && $path === '/v1/releases/latest') {
                $this->latestRelease();
            }
            if ($method === 'POST' && $path === '/v1/admin/releases/publish') {
                $this->publishRelease();
            }
            $this->respond(['status' => 'not_found'], 404);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => 'invalid_request', 'message' => $e->getMessage()], 422);
        } catch (DomainException $e) {
            $this->respond(['status' => 'denied', 'message' => $e->getMessage()], 403);
        } catch (Throwable $e) {
            error_log('[AAF vendor API] ' . get_class($e) . ': ' . $e->getMessage());
            $this->respond(['status' => 'temporarily_unavailable'], 503);
        }
    }

    private function verifyPurchase(): never
    {
        $this->requireMethod('POST');
        $this->rateLimit('verify', 12, 3600);
        $input = $this->jsonInput();
        $code = trim((string) ($input['purchase_code'] ?? ''));
        $installation = strtolower((string) ($input['installation_id'] ?? ''));
        $domain = $this->normalizeDomain((string) ($input['domain'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9-]{20,100}$/', $code) || !preg_match('/^[a-f0-9]{32}$/', $installation)) {
            throw new InvalidArgumentException('Purchase code or installation identity is invalid.');
        }
        if (($input['product_id'] ?? '') !== $this->productId) {
            throw new DomainException('This purchase is not valid for this product.');
        }

        if (str_starts_with(strtoupper($code), 'SXT-')) {
            $this->verifySeoXToolsKey($code, $installation, $domain);
        }

        $sale = $this->envatoSale($code);
        $saleItemId = (int) ($sale['item']['id'] ?? 0);
        if ($saleItemId !== $this->itemId) {
            throw new DomainException('Purchase code does not belong to the AAF product.');
        }

        $purchaseHash = hash_hmac('sha256', $code, $this->hashKey);
        $licenseId = bin2hex(random_bytes(16));
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT id, license_id, installation_id, domain, revoked_at FROM vendor_licenses WHERE purchase_hash = ? FOR UPDATE');
            $stmt->execute([$purchaseHash]);
            $existing = $stmt->fetch();
            if (is_array($existing)) {
                if ($existing['revoked_at'] !== null) {
                    throw new DomainException('This license has been revoked. Contact product support.');
                }
                if (!hash_equals((string) $existing['installation_id'], $installation) || !hash_equals((string) $existing['domain'], $domain)) {
                    throw new DomainException('This purchase is already activated on another installation. Request a license transfer from the product author.');
                }
                $licenseId = (string) $existing['license_id'];
                $stmt = $this->db->prepare('UPDATE vendor_licenses SET last_verified_at = UTC_TIMESTAMP(), sale_code_last4 = ? WHERE id = ?');
                $stmt->execute([substr($code, -4), $existing['id']]);
            } else {
                $stmt = $this->db->prepare('INSERT INTO vendor_licenses (license_id, product_id, purchase_hash, sale_code_last4, installation_id, domain, item_id, buyer, activated_at, last_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
                $stmt->execute([$licenseId, $this->productId, $purchaseHash, substr($code, -4), $installation, $domain, $saleItemId, '']);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        $this->issueEntitlement($licenseId, $installation, $domain, 'codecanyon');
    }

    private function verifySeoXToolsKey(string $code, string $installation, string $domain): never
    {
        $purchaseHash = hash_hmac('sha256', $code, $this->hashKey);
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT license_id, plan_max_domains, revoked_at FROM vendor_licenses WHERE purchase_hash = ? AND product_id = ? AND channel = 'seoxtools' LIMIT 1 FOR UPDATE");
            $stmt->execute([$purchaseHash, $this->productId]);
            $license = $stmt->fetch();
            if (!is_array($license) || $license['revoked_at'] !== null) {
                throw new DomainException('SeoXTools license key is invalid or revoked.');
            }
            $licenseId = (string) $license['license_id'];
            $stmt = $this->db->prepare('SELECT id, installation_id, deactivated_at FROM vendor_license_activations WHERE license_id = ? AND domain = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$licenseId, $domain]);
            $activation = $stmt->fetch();
            if (is_array($activation) && $activation['deactivated_at'] === null
                && hash_equals((string) $activation['installation_id'], $installation)) {
                $this->db->prepare('UPDATE vendor_license_activations SET last_verified_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$activation['id']]);
            } else {
                $stmt = $this->db->prepare('SELECT COUNT(*) FROM vendor_license_activations WHERE license_id = ? AND deactivated_at IS NULL');
                $stmt->execute([$licenseId]);
                $activeCount = (int) $stmt->fetchColumn();
                $maximum = max(1, (int) $license['plan_max_domains']);
                if ($activeCount >= $maximum) {
                    throw new DomainException('This SeoXTools plan has reached its active domain limit. Deactivate or transfer an existing domain first.');
                }
                if (is_array($activation)) {
                    $this->db->prepare('UPDATE vendor_license_activations SET installation_id = ?, activated_at = UTC_TIMESTAMP(), last_verified_at = UTC_TIMESTAMP(), deactivated_at = NULL WHERE id = ?')
                        ->execute([$installation, $activation['id']]);
                } else {
                    $this->db->prepare('INSERT INTO vendor_license_activations (license_id, installation_id, domain, activated_at, last_verified_at) VALUES (?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())')
                        ->execute([$licenseId, $installation, $domain]);
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        $this->issueEntitlement($licenseId, $installation, $domain, 'seoxtools');
    }

    private function deactivateActivation(): never
    {
        $this->requireAdmin();
        $input = $this->jsonInput();
        $licenseId = strtolower(trim((string) ($input['license_id'] ?? '')));
        $domain = $this->normalizeDomain((string) ($input['domain'] ?? ''));
        if (!preg_match('/^[a-f0-9]{32}$/', $licenseId)) {
            throw new InvalidArgumentException('License ID is invalid.');
        }
        $stmt = $this->db->prepare('UPDATE vendor_license_activations SET deactivated_at = UTC_TIMESTAMP() WHERE license_id = ? AND domain = ? AND deactivated_at IS NULL');
        $stmt->execute([$licenseId, $domain]);
        $this->respond(['status' => 'deactivated', 'affected' => $stmt->rowCount()]);
    }

    private function heartbeat(): never
    {
        $this->rateLimit('heartbeat', 120, 3600);
        $input = $this->jsonInput();
        $token = (string) ($input['license_token'] ?? '');
        $signatureText = (string) ($input['signature'] ?? '');
        $signature = preg_match('/^[A-Za-z0-9_-]+$/', $signatureText)
            ? base64_decode(strtr($signatureText, '-_', '+/') . str_repeat('=', (4 - strlen($signatureText) % 4) % 4), true)
            : false;
        if ($token === '' || $signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || !sodium_crypto_sign_verify_detached($signature, $token, $this->publicKey)) {
            throw new DomainException('A valid signed entitlement is required.');
        }
        $claimsJson = base64_decode(strtr($token, '-_', '+/') . str_repeat('=', (4 - strlen($token) % 4) % 4), true);
        $claims = $claimsJson === false ? null : json_decode($claimsJson, true);
        if (!is_array($claims) || ($claims['status'] ?? '') !== 'valid'
            || ($claims['product_id'] ?? '') !== $this->productId
            || (int) ($claims['exp'] ?? 0) <= time()) {
            throw new DomainException('The signed entitlement is expired or invalid.');
        }
        $licenseId = (string) ($claims['license_id'] ?? '');
        $installation = (string) ($claims['installation_id'] ?? '');
        $domain = $this->normalizeDomain((string) ($claims['domain'] ?? ''));
        if (!preg_match('/^[a-f0-9]{32}$/', $licenseId) || !preg_match('/^[a-f0-9]{32}$/', $installation)) {
            throw new DomainException('The signed entitlement claims are invalid.');
        }
        $channel = (string) ($claims['channel'] ?? 'codecanyon');
        $type = (string) ($claims['type'] ?? 'customer');
        if ($type !== 'customer' || !in_array($channel, ['codecanyon', 'seoxtools'], true)) {
            throw new DomainException('The entitlement type or channel is invalid.');
        }
        if ($channel === 'codecanyon') {
            $stmt = $this->db->prepare("SELECT id, revoked_at FROM vendor_licenses WHERE license_id = ? AND installation_id = ? AND domain = ? AND channel = 'codecanyon' LIMIT 1");
            $stmt->execute([$licenseId, $installation, $domain]);
            $row = $stmt->fetch();
            if (!is_array($row) || $row['revoked_at'] !== null) {
                throw new DomainException('License is not active.');
            }
            $this->db->prepare('UPDATE vendor_licenses SET last_verified_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$row['id']]);
        } else {
            $stmt = $this->db->prepare("SELECT revoked_at FROM vendor_licenses WHERE license_id = ? AND channel = 'seoxtools' LIMIT 1");
            $stmt->execute([$licenseId]);
            $license = $stmt->fetch();
            if (!is_array($license) || $license['revoked_at'] !== null) {
                throw new DomainException('License is not active.');
            }
            $activationStmt = $this->db->prepare('SELECT id FROM vendor_license_activations WHERE license_id = ? AND installation_id = ? AND domain = ? AND deactivated_at IS NULL LIMIT 1');
            $activationStmt->execute([$licenseId, $installation, $domain]);
            $activation = $activationStmt->fetch();
            if (!is_array($activation)) {
                throw new DomainException('License activation is not active.');
            }
            $this->db->prepare('UPDATE vendor_license_activations SET last_verified_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$activation['id']]);
        }
        $this->issueEntitlement($licenseId, $installation, $domain, $channel);
    }

    private function revoke(): never
    {
        $this->requireAdmin();
        $input = $this->jsonInput();
        $licenseId = (string) ($input['license_id'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $licenseId)) {
            throw new InvalidArgumentException('A valid license ID is required.');
        }
        $stmt = $this->db->prepare('UPDATE vendor_licenses SET revoked_at = UTC_TIMESTAMP(), revoke_reason = ? WHERE license_id = ? AND revoked_at IS NULL');
        $stmt->execute([substr(trim((string) ($input['reason'] ?? 'Revoked by vendor administrator')), 0, 500), $licenseId]);
        $this->respond(['status' => $stmt->rowCount() === 1 ? 'revoked' : 'not_active']);
    }

    private function publishRelease(): never
    {
        $this->requireAdmin();
        $input = $this->jsonInput();
        $version = trim((string) ($input['version'] ?? ''));
        $channel = trim((string) ($input['channel'] ?? 'stable'));
        $url = trim((string) ($input['package_url'] ?? ''));
        $sha256 = strtolower(trim((string) ($input['sha256'] ?? '')));
        if (!preg_match('/^[0-9]+\.[0-9]+\.[0-9]+(?:[-+][A-Za-z0-9.-]+)?$/', $version)
            || !in_array($channel, ['stable', 'beta'], true)
            || !filter_var($url, FILTER_VALIDATE_URL)
            || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https'
            || !preg_match('/^[a-f0-9]{64}$/', $sha256)
        ) {
            throw new InvalidArgumentException('Version, channel, HTTPS package URL, or SHA-256 is invalid.');
        }
        $manifest = [
            'product_id' => $this->productId,
            'version' => $version,
            'channel' => $channel,
            'package_url' => $url,
            'sha256' => $sha256,
            'published_at' => gmdate(DATE_ATOM),
            'min_php' => '8.2',
            'notes' => substr((string) ($input['notes'] ?? ''), 0, 5000),
        ];
        $canonical = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $signature = sodium_crypto_sign_detached($canonical, $this->signingSecret);
        $stmt = $this->db->prepare('INSERT INTO vendor_releases (product_id, version, channel, manifest_json, signature, created_at) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())');
        $stmt->execute([$this->productId, $version, $channel, $canonical, base64_encode($signature)]);
        $this->respond(['status' => 'published', 'manifest' => $manifest, 'signature' => base64_encode($signature)]);
    }

    private function latestRelease(): never
    {
        $channel = (string) ($_GET['channel'] ?? 'stable');
        if (!in_array($channel, ['stable', 'beta'], true)) {
            throw new InvalidArgumentException('Unknown release channel.');
        }
        $stmt = $this->db->prepare('SELECT manifest_json, signature FROM vendor_releases WHERE product_id = ? AND channel = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$this->productId, $channel]);
        $release = $stmt->fetch();
        if (!is_array($release)) {
            $this->respond(['status' => 'no_release']);
        }
        $this->respond(['status' => 'available', 'manifest' => json_decode((string) $release['manifest_json'], true), 'signature' => (string) $release['signature']]);
    }

    private function issueEntitlement(string $licenseId, string $installation, string $domain, string $channel = 'codecanyon'): never
    {
        $claims = [
            'status' => 'valid',
            'type' => 'customer',
            'channel' => $channel,
            'product_id' => $this->productId,
            'license_id' => $licenseId,
            'installation_id' => $installation,
            'domain' => $domain,
            'issued_at' => time(),
            'expires_at' => time() + 30 * 86400,
            // Retain legacy aliases for existing buyer builds.
            'iat' => time(),
            'exp' => time() + 30 * 86400,
        ];
        $token = rtrim(strtr(base64_encode(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $signature = sodium_crypto_sign_detached($token, $this->signingSecret);
        $this->respond(['status' => 'valid', 'license_token' => $token, 'signature' => rtrim(strtr(base64_encode($signature), '+/', '-_'), '=')]);
    }

    private function envatoSale(string $code): array
    {
        $url = 'https://api.envato.com/v3/market/author/sale?code=' . rawurlencode($code);
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => 'Authorization: Bearer ' . $this->envatoToken . "\r\nAccept: application/json\r\n",
                'timeout' => 8,
                'ignore_errors' => true,
                'follow_location' => 0,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $m)) $status = (int) $m[1];
        }
        if ($status === 404) throw new DomainException('Purchase code was not recognized by Envato.');
        if ($status !== 200 || !is_string($body)) throw new RuntimeException('Envato verification is temporarily unavailable.');
        $sale = json_decode($body, true);
        if (!is_array($sale) || !isset($sale['item']['id'])) throw new RuntimeException('Envato returned an incomplete sale record.');
        return $sale;
    }

    private function rateLimit(string $scope, int $limit, int $window): void
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $key = hash_hmac('sha256', $scope . '|' . $ip, $this->hashKey);
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO vendor_rate_limits (bucket_key, window_start, hits) VALUES (?, FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(UTC_TIMESTAMP()) / ?) * ?), 0) ON DUPLICATE KEY UPDATE hits = IF(window_start < VALUES(window_start), 0, hits), window_start = GREATEST(window_start, VALUES(window_start))')
                ->execute([$key, $window, $window]);
            $stmt = $this->db->prepare('SELECT hits, window_start FROM vendor_rate_limits WHERE bucket_key = ? FOR UPDATE');
            $stmt->execute([$key]);
            $row = $stmt->fetch();
            if (!is_array($row)) throw new RuntimeException('Rate limit store unavailable.');
            if ((int) $row['hits'] >= $limit) throw new DomainException('Too many attempts. Try again later.');
            $this->db->prepare('UPDATE vendor_rate_limits SET hits = hits + 1 WHERE bucket_key = ?')->execute([$key]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function requireAdmin(): void
    {
        $provided = preg_replace('/^Bearer\s+/i', '', (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
        if ($provided === '' || !hash_equals($this->adminToken, $provided)) {
            throw new DomainException('Vendor administrator authentication required.');
        }
    }

    private function jsonInput(): array
    {
        $body = file_get_contents('php://input');
        $data = is_string($body) ? json_decode($body, true) : null;
        if (!is_array($data)) throw new InvalidArgumentException('A JSON request body is required.');
        return $data;
    }

    private function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        if (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain) !== 1) {
            throw new InvalidArgumentException('A valid public domain is required.');
        }
        return $domain;
    }

    private function decodeKey(string $encoded, int $length, string $name): string
    {
        $decoded = base64_decode($encoded, true);
        if ($decoded === false || strlen($decoded) !== $length) throw new RuntimeException($name . ' must be base64-encoded key material of the expected length.');
        return $decoded;
    }

    private function requireMethod(string $method): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== $method) throw new InvalidArgumentException('HTTP method not allowed.');
    }

    private function respond(array $data, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

try {
    (new VendorLicenseApi())->dispatch();
} catch (Throwable $e) {
    error_log('[AAF vendor API bootstrap] ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['status' => 'temporarily_unavailable']);
}
