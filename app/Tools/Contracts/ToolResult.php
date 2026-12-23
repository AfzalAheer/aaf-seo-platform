<?php

/**
 * app/Tools/Contracts/ToolResult.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Contracts;

/**
 * ToolResult class implementation.
 */
final class ToolResult
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(
        public readonly bool $success,
        public readonly array $data = [],
        public readonly array $errors = []
    ) {
    }

    /**
     * Execute the toArray operation.
     *
     * @return mixed
     */
    public function toArray(): array
    {
        return ['success' => $this->success, 'data' => $this->data, 'errors' => $this->errors];
    }
}
