<?php

/**
 * app/Tools/Image/ImageCropper.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Image;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * ImageCropper class implementation.
 */
final class ImageCropper extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('image-cropper', 'Image Cropper');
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
            ['name' => 'x', 'label' => 'X offset', 'type' => 'number'],
            ['name' => 'y', 'label' => 'Y offset', 'type' => 'number'],
            ['name' => 'width', 'label' => 'Crop width', 'type' => 'number'],
            ['name' => 'height', 'label' => 'Crop height', 'type' => 'number'],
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
        [$image,$error]=ImageToolSupport::source($input);if($error!==null)return new ToolResult(false,[],[$error]);$x=max(0,(int)($input['x']??0));$y=max(0,(int)($input['y']??0));$width=max(1,(int)($input['width']??imagesx($image)));$height=max(1,(int)($input['height']??imagesy($image)));if($x+$width>imagesx($image)||$y+$height>imagesy($image))return new ToolResult(false,[],['Crop rectangle exceeds the source image bounds.']);$cropped=imagecrop($image,['x'=>$x,'y'=>$y,'width'=>$width,'height'=>$height]);if($cropped===false)return new ToolResult(false,[],['GD could not create the crop.']);$format=(string)($input['format']??'png');if(!in_array($format,['png','jpeg','webp'],true))$format='png';[$url,$saveError]=ImageToolSupport::save($cropped,$format,(int)($input['quality']??90),'cropped');if($saveError)return new ToolResult(false,[],[$saveError]);
        return new ToolResult(true,['output'=>$url,'download'=>$url,'metrics'=>[['X',$x],['Y',$y],['Output',$width.'x'.$height]],'table'=>[['Property','Value'],['X',$x],['Y',$y],['Width',$width],['Height',$height]],'snippet'=>$url],[]);    }
}
