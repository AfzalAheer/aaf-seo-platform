<?php

declare(strict_types=1);

namespace App\Tools\Contracts;

interface ToolInterface
{
    public function slug(): string;
    public function name(): string;
    public function execute(array $input): ToolResult;
}
