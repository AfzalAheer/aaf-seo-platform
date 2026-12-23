<?php

/**
 * app/Tools/Seo/RobotsTxtGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * RobotsTxtGenerator class implementation.
 */
final class RobotsTxtGenerator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('robots-txt-generator', 'Robots.txt Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'agent', 'label' => 'User-agent', 'type' => 'text'],
            ['name' => 'allow', 'label' => 'Allow paths', 'type' => 'textarea'],
            ['name' => 'disallow', 'label' => 'Disallow paths', 'type' => 'textarea'],
            ['name' => 'sitemap', 'label' => 'Sitemap URL', 'type' => 'url']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $agent=trim((string)($input['agent'] ?? '*')); if($agent==='') return new ToolResult(false,[],['User-agent is required.']);
        $allows=preg_split('/[\r\n]+/',(string)($input['allow'] ?? '/')) ?: []; $disallows=preg_split('/[\r\n]+/',(string)($input['disallow'] ?? '')) ?: [];
        $lines=["User-agent: $agent"];
        foreach($allows as$v){if(trim($v)!=='')$lines[]='Allow: '.trim($v);} foreach($disallows as$v){if(trim($v)!=='')$lines[]='Disallow: '.trim($v);} if(trim((string)($input['sitemap']??''))!=='')$lines[]='Sitemap: '.trim((string)$input['sitemap']);
        $out=implode("\n",$lines)."\n";
        return new ToolResult(true,['output'=>$out,'metrics'=>[['Allow rules',count(array_filter($allows))],['Disallow rules',count(array_filter($disallows))],['Lines',count($lines)]],'warnings'=>empty($disallows)?['No disallow rules were provided.']:[],'download'=>['filename'=>'robots.txt','mime'=>'text/plain','content'=>$out]],[]);
    }
}
