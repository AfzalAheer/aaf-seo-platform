<?php

/**
 * app/Controllers/Admin/BackupController.php component for the AAF platform.
 */
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
/**
 * BackupController class implementation.
 */
final class BackupController extends AdminControllerBase{
 /**
  * Execute the backupDir operation.
  *
  * @return mixed
  */
 private function backupDir():string{$dir=dirname(__DIR__,3).'/storage/backups';if(!is_dir($dir))mkdir($dir,0700,true);return$dir;}
 /**
  * Execute the dump operation.
  *
  * @return mixed
  */
 private function dump():string{$sql="-- AAF SQL backup ".gmdate(DATE_ATOM)."\\n";foreach($this->pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN)as$table){$safe=str_replace('`','``',(string)$table);$sql.="\\nDROP TABLE IF EXISTS `$safe`;\\n";$create=$this->pdo->query('SHOW CREATE TABLE `'.$safe.'`')->fetch(\PDO::FETCH_NUM);$sql.=($create[1]??'').";\\n";$rows=$this->pdo->query('SELECT * FROM `'.$safe.'`')->fetchAll();foreach($rows as$row){$values=[];foreach($row as$value){$values[]=$value===null?'NULL':$this->pdo->quote((string)$value);}if($values)$sql.="INSERT INTO `$safe` VALUES (".implode(',', $values).");\\n";}}return$sql;}
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{
  $csrf=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');
  $files=array_reverse(glob($this->backupDir().'/*.sql')?:[]);
  $backups=[];
  foreach(array_slice($files,0,50) as$file){
   $backups[]=['name'=>basename($file),'size'=>number_format((int)filesize($file)/1024,1).' KB','created'=>gmdate('Y-m-d H:i:s',(int)filemtime($file))];
  }
  ob_start();
  include dirname(__DIR__,3).'/resources/views/admin/backups.php';
  return $this->html('Backups','backup',(string)ob_get_clean());
 }
 /**
  * Execute the create operation.
  *
  * @return mixed
  */
 public function create(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$file=$this->backupDir().'/aaf-backup-'.gmdate('Ymd-His').'.sql';file_put_contents($file,$this->dump(),LOCK_EX);$this->audit('create','backup');return(new Response())->header('Location','/admin/backup')->status(302)->body('');}
 /**
  * Execute the download operation.
  *
  * @return mixed
  */
 public function download(Request $request):Response{$name=basename((string)$request->query('file',''));$file=$this->backupDir().'/'.$name;if(!preg_match('/^[A-Za-z0-9_.-]+\\.sql$/',$name)||!is_file($file))return(new Response())->status(404)->json(['error'=>'Backup not found']);return(new Response())->header('Content-Type','application/sql')->header('Content-Disposition','attachment; filename="'.$name.'"')->body((string)file_get_contents($file));}
 /**
  * Execute the restore operation.
  *
  * @return mixed
  */
 public function restore(Request$request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$upload=$_FILES['backup']??null;if(!is_array($upload)||($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)return(new Response())->status(422)->json(['error'=>'SQL backup upload required']);$sql=(string)file_get_contents((string)$upload['tmp_name']);if(strlen($sql)>20*1024*1024)return(new Response())->status(413)->json(['error'=>'Backup too large']);try{$this->pdo->beginTransaction();$this->pdo->exec($sql);$this->pdo->commit();}catch(\Throwable$e){if($this->pdo->inTransaction())$this->pdo->rollBack();return(new Response())->status(422)->json(['error'=>'Restore failed: '.$e->getMessage()]);}$this->audit('restore','backup');return(new Response())->header('Location','/admin/backup')->status(302)->body('');}
}
