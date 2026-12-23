<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class CacheController { public function clear(Request $request): Response { $cleared=0; foreach(glob(dirname(__DIR__,3).'/storage/cache/*') ?: [] as $file){if(is_file($file)&&unlink($file)){$cleared++;}} return (new Response())->json(['cleared'=>$cleared]); } }
