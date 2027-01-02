<?php

declare(strict_types=1);

namespace App\Services;

final class ScheduledTaskCatalog
{
    public const TASKS = [
        'sitemap_rebuild' => ['label' => 'Rebuild XML sitemap', 'description' => 'Regenerate the public sitemap from active tools and published posts.', 'default_cron' => '0 2 * * *'],
        'cleanup_tokens' => ['label' => 'Clean expired account tokens', 'description' => 'Remove used/expired reset and verification tokens after 30 days and old revoked session/API records.', 'default_cron' => '30 2 * * *'],
        'cache_cleanup' => ['label' => 'Clean temporary cache files', 'description' => 'Remove regular .cache/.tmp files older than seven days from storage/cache only.', 'default_cron' => '0 3 * * 0'],
        'publish_scheduled_pages' => ['label' => 'Publish scheduled CMS pages', 'description' => 'Publish pages whose scheduled UTC publication time has arrived.', 'default_cron' => '* * * * *'],
        'publish_scheduled_posts' => ['label' => 'Publish scheduled Blog posts', 'description' => 'Publish Blog posts whose scheduled UTC publication time has arrived.', 'default_cron' => '* * * * *'],
    ];

    public function isAllowed(string $taskKey): bool
    {
        return isset(self::TASKS[$taskKey]);
    }

    public function validExpression(string $expression): bool
    {
        $fields = preg_split('/\s+/', trim($expression));
        if (!is_array($fields) || count($fields) !== 5) return false;
        $ranges = [[0, 59], [0, 23], [1, 31], [1, 12], [0, 7]];
        foreach ($fields as $index => $field) {
            if ($field === '*') continue;
            foreach (explode(',', $field) as $segment) {
                if (preg_match('/^\*\/([1-9][0-9]*)$/', $segment, $match) === 1) {
                    if ((int)$match[1] > $ranges[$index][1] + 1) return false;
                    continue;
                }
                if (preg_match('/^([0-9]+)(?:-([0-9]+))?$/', $segment, $match) !== 1) return false;
                $start = (int)$match[1];
                $end = isset($match[2]) && $match[2] !== '' ? (int)$match[2] : $start;
                if ($start < $ranges[$index][0] || $end > $ranges[$index][1] || $start > $end) return false;
            }
        }
        return true;
    }
}
