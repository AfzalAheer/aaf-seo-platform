<?php

/**
 * app/Controllers/Admin/CacheController.php component for the AAF platform.
 */
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
/**
 * CacheController class implementation.
 */
final class CacheController extends AdminControllerBase{
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{$token=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');return$this->html('Cache','cache','<section class="panel"><p>Clear application cache files.</p><form method="post" action="/admin/cache/clear"><input type="hidden" name="_csrf" value="'.$token.'"><button>Clear cache</button></form></section>');}
 /**
  * Execute the clear operation.
  *
  * @return mixed
  */
 public function clear(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$root=dirname(__DIR__,3).'/storage/cache';$cleared=0;if(is_dir($root)){foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST) as$item){if($item->isDir())@rmdir($item->getPathname());elseif(@unlink($item->getPathname()))$cleared++;}}$this->audit('clear','cache');return(new Response())->json(['cleared'=>$cleared]);}
}
