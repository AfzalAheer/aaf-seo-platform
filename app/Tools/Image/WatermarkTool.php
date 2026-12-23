<?php
declare(strict_types=1);
namespace App\Tools\Image;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class WatermarkTool extends AbstractTool { public function __construct(){parent::__construct('watermark-tool','Watermark Tool');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
