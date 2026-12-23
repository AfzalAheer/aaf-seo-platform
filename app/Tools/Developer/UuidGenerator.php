<?php

/**
 * app/Tools/Developer/UuidGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Developer;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * UuidGenerator class implementation.
 */
final class UuidGenerator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('uuid-generator', 'UUID Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'count', 'label' => 'Number of UUIDs', 'type' => 'number'],
            ['name' => 'uppercase', 'label' => 'Uppercase', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $count=max(1,min(100,(int)($input['count']??1)));$uuids=[];for($i=0;$i<$count;$i++){$hex=str_replace('.','',sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',mt_rand(0,65535),mt_rand(0,65535),mt_rand(0,65535),mt_rand(16384,20479),mt_rand(32768,49151),mt_rand(0,65535),mt_rand(0,65535),mt_rand(0,65535)));$uuids[]=!empty($input['uppercase'])?strtoupper($hex):$hex;}$out=implode("
",$uuids);
        return new ToolResult(true,['uuids'=>$uuids,'table'=>array_map(static fn($u)=>['UUID',$u],$uuids),'metrics'=>[['Generated',$count]],'snippet'=>$out,'download'=>['filename'=>'uuids.txt','mime'=>'text/plain','content'=>$out]],[]);
    }
}
