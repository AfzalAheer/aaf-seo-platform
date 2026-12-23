<?php
declare(strict_types=1);
namespace App\Tools\Text;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class LoremIpsum extends AbstractTool { public function __construct(){parent::__construct('lorem-ipsum','Lorem Ipsum Generator');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
