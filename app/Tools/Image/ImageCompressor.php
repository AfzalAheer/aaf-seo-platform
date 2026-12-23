<?php

/**
 * app/Tools/Image/ImageCompressor.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Image;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * ImageCompressor class implementation.
 */
final class ImageCompressor extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('image-compressor', 'Image Compressor');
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
            ['name' => 'quality', 'label' => 'Compression quality', 'type' => 'range'],
            ['name' => 'format', 'label' => 'Output format', 'type' => 'select'],
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        [$image,$error]=ImageToolSupport::source($input);if($error!==null)return new ToolResult(false,[],[$error]);$quality=max(1,min(100,(int)($input['quality']??82)));$format=(string)($input['format']??'jpeg');if(!in_array($format,['png','jpeg','webp'],true))$format='jpeg';[$url,$saveError]=ImageToolSupport::save($image,$format,$quality,'compressed');if($saveError)return new ToolResult(false,[],[$saveError]);$target=dirname(__DIR__,3).'/public'.$url;$bytes=is_file($target)?filesize($target):0;
        return new ToolResult(true,['output'=>$url,'download'=>$url,'metrics'=>[['Quality',$quality],['Output bytes',$bytes],['Format',strtoupper($format)]],'table'=>[['Property','Value'],['Quality',$quality],['Bytes',$bytes],['Format',$format]],'warnings'=>$quality<50?['Low quality may introduce visible compression artifacts.']:[],'snippet'=>$url],[]);    }
}
