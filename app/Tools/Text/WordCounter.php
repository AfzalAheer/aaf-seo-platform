<?php

/**
 * app/Tools/Text/WordCounter.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Text;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * WordCounter class implementation.
 */
final class WordCounter extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('word-counter', 'Word Counter');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Text', 'type' => 'textarea']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??''); if(trim($text)==='')return new ToolResult(false,[],['Text is required. Paste or type content to analyze.']);
        $words=preg_split('/\s+/u',trim($text))?:[];$characters=strlen($text);$sentences=max(1,preg_match_all('/[.!?](?:\s|$)/',$text));$lines=max(1,count(preg_split('/
|
|
/',$text)?:[]));
        return new ToolResult(true,['metrics'=>[['Words',count($words)],['Characters',$characters],['Characters excluding spaces',strlen(preg_replace('/\s+/','',$text))],['Sentences',$sentences],['Lines',$lines],['Reading minutes',max(1,ceil(count($words)/225))]],'table'=>[['Metric','Value'],['Words',count($words)],['Characters',$characters],['Lines',$lines]],'snippet'=>$text,'warnings'=>count($words)>5000?['Large document: review processing limits.']:[]],[]);
    }
}
