<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response; use App\Tools\ToolRegistry;
final class ToolsController { public function index(Request $request): Response { $tools=[]; foreach(ToolRegistry::all() as $tool){$tools[]=['name'=>$tool->name(),'slug'=>$tool->slug()];} return (new Response())->json(['tools'=>$tools]); } }
