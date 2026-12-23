<?php

/**
 * app/Tools/Seo/MetaTagGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * MetaTagGenerator class implementation.
 */
final class MetaTagGenerator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('meta-tag-generator', 'Meta Tag Generator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Page title', 'type' => 'text'],
            ['name' => 'description', 'label' => 'Meta description', 'type' => 'textarea'],
            ['name' => 'url', 'label' => 'Canonical URL', 'type' => 'url']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $title = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $url = trim((string) ($input['url'] ?? ''));
        $errors = [];
        if ($title === '') { $errors[] = 'Page title is required.'; }
        if (strlen($title) > 70) { $errors[] = 'Page title should not exceed 70 characters.'; }
        if ($description === '') { $errors[] = 'Meta description is required.'; }
        if (strlen($description) > 160) { $errors[] = 'Meta description should not exceed 160 characters.'; }
        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) === false) { $errors[] = 'Canonical URL must be a valid absolute URL.'; }
        if ($errors !== []) { return new ToolResult(false, [], $errors); }
        $html = "<title>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</title>\n<meta name=\"description\" content=\"" . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . "\">";
        return new ToolResult(true, ['html' => $html, 'metrics' => [['Title characters', strlen($title)], ['Description characters', strlen($description)], ['Title score', strlen($title) >= 30 && strlen($title) <= 70 ? 100 : 70]], 'warnings' => strlen($title) < 30 ? ['Title is unusually short.'] : [], 'download' => ['filename' => 'meta-tags.html', 'mime' => 'text/html', 'content' => $html]], []);
    }
}
