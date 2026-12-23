<?php

/**
 * app/Tools/Seo/CanonicalUrlGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * CanonicalUrlGenerator class implementation.
 */
final class CanonicalUrlGenerator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('canonical-url-generator', 'Canonical URL Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'url', 'label' => 'Page URL', 'type' => 'url'],
            ['name' => 'indexable', 'label' => 'Indexable', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $url=trim((string)($input['url']??''));if(filter_var($url,FILTER_VALIDATE_URL)===false)return new ToolResult(false,[],['A valid absolute page URL is required.']);$canonical='<link rel="canonical" href="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'">';$indexable=isset($input['indexable'])&&$input['indexable']!==''&&$input['indexable']!==false;
        $inspection=SeoHttpSupport::inspect($url);
        $warnings=!str_starts_with($url,'https://')?['Canonical URL is not HTTPS.']:[];if(($inspection['status']??0)>=400)$warnings[]='Target URL returned HTTP '.$inspection['status'].'.';
        return new ToolResult(true,['canonical'=>$canonical,'indexable'=>$indexable,'http'=>$inspection,'table'=>[['URL',$url],['Indexable',$indexable?'Yes':'No'],['HTTPS',str_starts_with($url,'https://')?'Yes':'No'],['HTTP status',$inspection['status']??0]],'warnings'=>$warnings,'snippet'=>$canonical,'download'=>['filename'=>'canonical.html','mime'=>'text/html','content'=>$canonical]],[]);
    }
}
