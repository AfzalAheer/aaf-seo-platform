<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Tools\ToolRegistry;

final class AdminController
{
    public function dashboard(Request $request): Response
    {
        $tools = ToolRegistry::all();
        $html = '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>AAF Admin</title><style>body{font-family:system-ui;margin:0;background:#f5f7fb;color:#172033}nav{background:#172033;color:white;padding:1rem}main{padding:1.5rem}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem}.card{background:white;padding:1rem;border-radius:.5rem;box-shadow:0 1px 4px #ccd}table{border-collapse:collapse;width:100%;background:white}th,td{padding:.65rem;border-bottom:1px solid #ddd;text-align:left}</style>'
            . '<nav><strong>AAF Administration</strong></nav><main><h1>Dashboard</h1><div class="cards">'
            . '<section class="card"><h2>Tools</h2>' . count($tools) . '</section>'
            . '<section class="card"><h2>Users</h2>Database required</section>'
            . '<section class="card"><h2>Audit events</h2>Database required</section></div>'
            . '<h2>Tool Catalog</h2><table><thead><tr><th>Name</th><th>Slug</th></tr></thead><tbody>';
        foreach ($tools as $tool) {
            $html .= '<tr><td>' . htmlspecialchars($tool->name()) . '</td><td>' . htmlspecialchars($tool->slug()) . '</td></tr>';
        }
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($html . '</tbody></table></main></html>');
    }
}
