<?php

/**
 * core/Performance/ImageOptimizer.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Performance;
use RuntimeException;
/**
 * ImageOptimizer class implementation.
 */
final class ImageOptimizer {
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $outputDirectory){if(!is_dir($outputDirectory)){mkdir($outputDirectory,0700,true);} }
    /**
     * Execute the optimize operation.
     *
     * @return mixed
     */
    public function optimize(string $source,array $sizes=[320,640,1280]): array{
        if(!is_file($source)||!extension_loaded('gd')){throw new RuntimeException('Image or GD unavailable');}
        $image=@imagecreatefromstring((string)file_get_contents($source));if($image===false){throw new RuntimeException('Invalid image');}
        $w=imagesx($image);$h=imagesy($image);$base=pathinfo($source,PATHINFO_FILENAME);$outputs=[];
        foreach($sizes as $width){$width=min((int)$width,$w);$height=(int)round($h*$width/$w);$canvas=imagecreatetruecolor($width,$height);imagecopyresampled($canvas,$image,0,0,0,0,$width,$height,$w,$h);
            $webp=rtrim($this->outputDirectory,'/').'/'.$base.'-'.$width.'.webp';imagewebp($canvas,$webp,82);$outputs[$width]=['webp'=>'/'.basename(rtrim($this->outputDirectory,'/')).'/'.basename($webp)];
            if(function_exists('imageavif')){$avif=rtrim($this->outputDirectory,'/').'/'.$base.'-'.$width.'.avif';imageavif($canvas,$avif,50);$outputs[$width]['avif']='/'.basename(rtrim($this->outputDirectory,'/')).'/'.basename($avif);} imagedestroy($canvas);}
        imagedestroy($image);return $outputs;
    }
}
