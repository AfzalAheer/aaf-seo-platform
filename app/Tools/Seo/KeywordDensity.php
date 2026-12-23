<?php
declare(strict_types=1);
namespace App\Tools\Seo;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class KeywordDensity extends AbstractTool { public function __construct(){parent::__construct('keyword-density','Keyword Density Checker');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
