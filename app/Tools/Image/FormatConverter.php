<?php

/**
 * app/Tools/Image/FormatConverter.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Image;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * FormatConverter class implementation.
 */
final class FormatConverter extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('format-converter', 'Format Converter');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'path', 'label' => 'Source image', 'type' => 'file'],
            ['name' => 'format', 'label' => 'Target format', 'type' => 'select'],
            ['name' => 'quality', 'label' => 'Output quality', 'type' => 'range'],
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        [$image,$error]=ImageToolSupport::source($input);if($error!==null)return new ToolResult(false,[],[$error]);$format=(string)($input['format']??'png');if(!in_array($format,['png','jpeg','webp'],true))return new ToolResult(false,[],['Target format must be PNG, JPEG, or WebP.']);[$url,$saveError]=ImageToolSupport::save($image,$format,max(1,min(100,(int)($input['quality']??90))),'converted');if($saveError)return new ToolResult(false,[],[$saveError]);
        return new ToolResult(true,['output'=>$url,'download'=>$url,'metrics'=>[['Source',getimagesize(ImageToolSupport::source($input)[2]??'')[2]??'unknown'],['Target',$format],['Quality',(int)($input['quality']??90)]],'table'=>[['Property','Value'],['Target format',$format]],'snippet'=>$url],[]);    }
}
