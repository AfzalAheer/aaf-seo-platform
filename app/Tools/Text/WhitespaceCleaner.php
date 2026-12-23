<?php

/**
 * app/Tools/Text/WhitespaceCleaner.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Text;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * WhitespaceCleaner class implementation.
 */
final class WhitespaceCleaner extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('whitespace-cleaner', 'Whitespace Cleaner');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Text', 'type' => 'textarea'],
            ['name' => 'trim_lines', 'label' => 'Trim each line', 'type' => 'checkbox'],
            ['name' => 'collapse_spaces', 'label' => 'Collapse spaces', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if(trim($text)==='')return new ToolResult(false,[],['Text is required.']);$out=$text;if(!empty($input['collapse_spaces']))$out=preg_replace('/[ 	]+/',' ', $out)??$out;if(!empty($input['trim_lines'])){$lines=preg_split('/
|
|
/',$out)?:[];$out=implode("
",array_map('trim',$lines));}$out=preg_replace('/
{3,}/',"

",$out)??$out;
        return new ToolResult(true,['output'=>$out,'metrics'=>[['Before characters',strlen($text)],['After characters',strlen($out)],['Characters removed',max(0,strlen($text)-strlen($out))]],'snippet'=>$out],[]);
    }
}
