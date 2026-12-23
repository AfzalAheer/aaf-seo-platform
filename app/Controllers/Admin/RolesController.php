<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class RolesController { public function index(Request $request): Response { return (new Response())->json(['resource'=>'roles','message'=>'Database-backed role management requires an available PDO MySQL connection']); } }
