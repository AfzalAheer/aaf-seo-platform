<?php

declare(strict_types=1);

use AAF\Container\Container;
use AAF\Container\ProviderManager;
use AAF\Events\EventDispatcher;
use AAF\Events\HookManager;
use AAF\Http\MiddlewarePipeline;
use AAF\Http\Router;
use AAF\Security\SecurityManager;
use AAF\Support\ConfigManager;
use AAF\Support\ExceptionHandler;
use AAF\Support\Logger;
use AAF\Database\Connection;
use AAF\Database\SlowQueryMonitor;
use AAF\Security\OAuthManager;
use AAF\Security\SessionManager;
use AAF\Security\AuthManager;
use AAF\Security\IpGuard;
use AAF\Security\RateLimiter;
use AAF\Security\TwoFactorManager;

function bootAAF(string $basePath): array
{
    $env = new \AAF\Support\EnvLoader();
    $env->load($basePath . '/.env');

    $container = new Container();
    $config = new ConfigManager();
    $config->loadDirectory($basePath . '/config');

    $container->instance(ConfigManager::class, $config);
    $container->instance('config', $config);
    $container->singleton(EventDispatcher::class, static fn(): EventDispatcher => new EventDispatcher());
    $container->singleton(Logger::class, static fn(): Logger => new Logger($basePath . '/storage/logs'));
    $container->singleton(HookManager::class, static fn(): HookManager => new HookManager());
    $container->singleton(SecurityManager::class, static fn(Container $c): SecurityManager => new SecurityManager($c->get(ConfigManager::class)));
    $container->singleton(Connection::class, static fn(Container $c): Connection => new Connection((array) $c->get(ConfigManager::class)->get('database')));
    $container->singleton(SlowQueryMonitor::class, static fn(Container $c): SlowQueryMonitor => new SlowQueryMonitor(
        $basePath . '/storage/logs/slow_queries.log',
        (float) $c->get(ConfigManager::class)->get('database.slow_query_threshold_ms', 100)
    ));
    $container->singleton(SessionManager::class, static fn(Container $c): SessionManager => new SessionManager($c->get(Connection::class)));
    $container->singleton(RateLimiter::class, static fn(): RateLimiter => new RateLimiter($basePath . '/storage/rate-limits'));
    $container->singleton(IpGuard::class, static fn(Container $c): IpGuard => new IpGuard(
        (array) $c->get(ConfigManager::class)->get('security.ip_allowlist', []),
        (array) $c->get(ConfigManager::class)->get('security.ip_denylist', [])
    ));
    $container->singleton(AuthManager::class, static fn(Container $c): AuthManager => new AuthManager(
        $c->get(Connection::class),
        $c->get(RateLimiter::class),
        $c->get(IpGuard::class)
    ));
    $container->singleton(TwoFactorManager::class, static fn(): TwoFactorManager => new TwoFactorManager());
    $container->singleton(OAuthManager::class, static fn(Container $c): OAuthManager => new OAuthManager((array) $c->get(ConfigManager::class)->get('oauth', [])));
    $container->singleton(Router::class, static fn(): Router => new Router());
    $container->singleton(MiddlewarePipeline::class, static fn(): MiddlewarePipeline => new MiddlewarePipeline());

    // Providers can now resolve the framework's core services during boot().
    // ProviderManager still guarantees every register() runs before any boot().
    $providerManager = new ProviderManager($container);
    $container->instance(ProviderManager::class, $providerManager);
    $providerClasses = require $basePath . '/bootstrap/providers.php';
    $providerManager->register(is_array($providerClasses) ? $providerClasses : []);
    $providerManager->boot();

    $logger = $container->get(Logger::class);
    $handler = new ExceptionHandler($logger, (bool) $config->get('app.debug', false));
    $handler->register();

    return [
        'container' => $container,
        'provider_manager' => $providerManager,
        'config' => $config,
        'logger' => $logger,
    ];
}
