<?php

/**
 * app/Tools/Contracts/ToolInterface.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Contracts;

/**
 * ToolInterface interface implementation.
 */
interface ToolInterface
{
    /**
     * Execute the slug operation.
     *
     * @return mixed
     */
    public function slug(): string;
    /**
     * Execute the name operation.
     *
     * @return mixed
     */
    public function name(): string;
    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array;
    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult;
}
