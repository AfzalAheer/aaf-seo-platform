<?php

/**
 * app/Controllers/Admin/LogsController.php component for the AAF platform.
 */
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
/**
 * LogsController class implementation.
 */
final class LogsController extends AdminControllerBase{
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{
  $root=dirname(__DIR__,3).'/storage/logs';
  $files=is_dir($root) ? (glob($root.'/*.log') ?: []) : [];
  $selected=(string)$request->query('file','');$body='Select a log file.';$options='<option value="">Select log</option>';
  foreach($files as$file){$name=basename($file);$options.='<option value="'.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'"'.($selected=== $name?' selected':'').'>'.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'</option>';if($selected=== $name){$lines=@file($file,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[];$body=htmlspecialchars(implode("\n",array_slice($lines,-500)),ENT_QUOTES,'UTF-8');}}
  $selected=(string)$request->query('file','');
  $query=(string)$request->query('q','');
  $files=array_map('basename',$files);
  $logContent=$body;
  ob_start();
  include dirname(__DIR__,3).'/resources/views/admin/logs.php';
  return$this->html('Logs','logs',(string)ob_get_clean());
 }
}
