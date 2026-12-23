<?php

declare(strict_types=1);

use AAF\Http\MiddlewarePipeline;
use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Http\Router;
use AAF\Security\SecurityManager;
use AAF\Support\ConfigManager;
use App\Services\AnalyticsService;
use App\Services\RedirectManager;

$basePath = dirname(__DIR__);

require $basePath . '/vendor/autoload.php';
require $basePath . '/bootstrap/app.php';

$boot = bootAAF($basePath);
/** @var \AAF\Container\Container $container */
$container = $boot['container'];
/** @var ConfigManager $config */
$config = $boot['config'];
/** @var Request $request */
$request = Request::fromGlobals();
/** @var SecurityManager $security */
$security = $container->get(SecurityManager::class);
/** @var Router $router */
$router = $container->get(Router::class);
/** @var MiddlewarePipeline $pipeline */
$pipeline = $container->get(MiddlewarePipeline::class);

$security->configureSecureSession($request);
$security->applyHttpHeaders($request);

if (str_starts_with($request->path(), '/install') && is_file($basePath . '/storage/install.lock')) {
    (new Response())->status(403)->json(['error' => 'Installation is locked'])->send();
    exit;
}

require $basePath . '/routes/api.php';
require $basePath . '/routes/web.php';
require $basePath . '/routes/admin.php';

(new AnalyticsService($basePath . '/storage/analytics/events.json'))->record($request->path());
$redirectManager = new RedirectManager($basePath . '/storage/cache/redirects.json');
$redirect = $redirectManager->find($request->path());
if ($redirect !== null) {
    (new Response())->status((int) $redirect['status'])->header('Location', (string) $redirect['target'])->send();
    exit;
}

$response = $pipeline->run($request, static fn(Request $request): Response => $router->dispatch($request));
$response->send();
