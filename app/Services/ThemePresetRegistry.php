<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class ThemePresetRegistry
{
    /** @var array<string,array{label:string,description:string,sections:list<array<string,mixed>>}> */
    private const PRESETS = [
        'default' => [
            'label' => 'Default Studio',
            'description' => 'Balanced homepage with a notice, feature grid, benefit list and call to action.',
            'sections' => [
                ['type' => 'notice', 'title' => 'Your practical SEO workspace', 'body' => 'A clear collection of tools for everyday website and content workflows.'],
                ['type' => 'feature_grid', 'title' => 'Explore the tool collection', 'body' => 'Move from quick checks to deeper optimization tasks in one workspace.', 'items' => ['Technical SEO checks', 'Content optimization', 'Website performance']],
                ['type' => 'bullet_list', 'title' => 'Designed for focused work', 'body' => 'Keep common workflows straightforward and accessible.', 'items' => ['Clear inputs and results', 'Responsive layouts', 'Privacy-conscious defaults']],
                ['type' => 'call_to_action', 'title' => 'Choose your next tool', 'body' => 'Browse the directory and open the tool that fits your task.', 'cta_label' => 'Browse tools', 'cta_url' => '/tools'],
            ],
        ],
        'extended' => [
            'label' => 'Default Extended',
            'description' => 'Long-form homepage with extra explanation and grouped benefits.',
            'sections' => [
                ['type' => 'notice', 'title' => 'A complete SEO toolkit', 'body' => 'Use practical utilities to review, improve and maintain your website.'],
                ['type' => 'feature_grid', 'title' => 'Technical workflows', 'body' => 'Review common technical signals and page-level details.', 'items' => ['Metadata checks', 'Robots and sitemap helpers', 'Structured data utilities']],
                ['type' => 'feature_grid', 'title' => 'Content workflows', 'body' => 'Prepare and refine content with clear, focused tools.', 'items' => ['Keyword planning', 'Readability review', 'Snippet previews']],
                ['type' => 'bullet_list', 'title' => 'A consistent workspace', 'body' => 'Every tool follows the same interaction principles.', 'items' => ['Responsive on mobile', 'Accessible form controls', 'Readable output panels']],
                ['type' => 'call_to_action', 'title' => 'Start with the directory', 'body' => 'Find a tool by category and move directly into the task.', 'cta_label' => 'View all tools', 'cta_url' => '/tools'],
            ],
        ],
        'simplex' => [
            'label' => 'Simplex Minimal',
            'description' => 'Compact homepage with a concise introduction and one primary action.',
            'sections' => [
                ['type' => 'notice', 'title' => 'Simple tools. Clear results.', 'body' => 'A lightweight workspace for essential SEO and website tasks.'],
                ['type' => 'bullet_list', 'title' => 'What you can do', 'body' => 'Open a focused tool and complete the task without unnecessary steps.', 'items' => ['Check page metadata', 'Prepare SEO content', 'Review technical signals']],
                ['type' => 'call_to_action', 'title' => 'Find a tool', 'body' => 'The tool directory is the fastest way to get started.', 'cta_label' => 'Open directory', 'cta_url' => '/tools'],
            ],
        ],
    ];

    /** @return array<string,array{label:string,description:string}> */
    public function all(): array
    {
        $result = [];
        foreach (self::PRESETS as $key => $preset) {
            $result[$key] = ['label' => $preset['label'], 'description' => $preset['description']];
        }
        return $result;
    }

    /** @return list<array<string,mixed>> */
    public function get(string $key): array
    {
        if (!isset(self::PRESETS[$key])) throw new InvalidArgumentException('Theme preset is not available.');
        return (new ThemeContentBuilder())->sanitize(self::PRESETS[$key]['sections']);
    }
}
