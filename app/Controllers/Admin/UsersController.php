<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class UsersController { public function index(Request $request): Response { return (new Response())->json(['resource'=>'users','message'=>'Database-backed user management requires an available PDO MySQL connection']); } }
