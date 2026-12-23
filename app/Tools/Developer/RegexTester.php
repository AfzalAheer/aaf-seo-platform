<?php

/**
 * app/Tools/Developer/RegexTester.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Developer;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * RegexTester class implementation.
 */
final class RegexTester extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('regex-tester', 'Regex Tester');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'pattern', 'label' => 'Regular expression', 'type' => 'text'],
            ['name' => 'text', 'label' => 'Test text', 'type' => 'textarea'],
            ['name' => 'global', 'label' => 'Global matching', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $pattern=(string)($input['pattern']??'');$text=(string)($input['text']??'');if($pattern==='')return new ToolResult(false,[],['Regular expression is required.']);if($text==='')return new ToolResult(false,[],['Test text is required.']);$ok=@preg_match($pattern,$text,$first);if($ok===false)return new ToolResult(false,[],['Invalid regular expression: '.preg_last_error_msg()]);preg_match_all($pattern,$text,$all,PREG_SET_ORDER);$rows=[];foreach($all as$i=>$match){$rows[]=['match'=>$match[0]??'', 'position'=>$i+1,'captures'=>array_slice($match,1)];}
        return new ToolResult(true,['matches'=>$rows,'metrics'=>[['Matches',count($rows)],['Input characters',strlen($text)],['Pattern length',strlen($pattern)]],'table'=>array_map(static fn($r)=>['Match',$r['match']],$rows),'snippet'=>json_encode($rows,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)],[]);
    }
}
