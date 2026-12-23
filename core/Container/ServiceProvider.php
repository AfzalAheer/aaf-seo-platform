<?php

/**
 * core/Container/ServiceProvider.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Container;

/**
 * ServiceProvider class implementation.
 */
abstract class ServiceProvider
{
    abstract public function register(Container $container): void;

    /**
     * Execute the boot operation.
     *
     * @return mixed
     */
    public function boot(Container $container): void
    {
    }
}
