<?php

/**
 * app/Tools/Seo/SlugGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * SlugGenerator class implementation.
 */
final class SlugGenerator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('slug-generator', 'Slug Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Source text', 'type' => 'text'],
            ['name' => 'separator', 'label' => 'Separator', 'type' => 'select'],
            ['name' => 'lowercase', 'label' => 'Lowercase', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=trim((string)($input['text']??'')); if($text==='')return new ToolResult(false,[],['Source text is required.']);
        $separator=(string)($input['separator']??'-');if(!in_array($separator,['-','_'],true))$separator='-';$lower=($input['lowercase']??'1')!=='';
        $slug=preg_replace('/[^\pL\pN]+/u',' ', $text);$slug=preg_replace('/\s+/u',' ',trim($slug)); if($lower)$slug=mb_strtolower($slug); $slug=str_replace(' ', $separator,$slug);
        $ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$slug);if(is_string($ascii))$slug=$ascii;$slug=preg_replace('/[^A-Za-z0-9_-]+/','',$slug);$slug=trim($slug,'-_');
        return new ToolResult(true,['slug'=>$slug,'metrics'=>[['Characters',strlen($slug)],['Words',str_word_count($text)],['Separator',$separator]],'warnings'=>strlen($slug)>150?['Slug exceeds 150 characters.']:[],'snippet'=>$slug],[]);
    }
}
