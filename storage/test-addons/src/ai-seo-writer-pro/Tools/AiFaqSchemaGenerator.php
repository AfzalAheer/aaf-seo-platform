<?php

declare(strict_types=1);

namespace Addons\AiSeoWriterPro\Tools;

final class AiFaqSchemaGenerator
{
    public function execute(array $input): array
    {
        return ['tool' => 'AI FAQ Schema Generator', 'input' => $input];
    }
}
