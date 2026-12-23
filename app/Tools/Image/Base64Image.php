<?php

/**
 * app/Tools/Image/Base64Image.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Image;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * Base64Image class implementation.
 */
final class Base64Image extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('base64-image', 'Base64 Image');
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
            ['name' => 'data_url', 'label' => 'Return data URL', 'type' => 'checkbox'],
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $source=(string)($input['path']??$input['file']??'');
        if ($source !== '') {
            $candidate=str_starts_with($source,'/')?$source:dirname(__DIR__,3).'/'.ltrim($source,'/');
            $real=realpath($candidate);
            if ($real!==false && is_file($real)) {
                $mime=(string)(mime_content_type($real)?:'application/octet-stream');
                if (!str_starts_with($mime,'image/')) return new ToolResult(false,[],['Selected file is not an image.']);
                $encoded=base64_encode((string)file_get_contents($real));
                $output=!empty($input['data_url'])?'data:'.$mime.';base64,'.$encoded:$encoded;
            } else {
                return new ToolResult(false,[],['Choose a readable image file.']);
            }
        } else {
            $raw=(string)($input['text']??'');
            if ($raw==='') return new ToolResult(false,[],['Choose an image file or provide Base64 source text.']);
            $mime='application/octet-stream';
            $bytes=strlen($raw);
            $encoded=base64_encode($raw);
            $output=!empty($input['data_url'])?'data:'.$mime.';base64,'.$encoded:$encoded;
        }
        $bytes = isset($bytes) ? $bytes : filesize($real);
        return new ToolResult(true,['base64'=>$output,'mime'=>$mime,'metrics'=>[['Bytes',$bytes],['Encoded characters',strlen($output)],['Data URL',!empty($input['data_url'])?'Yes':'No']],'table'=>[['Property','Value'],['MIME',$mime],['Source bytes',$bytes]],'snippet'=>$output,'download'=>['filename'=>'image-base64.txt','mime'=>'text/plain','content'=>$output]],[]);    }
}
