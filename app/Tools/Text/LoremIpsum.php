<?php

/**
 * app/Tools/Text/LoremIpsum.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Text;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * LoremIpsum class implementation.
 */
final class LoremIpsum extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('lorem-ipsum', 'Lorem Ipsum Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'paragraphs', 'label' => 'Paragraph count', 'type' => 'number'],
            ['name' => 'sentences', 'label' => 'Sentences per paragraph', 'type' => 'number']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $paragraphs=max(1,min(20,(int)($input['paragraphs']??3)));$sentences=max(1,min(12,(int)($input['sentences']??4)));$base=['Lorem ipsum dolor sit amet, consectetur adipiscing elit.','Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.','Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.','Duis aute irure dolor in reprehenderit voluptate velit esse cillum dolore.'];$parts=[];for($p=0;$p<$paragraphs;$p++){for($i=0;$i<$sentences;$i++){$parts[$p]=($parts[$p]??'').$base[$i%count($base)].' ';}$parts[$p]=trim($parts[$p]);}$out=implode("

",$parts);
        return new ToolResult(true,['output'=>$out,'metrics'=>[['Paragraphs',$paragraphs],['Sentences',$paragraphs*$sentences],['Words',str_word_count($out)]],'snippet'=>$out,'download'=>['filename'=>'lorem-ipsum.txt','mime'=>'text/plain','content'=>$out]],[]);
    }
}
