<?php

/**
 * app/Tools/Developer/JsonFormatter.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Developer;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * JsonFormatter class implementation.
 */
final class JsonFormatter extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('json-formatter', 'JSON Formatter');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'JSON', 'type' => 'textarea'],
            ['name' => 'indent', 'label' => 'Indentation', 'type' => 'number']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if(trim($text)==='')return new ToolResult(false,[],['JSON source is required.']);$decoded=json_decode($text,true);if(json_last_error()!==JSON_ERROR_NONE)return new ToolResult(false,[],['Invalid JSON: '.json_last_error_msg()]);$indent=max(2,min(8,(int)($input['indent']??2)));$formatted=json_encode($decoded,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);$formatted=preg_replace_callback('/^( +)/m',static function($m)use($indent){return str_repeat(' ', $indent * intdiv(strlen($m[1]), 2)); }, $formatted)??$formatted;
        return new ToolResult(true,['formatted'=>$formatted,'metrics'=>[['Bytes',strlen($text)],['Formatted bytes',strlen($formatted)],['Top-level type',is_array($decoded)?'Array/Object':'Scalar']],'snippet'=>$formatted],[]);
    }
}
