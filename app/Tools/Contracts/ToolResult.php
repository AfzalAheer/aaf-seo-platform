<?php

declare(strict_types=1);

namespace App\Tools\Contracts;

final class ToolResult
{
    public function __construct(
        public readonly bool $success,
        public readonly array $data = [],
        public readonly array $errors = []
    ) {
    }

    public function toArray(): array
    {
        return ['success' => $this->success, 'data' => $this->data, 'errors' => $this->errors];
    }
}
