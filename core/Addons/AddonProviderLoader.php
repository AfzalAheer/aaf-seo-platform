<?php

declare(strict_types=1);

namespace AAF\Addons;

use AAF\Container\Container;
use AAF\Events\HookManager;
use ReflectionMethod;
use RuntimeException;

/** Loads explicitly activated add-on providers without coupling core to app code. */
final class AddonProviderLoader
{
    public function __construct(
        private readonly string $addonsDirectory,
        private readonly HookManager $hooks,
        private readonly Container $container
    ) {
    }

    /** @return array{loaded:list<string>,skipped:list<string>} */
    public function loadActive(): array
    {
        $loaded = [];
        $skipped = [];
        foreach (glob(rtrim($this->addonsDirectory, '/') . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $slug = basename($directory);
            if (!is_file($directory . '/.active')) continue;
            try {
                $manifestPath = $directory . '/addon.json';
                if (!is_file($manifestPath)) throw new RuntimeException('Manifest missing.');
                $manifest = json_decode((string) file_get_contents($manifestPath), true);
                if (!is_array($manifest) || ($manifest['slug'] ?? '') !== $slug) throw new RuntimeException('Manifest is invalid.');
                if (!in_array('hooks', (array) ($manifest['permissions'] ?? []), true)) continue;
                $class = (string) ($manifest['provider_class'] ?? '');
                $entry = str_replace('\\', '/', (string) ($manifest['entry'] ?? ''));
                if ($class === '' || preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*$/', $class) !== 1
                    || $entry === '' || str_starts_with($entry, '/') || preg_match('~(^|/)\.\.(/|$)~', $entry)) {
                    throw new RuntimeException('Provider class or entry path is invalid.');
                }
                $entryPath = realpath($directory . '/' . $entry);
                $rootPath = realpath($directory);
                if ($entryPath === false || $rootPath === false || !str_starts_with($entryPath, rtrim($rootPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || !is_file($entryPath)) {
                    throw new RuntimeException('Provider entry is outside the add-on directory.');
                }
                require_once $entryPath;
                if (!class_exists($class)) throw new RuntimeException('Provider class was not found.');
                $provider = new $class();
                if (!method_exists($provider, 'register')) throw new RuntimeException('Provider register() method is required.');
                $register = new ReflectionMethod($provider, 'register');
                $type = $register->getParameters()[0]->getType() ?? null;
                $argument = $type instanceof \ReflectionNamedType && $type->getName() === Container::class ? $this->container : $this->hooks;
                $provider->register($argument);
                if (method_exists($provider, 'boot')) {
                    $boot = new ReflectionMethod($provider, 'boot');
                    if ($boot->getNumberOfParameters() > 0) {
                        $bootType = $boot->getParameters()[0]->getType() ?? null;
                        $provider->boot($bootType instanceof \ReflectionNamedType && $bootType->getName() === HookManager::class ? $this->hooks : $this->container);
                    } else {
                        $provider->boot();
                    }
                }
                $loaded[] = $slug;
            } catch (\Throwable $e) {
                $skipped[] = $slug;
                error_log('[AAF addon provider] ' . $slug . ': ' . $e->getMessage());
            }
        }
        return ['loaded'=>$loaded,'skipped'=>$skipped];
    }
}
