<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\AddonMarketplaceCatalog;

final class MarketplaceController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        try {
            $marketplace = (new AddonMarketplaceCatalog(
                dirname(__DIR__, 3) . '/storage/addons/marketplace'
            ))->snapshot();
            $error = null;
        } catch (\Throwable $exception) {
            $marketplace = [
                'configured' => false,
                'source' => 'unavailable',
                'updated_at' => null,
                'products' => [],
                'message' => 'The cached catalog could not be loaded safely.',
            ];
            $error = $exception->getMessage();
            error_log('[AAF marketplace] Catalog unavailable: ' . $error);
        }

        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/marketplace.php';
        return $this->html('Add-on Marketplace', 'marketplace', (string) ob_get_clean());
    }
}
