<?php

declare(strict_types=1);

namespace Addons\AiSeoWriterPro;

use AAF\Events\HookManager;

final class AddonServiceProvider
{
    public function register(HookManager $hooks): void
    {
        $hooks->addFilter('aaf.tools.register', static function (array $tools): array {
            $tools[] = [
                'slug' => 'ai-meta-rewriter',
                'name' => 'AI Meta Rewriter',
                'provider' => 'ai-seo-writer-pro',
                'entry' => 'Tools/AiMetaRewriter.php',
            ];
            $tools[] = [
                'slug' => 'ai-blog-outline-generator',
                'name' => 'AI Blog Outline Generator',
                'provider' => 'ai-seo-writer-pro',
                'entry' => 'Tools/AiBlogOutlineGenerator.php',
            ];
            $tools[] = [
                'slug' => 'ai-faq-schema-generator',
                'name' => 'AI FAQ Schema Generator',
                'provider' => 'ai-seo-writer-pro',
                'entry' => 'Tools/AiFaqSchemaGenerator.php',
            ];
            return $tools;
        });
        $hooks->addAction('aaf.admin.menu', static function (array &$menu): void {
            $menu[] = ['label' => 'AI SEO Writer Pro', 'url' => '/admin/addons/ai-seo-writer-pro', 'icon' => 'sparkles'];
        });
    }

    public function settings(): array
    {
        return [
            'provider' => 'openai',
            'openai_endpoint' => 'https://api.openai.com/v1/chat/completions',
            'gemini_endpoint' => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
            'api_key' => '',
            'model' => '',
        ];
    }
}
