<?php

declare(strict_types=1);

namespace Addons\AiSeoWriterPro\Tools;

final class AiMetaRewriter
{
    public function execute(array $input): array
    {
        return ['tool' => 'AI Meta Rewriter', 'input' => $input];
    }
}
