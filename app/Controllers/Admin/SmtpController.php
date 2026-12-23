<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class SmtpController { public function index(Request $request): Response { return (new Response())->json(['smtp'=>['configured'=>false,'message'=>'Configure SMTP through environment-backed settings']]); } }
