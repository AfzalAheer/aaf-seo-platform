<?php

/**
 * app/Tools/Seo/SitemapBuilder.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * SitemapBuilder class implementation.
 */
final class SitemapBuilder extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('sitemap-builder', 'Sitemap Builder');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'urls', 'label' => 'URLs (one per line)', 'type' => 'textarea'],
            ['name' => 'changefreq', 'label' => 'Change frequency', 'type' => 'select'],
            ['name' => 'priority', 'label' => 'Priority', 'type' => 'number']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $rawUrls=$input['urls']??'';$urls=is_array($rawUrls)?$rawUrls:(preg_split('/[\r\n]+/',(string)$rawUrls)?:[]); $valid=[];$warnings=[];$invalid=[];
        foreach($urls as$url){$url=trim($url);if($url==='')continue;if(filter_var($url,FILTER_VALIDATE_URL)===false){$invalid[]=$url;}else{$valid[]=$url;}}
        if($valid===[])return new ToolResult(false,[],['Add at least one valid absolute URL.']);
        $priority=(float)($input['priority']??0.5);if($priority<0||$priority>1)$priority=0.5;$freq=(string)($input['changefreq']??'weekly');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($valid as $url) {
            $xml .= '  <url><loc>' . htmlspecialchars($url) . '</loc><changefreq>' . htmlspecialchars($freq) . '</changefreq><priority>' . number_format($priority, 1, '.', '') . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>' . "\n";
        if($invalid) $warnings[]='Ignored '.count($invalid).' invalid URL(s).';
        return new ToolResult(true,['xml'=>$xml,'table'=>array_map(static fn($u)=>['url'=>$u,'priority'=>$priority,'changefreq'=>$freq],$valid),'metrics'=>[['Valid URLs',count($valid)],['Invalid URLs',count($invalid)],['Priority',$priority]],'warnings'=>$warnings,'download'=>['filename'=>'sitemap.xml','mime'=>'application/xml','content'=>$xml]],[]);
    }
}
