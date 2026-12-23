<?php
declare(strict_types=1);
namespace App\Tools\Developer;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class HashGenerator extends AbstractTool { public function __construct(){parent::__construct('hash-generator','Hash Generator');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
