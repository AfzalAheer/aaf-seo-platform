<?php

/**
 * app/Tools/Developer/HashGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Developer;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * HashGenerator class implementation.
 */
final class HashGenerator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('hash-generator', 'Hash Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Source text', 'type' => 'textarea'],
            ['name' => 'algorithms', 'label' => 'Algorithms', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if($text==='')return new ToolResult(false,[],['Source text is required.']);$rows=[['MD5',md5($text)],['SHA-1',sha1($text)],['SHA-256',hash('sha256',$text)],['SHA-512',hash('sha512',$text)],['SHA-384',hash('sha384',$text)]];$out=implode("
",array_map(static fn($r)=>$r[0].': '.$r[1],$rows));
        return new ToolResult(true,['hashes'=>$rows,'table'=>$rows,'metrics'=>[['Algorithms',count($rows)],['Bytes',strlen($text)]],'snippet'=>$out,'download'=>['filename'=>'hashes.txt','mime'=>'text/plain','content'=>$out]],[]);
    }
}
