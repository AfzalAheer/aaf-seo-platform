<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class LogsController { public function index(Request $request): Response { $files=[]; foreach(glob(dirname(__DIR__,3).'/storage/logs/*.log') ?: [] as $file){$files[]=basename($file);} return (new Response())->json(['logs'=>$files]); } }
