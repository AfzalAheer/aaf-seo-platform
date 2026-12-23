<?php

/**
 * app/Tools/Text/CaseConverter.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Text;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * CaseConverter class implementation.
 */
final class CaseConverter extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('case-converter', 'Case Converter');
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
            ['name' => 'case', 'label' => 'Case style', 'type' => 'select']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if(trim($text)==='')return new ToolResult(false,[],['Text is required.']);$case=(string)($input['case']??'upper');$output=match($case){'lower'=>mb_strtolower($text),'title'=>mb_convert_case($text,MB_CASE_TITLE,'UTF-8'),'sentence'=>ucfirst(mb_strtolower($text)),default=>mb_strtoupper($text)};
        return new ToolResult(true,['output'=>$output,'metrics'=>[['Input characters',strlen($text)],['Output characters',strlen($output)],['Mode',$case]],'snippet'=>$output],[]);
    }
}
