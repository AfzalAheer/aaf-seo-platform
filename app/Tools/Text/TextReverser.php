<?php

/**
 * app/Tools/Text/TextReverser.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Text;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * TextReverser class implementation.
 */
final class TextReverser extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('text-reverser', 'Text Reverser');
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
            ['name' => 'reverse_lines', 'label' => 'Reverse lines', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if(trim($text)==='')return new ToolResult(false,[],['Text is required.']);$out=!empty($input['reverse_lines'])?implode("
",array_reverse(preg_split('/
|
|
/',$text)?:[])):strrev($text);
        return new ToolResult(true,['output'=>$out,'metrics'=>[['Input characters',strlen($text)],['Output characters',strlen($out)],['Lines',substr_count($text,"
")+1]],'snippet'=>$out],[]);
    }
}
