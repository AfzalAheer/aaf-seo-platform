<?php

/**
 * app/Tools/Seo/KeywordDensity.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * KeywordDensity class implementation.
 */
final class KeywordDensity extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('keyword-density', 'Keyword Density Checker');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Page text', 'type' => 'textarea'],
            ['name' => 'top', 'label' => 'Top keywords', 'type' => 'number']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $text = trim((string) ($input['text'] ?? ''));
        $limit = max(1, min(50, (int) ($input['top'] ?? 20)));
        if ($text === '' ) { return new ToolResult(false, [], ['Page text is required. Add the copy you want to analyze.']); }
        preg_match_all('/[\pL\pN]+/u', mb_strtolower($text), $matches);
        $counts = array_count_values($matches[0]); arsort($counts);
        $total = array_sum($counts); $rows=[]; $warnings=[];
        foreach (array_slice($counts, 0, $limit, true) as $word => $count) { $density=$total ? round($count*100/$total,2) : 0; $rows[]=['keyword'=>$word,'count'=>$count,'density'=>$density]; if($density>5) $warnings[]="$word appears above 5% density."; }
        return new ToolResult(true, ['table'=>$rows,'metrics'=>[['Words',$total],['Unique terms',count($counts)],['Analyzed rows',count($rows)]],'warnings'=>$warnings,'snippet'=>implode("\n", array_map(static fn(array $r): string => $r['keyword'].' — '.$r['count'].' ('.$r['density'].'%)',$rows))], []);
    }
}
