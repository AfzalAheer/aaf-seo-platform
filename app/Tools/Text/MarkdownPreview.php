<?php

/**
 * app/Tools/Text/MarkdownPreview.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Text;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * MarkdownPreview class implementation.
 */
final class MarkdownPreview extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('markdown-preview', 'Markdown Preview');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Markdown', 'type' => 'textarea'],
            ['name' => 'sanitize', 'label' => 'Sanitize HTML', 'type' => 'checkbox']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text=(string)($input['text']??'');if(trim($text)==='')return new ToolResult(false,[],['Markdown source is required.']);$html=htmlspecialchars($text,ENT_QUOTES,'UTF-8');$html=preg_replace('/^### (.+)$/m','<h3>$1</h3>',$html);$html=preg_replace('/^## (.+)$/m','<h2>$1</h2>',$html);$html=preg_replace('/^# (.+)$/m','<h1>$1</h1>',$html);$html=preg_replace('/\*\*(.+?)\*\*/','<strong>$1</strong>',$html);$html=preg_replace('/\*(.+?)\*/','<em>$1</em>',$html);$html=preg_replace('/

+/','</p><p>',$html);$html='<p>'.$html.'</p>';
        return new ToolResult(true,['html'=>$html,'metrics'=>[['Source characters',strlen($text)],['Rendered characters',strlen($html)],['Headings',preg_match_all('/<h[1-3]>/', $html)]],'snippet'=>$html,'warnings'=>['This preview supports a focused Markdown subset and should not replace a full parser.']],[]);
    }
}
