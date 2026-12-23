<?php

/**
 * app/Tools/Image/ImageResizer.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Image;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * ImageResizer class implementation.
 */
final class ImageResizer extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('image-resizer', 'Image Resizer');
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
            ['name' => 'width', 'label' => 'Maximum width', 'type' => 'number'],
            ['name' => 'height', 'label' => 'Maximum height', 'type' => 'number'],
            ['name' => 'preserve_ratio', 'label' => 'Preserve aspect ratio', 'type' => 'checkbox'],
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
        [$image,$error]=ImageToolSupport::source($input); if($error!==null)return new ToolResult(false,[],[$error]);
        $width=max(1,(int)($input['width']??imagesx($image)));$height=max(1,(int)($input['height']??imagesy($image)));$sourceWidth=imagesx($image);$sourceHeight=imagesy($image);if(!empty($input['preserve_ratio'])){$ratio=min($width/$sourceWidth,$height/$sourceHeight);$width=max(1,(int)round($sourceWidth*$ratio));$height=max(1,(int)round($sourceHeight*$ratio));}
        $output=imagecreatetruecolor($width,$height);imagealphablending($output,false);imagesavealpha($output,true);$transparent=imagecolorallocatealpha($output,0,0,0,127);imagefilledrectangle($output,0,0,$width,$height,$transparent);imagecopyresampled($output,$image,0,0,0,0,$width,$height,$sourceWidth,$sourceHeight);
        $format=(string)($input['format']??'png');if(!in_array($format,['png','jpeg','webp'],true))$format='png';[$url,$saveError]=ImageToolSupport::save($output,$format,(int)($input['quality']??90),'resized');if($saveError)return new ToolResult(false,[],[$saveError]);
        return new ToolResult(true,['output'=>$url,'download'=>$url,'metrics'=>[['Source',imagesx($image).'x'.imagesy($image)],['Output',$width.'x'.$height],['Format',strtoupper($format)]],'table'=>[['Property','Value'],['Source width',$sourceWidth],['Source height',$sourceHeight],['Output width',$width],['Output height',$height]],'snippet'=>$url],[]);
    }
}
