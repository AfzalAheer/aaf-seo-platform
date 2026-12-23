<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class SettingsController { public function index(Request $request): Response { return (new Response())->json(['settings'=>'Database-backed settings require PDO MySQL']); } }
