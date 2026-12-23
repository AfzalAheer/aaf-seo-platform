<?php
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
final class LogsController extends AdminControllerBase{
 public function index(Request $request):Response{
  $root=dirname(__DIR__,3).'/storage/logs';
  $files=is_dir($root) ? (glob($root.'/*.log') ?: []) : [];
  $selected=(string)$request->query('file','');$body='Select a log file.';$options='<option value="">Select log</option>';
  foreach($files as$file){$name=basename($file);$options.='<option value="'.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'"'.($selected=== $name?' selected':'').'>'.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'</option>';if($selected=== $name){$lines=@file($file,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[];$body=htmlspecialchars(implode("\n",array_slice($lines,-500)),ENT_QUOTES,'UTF-8');}}
  $content='<section class="panel"><form method="get" action="/admin/logs" class="inline"><select name="file">'.$options.'</select><button>View</button></form><pre style="white-space:pre-wrap;max-height:65vh;overflow:auto;background:#111827;color:#e5e7eb;padding:1rem;margin-top:1rem">'.$body.'</pre></section>';return$this->html('Logs','logs',$content);
 }
}
