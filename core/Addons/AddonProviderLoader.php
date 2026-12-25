<?php

declare(strict_types=1);

namespace AAF\Addons;

use AAF\Container\Container;
use AAF\Container\ServiceProvider;
use RuntimeException;

/**
 * Discovers activated add-ons and runs their service-provider lifecycle.
 *
 * All providers are registered before any provider is booted. Add-on PHP code
 * is executable application code and must only come from trusted packages.
 */
final class AddonProviderLoader
{
    public function __construct(
        private readonly string $addonsDirectory,
        private readonly Container $container,
        private readonly TrustedKeyring|array|string|null $addonTrustedKeys = null,
        private readonly SignatureVerifier $signatureVerifier = new SignatureVerifier()
    ) {
    }

    /** @return array{loaded:list<string>,skipped:list<string>,errors:array<string,string>} */
    public function loadActive(): array
    {
        $loaded = [];
        $skipped = [];
        $errors = [];
        $pending = [];
        $directories = glob(rtrim($this->addonsDirectory, '/') . '/*', GLOB_ONLYDIR) ?: [];
        sort($directories, SORT_STRING);

        foreach ($directories as $directory) {
            $slug = basename($directory);
            if (!is_file($directory . '/.active')) {
                continue;
            }

            try {
                $manifestPath = $directory . '/addon.json';
                if (!is_file($manifestPath)) {
                    throw new RuntimeException('Manifest missing.');
                }

                $manifest = json_decode((string) file_get_contents($manifestPath), true);
                if (!is_array($manifest)) {
                    throw new RuntimeException('Manifest is invalid JSON.');
                }
                $manifest = (new ManifestValidator())->validate($manifest);
                if (($manifest['slug'] ?? '') !== $slug) {
                    throw new RuntimeException('Manifest slug does not match its directory.');
                }
                if (!$this->signatureVerifier->verifyInstalledDirectory($directory, $this->addonTrustedKeys)) {
                    throw new RuntimeException('Installed add-on signature or file integrity verification failed.');
                }
                if (!in_array('hooks', (array) ($manifest['permissions'] ?? []), true)) {
                    continue;
                }

                $class = (string) ($manifest['provider_class'] ?? '');
                $entry = str_replace('\\', '/', (string) ($manifest['entry'] ?? ''));
                if ($class === '' || preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*$/', $class) !== 1
                    || $entry === '' || str_starts_with($entry, '/')
                    || preg_match('~(^|/)\.\.(/|$)~', $entry) === 1) {
                    throw new RuntimeException('Provider class or entry path is invalid.');
                }

                $entryPath = realpath($directory . '/' . $entry);
                $rootPath = realpath($directory);
                if ($entryPath === false || $rootPath === false
                    || !str_starts_with($entryPath, rtrim($rootPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                    || !is_file($entryPath)) {
                    throw new RuntimeException('Provider entry is outside the add-on directory.');
                }

                require_once $entryPath;
                if (!class_exists($class) || !is_subclass_of($class, ServiceProvider::class)) {
                    throw new RuntimeException('Provider must extend the ServiceProvider base class.');
                }

                $provider = new $class();
                $provider->register($this->container);
                $pending[] = ['slug' => $slug, 'provider' => $provider];
            } catch (\Throwable $exception) {
                $skipped[] = $slug;
                $errors[$slug] = $exception->getMessage();
                error_log('[AAF addon provider register] ' . $slug . ': ' . $exception->getMessage());
            }
        }

        foreach ($pending as $entry) {
            $slug = $entry['slug'];
            try {
                $entry['provider']->boot($this->container);
                $loaded[] = $slug;
            } catch (\Throwable $exception) {
                $skipped[] = $slug;
                $errors[$slug] = $exception->getMessage();
                error_log('[AAF addon provider boot] ' . $slug . ': ' . $exception->getMessage());
            }
        }

        return ['loaded' => $loaded, 'skipped' => $skipped, 'errors' => $errors];
    }
}
