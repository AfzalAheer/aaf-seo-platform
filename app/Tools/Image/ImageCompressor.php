<?php
declare(strict_types=1);
namespace App\Tools\Image;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class ImageCompressor extends AbstractTool { public function __construct(){parent::__construct('image-compressor','Image Compressor');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
