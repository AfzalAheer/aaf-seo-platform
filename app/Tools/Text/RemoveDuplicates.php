<?php

/**
 * app/Tools/Text/RemoveDuplicates.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Text;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * RemoveDuplicates class implementation.
 */
final class RemoveDuplicates extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('remove-duplicates', 'Remove Duplicate Lines');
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
            ['name' => 'case_sensitive', 'label' => 'Case sensitive', 'type' => 'checkbox'],
            ['name' => 'preserve_empty', 'label' => 'Preserve empty lines', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if(trim($text)==='')return new ToolResult(false,[],['Text is required.']);$lines=preg_split('/
|
|
/',$text)?:[];$seen=[];$out=[];foreach($lines as$line){$key=!empty($input['case_sensitive'])?$line:mb_strtolower($line);if(!$key&&empty($input['preserve_empty']))continue;if(isset($seen[$key]))continue;$seen[$key]=true;$out[]=$line;}$result=implode("
",$out);
        return new ToolResult(true,['output'=>$result,'metrics'=>[['Input lines',count($lines)],['Unique lines',count($out)],['Removed',count($lines)-count($out)]],'warnings'=>count($lines)-count($out)>100?['More than 100 duplicate lines were removed.']:[],'snippet'=>$result],[]);
    }
}
