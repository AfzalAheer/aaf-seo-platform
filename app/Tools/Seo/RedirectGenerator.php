<?php

/**
 * app/Tools/Seo/RedirectGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * RedirectGenerator class implementation.
 */
final class RedirectGenerator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('redirect-generator', 'Redirect Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'source', 'label' => 'Source path', 'type' => 'text'],
            ['name' => 'target', 'label' => 'Target URL', 'type' => 'text'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select'],
            ['name' => 'preserve_query', 'label' => 'Preserve query', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $source=trim((string)($input['source']??''));$target=trim((string)($input['target']??''));$status=(string)($input['status']??'301');if(!str_starts_with($source,'/'))return new ToolResult(false,[],['Source must be a root-relative path beginning with /.']);if($target==='')return new ToolResult(false,[],['Target URL or path is required.']);if(!in_array($status,['301','302'],true))return new ToolResult(false,[],['Status must be 301 or 302.']);
        $query=(isset($input['preserve_query'])&&$input['preserve_query'])?' [preserve-query]':'';$rule="Redirect $status \"$source\" \"$target\"$query";
        return new ToolResult(true,['rule'=>$rule,'table'=>[['Source',$source],['Target',$target],['Status',$status],['Query preservation',$query?'Enabled':'Disabled']],'warnings'=>$status==='302'?['302 redirects are normally temporary.']:[],'snippet'=>$rule,'download'=>['filename'=>'redirects.txt','mime'=>'text/plain','content'=>$rule]],[]);
    }
}
