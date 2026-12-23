<?php
declare(strict_types=1);
namespace App\Tools\Text;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class TextReverser extends AbstractTool { public function __construct(){parent::__construct('text-reverser','Text Reverser');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
