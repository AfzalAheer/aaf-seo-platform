<?php

/**
 * app/Controllers/Tools/ToolController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Tools;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Tools\ToolRegistry;

/**
 * ToolController class implementation.
 */
final class ToolController
{
    /**
     * Execute the directory operation.
     *
     * @return mixed
     */
    public function directory(Request $request): Response
    {
        $tools = [];
        foreach (ToolRegistry::all() as $tool) {
            $tools[] = ['name' => $tool->name(), 'slug' => $tool->slug(), 'inputSchema' => $tool->inputSchema()];
        }
        return (new Response())->json(['tools' => $tools]);
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(Request $request): Response
    {
        $slug = (string) $request->input('slug', '');
        if ($slug === '') {
            $slug = (string) $request->input('tool', '');
        }
        foreach (ToolRegistry::all() as $tool) {
            if ($tool->slug() === $slug) {
                $nested = $request->input('input', null);
                $input = is_array($nested) ? $nested : [];
                if ($nested === null) {
                    $body = $_POST;
                    unset($body['slug'], $body['tool'], $body['_csrf']);
                    $input = $body;
                }
                $result = $tool->execute($input);
                $this->recordUsage($slug);\n                $this->pdo->prepare('UPDATE tools SET uses_count=uses_count+1 WHERE id=?')->execute([(int) $record['id']]);
                return (new Response())->json($result->toArray(), $result->success ? 200 : 422);
            }
        }
        return (new Response())->json(['error' => 'Unknown tool'], 404);
    }

    /**
     * Execute the favorite operation.
     *
     * @return mixed
     */
    public function favorite(Request $request): Response
    {
        $slug = (string) $request->input('slug', '');
        $file = dirname(__DIR__, 3) . '/storage/cache/favorites.json';
        $favorites = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        if (!is_array($favorites)) {
            $favorites = [];
        }
        if (!in_array($slug, $favorites, true)) {
            $favorites[] = $slug;
        }
        file_put_contents($file, json_encode(array_values($favorites), JSON_UNESCAPED_SLASHES));
        return (new Response())->json(['favorites' => $favorites]);
    }

    /**
     * Execute the recordUsage operation.
     *
     * @return mixed
     */
    private function recordUsage(string $slug): void
    {
        $directory = dirname(__DIR__, 3) . '/storage/cache';
        $file = $directory . '/tool_usage.json';
        $usage = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        if (!is_array($usage)) {
            $usage = [];
        }
        $usage[$slug] = (int) ($usage[$slug] ?? 0) + 1;
        file_put_contents($file, json_encode($usage, JSON_UNESCAPED_SLASHES));
        $historyFile = $directory . '/tool_history.json';
        $history = is_file($historyFile) ? json_decode((string) file_get_contents($historyFile), true) : [];
        if (!is_array($history)) {
            $history = [];
        }
        array_unshift($history, ['slug' => $slug, 'created_at' => gmdate(DATE_ATOM)]);
        file_put_contents($historyFile, json_encode(array_slice($history, 0, 100), JSON_UNESCAPED_SLASHES));
    }

    /**
     * Execute the stats operation.
     *
     * @return mixed
     */
    public function stats(Request $request): Response
    {
        $directory = dirname(__DIR__, 3) . '/storage/cache';
        $usage = is_file($directory . '/tool_usage.json') ? json_decode((string) file_get_contents($directory . '/tool_usage.json'), true) : [];
        $history = is_file($directory . '/tool_history.json') ? json_decode((string) file_get_contents($directory . '/tool_history.json'), true) : [];
        return (new Response())->json([
            'usage' => is_array($usage) ? $usage : [],
            'history' => is_array($history) ? $history : [],
        ]);
    }
}
