<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class CategoriesController { public function index(Request $request): Response { return (new Response())->json(['categories'=>['SEO','Text','Image','Developer','Calculator']]); } }
