<?php
declare(strict_types=1);
namespace App\Tools\Calculator;
use App\Tools\Contracts\AbstractTool; use App\Tools\Contracts\ToolResult; use App\Tools\ToolProcessor;
final class PercentageCalculator extends AbstractTool { public function __construct(){parent::__construct('percentage-calculator','Percentage Calculator');} protected function run(array $input): ToolResult{return ToolProcessor::process($this->slug(),$input);} }
