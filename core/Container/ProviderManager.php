<?php

declare(strict_types=1);

namespace AAF\Container;

use RuntimeException;

/** Registers every provider before booting any provider. */
final class ProviderManager
{
    /** @var list<ServiceProvider> */
    private array $providers = [];
    private bool $registered = false;
    private bool $booted = false;

    public function __construct(private readonly Container $container)
    {
    }

    /** @param list<class-string<ServiceProvider>> $providerClasses */
    public function register(array $providerClasses): void
    {
        if ($this->registered) throw new RuntimeException('Service providers have already been registered.');
        foreach ($providerClasses as $class) {
            if (!is_string($class) || !class_exists($class) || !is_subclass_of($class, ServiceProvider::class)) {
                throw new RuntimeException('Invalid service provider: ' . (is_string($class) ? $class : get_debug_type($class)));
            }
            $provider = new $class();
            $provider->register($this->container);
            $this->providers[] = $provider;
        }
        $this->registered = true;
    }

    public function boot(): void
    {
        if (!$this->registered) throw new RuntimeException('Register service providers before booting them.');
        if ($this->booted) throw new RuntimeException('Service providers have already been booted.');
        foreach ($this->providers as $provider) $provider->boot($this->container);
        $this->booted = true;
    }

    public function isBooted(): bool { return $this->booted; }
    public function count(): int { return count($this->providers); }
}
