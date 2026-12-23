<?php
declare(strict_types=1);
namespace App\Tools\Text;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class RemoveDuplicates extends AbstractTool { public function __construct(){parent::__construct('remove-duplicates','Remove Duplicate Lines');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
