<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Reads a locally cached, publisher-verified marketplace catalog.
 *
 * The remote provider adapter is intentionally not enabled until the official
 * catalog contract and signing trust root are configured. This class never
 * downloads or installs packages and never trusts arbitrary URLs from a feed.
 */
final class AddonMarketplaceCatalog
{
    public function __construct(private readonly string $storageDirectory)
    {
    }

    /** @return array{configured:bool,source:string,updated_at:?string,products:list<array<string,string>>,message:string} */
    public function snapshot(): array
    {
        $catalogPath = rtrim($this->storageDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'catalog.json';
        $providerConfigured = $this->providerConfigurationPresent();

        if (!is_file($catalogPath)) {
            return [
                'configured' => $providerConfigured,
                'source' => 'local-cache',
                'updated_at' => null,
                'products' => [],
                'message' => $providerConfigured
                    ? 'Provider settings are present, but no verified catalog has been synchronized.'
                    : 'Marketplace provider is not connected yet. Add the official catalog endpoint and signing trust root when available.',
            ];
        }

        $raw = file_get_contents($catalogPath);
        if (!is_string($raw) || strlen($raw) > 2 * 1024 * 1024) {
            throw new RuntimeException('Marketplace catalog is unreadable or exceeds the 2 MB limit.');
        }
        try {
            $catalog = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            throw new RuntimeException('Marketplace catalog JSON is invalid.', 0, $exception);
        }
        if (!is_array($catalog) || ($catalog['schema_version'] ?? null) !== 1
            || !is_string($catalog['signature_status'] ?? null)
            || $catalog['signature_status'] !== 'verified'
            || !is_array($catalog['products'] ?? null)
            || !array_is_list($catalog['products'])) {
            throw new RuntimeException('Marketplace catalog is not in the supported verified format.');
        }

        $products = [];
        foreach (array_slice($catalog['products'], 0, 200) as $product) {
            if (!is_array($product)) {
                continue;
            }
            $slug = $product['slug'] ?? null;
            $name = $product['name'] ?? null;
            $version = $product['version'] ?? null;
            $summary = $product['summary'] ?? '';
            $category = $product['category'] ?? 'Other';
            if (!is_string($slug) || !preg_match('/^[a-z0-9-]{2,80}$/', $slug)
                || !is_string($name) || trim($name) === '' || strlen($name) > 120
                || !is_string($version) || trim($version) === '' || strlen($version) > 40
                || !is_string($summary) || strlen($summary) > 500
                || !is_string($category) || strlen($category) > 60) {
                continue;
            }
            $products[] = [
                'slug' => $slug,
                'name' => trim($name),
                'version' => trim($version),
                'summary' => trim($summary),
                'category' => trim($category),
            ];
        }

        $updatedAt = $catalog['generated_at'] ?? null;
        return [
            'configured' => $providerConfigured,
            'source' => 'verified-local-cache',
            'updated_at' => is_string($updatedAt) && strlen($updatedAt) <= 40 ? $updatedAt : null,
            'products' => $products,
            'message' => 'Showing products from the locally cached catalog marked as signature-verified.',
        ];
    }

    private function providerConfigurationPresent(): bool
    {
        $endpoint = getenv('AAF_ADDON_MARKETPLACE_CATALOG_URL');
        $trustRoot = getenv('AAF_ADDON_MARKETPLACE_TRUST_ROOT');
        return is_string($endpoint) && filter_var($endpoint, FILTER_VALIDATE_URL)
            && strtolower((string) parse_url($endpoint, PHP_URL_SCHEME)) === 'https'
            && is_string($trustRoot) && trim($trustRoot) !== '';
    }
}
