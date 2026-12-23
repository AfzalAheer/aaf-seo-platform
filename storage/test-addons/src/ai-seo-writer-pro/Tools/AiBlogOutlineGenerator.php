<?php

declare(strict_types=1);

namespace Addons\AiSeoWriterPro\Tools;

final class AiBlogOutlineGenerator
{
    public function execute(array $input): array
    {
        return ['tool' => 'AI Blog Outline Generator', 'input' => $input];
    }
}
