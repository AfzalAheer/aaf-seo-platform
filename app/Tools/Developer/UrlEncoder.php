<?php

/**
 * app/Tools/Developer/UrlEncoder.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Developer;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * UrlEncoder class implementation.
 */
final class UrlEncoder extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('url-encoder', 'URL Encoder/Decoder');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Value', 'type' => 'text'],
            ['name' => 'mode', 'label' => 'Operation', 'type' => 'select']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if($text==='')return new ToolResult(false,[],['Value is required.']);$mode=(string)($input['mode']??'encode');$output=$mode==='decode'?rawurldecode($text):rawurlencode($text);
        return new ToolResult(true,['output'=>$output,'table'=>[['Operation',$mode],['Input bytes',strlen($text)],['Output bytes',strlen($output)]],'metrics'=>[['Input characters',strlen($text)],['Output characters',strlen($output)]],'snippet'=>$output],[]);
    }
}
