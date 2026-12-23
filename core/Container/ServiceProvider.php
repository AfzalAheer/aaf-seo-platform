<?php

declare(strict_types=1);

namespace AAF\Container;

abstract class ServiceProvider
{
    abstract public function register(Container $container): void;

    public function boot(Container $container): void
    {
    }
}
