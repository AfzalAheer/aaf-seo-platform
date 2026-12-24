<?php

/**
 * app/Controllers/Admin/SmtpController.php component for the AAF platform.
 */
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
/**
 * SmtpController class implementation.
 */
final class SmtpController extends AdminControllerBase{
 /**
  * Execute the value operation.
  *
  * @return mixed
  */
 private function value(string$key):string{$stmt=$this->pdo->prepare("SELECT `value` FROM settings WHERE `group`=\'mail\' AND `key`=? LIMIT 1");$stmt->execute([$key]);return (string)($stmt->fetchColumn()?:'');}
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{
  $csrf=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');
  $smtp=[];
  foreach(['smtp_host','smtp_port','smtp_username','smtp_password','smtp_encryption','smtp_from_address','smtp_from_name','smtp_test_address'] as$key){$smtp[$key]=$this->value($key);}
  ob_start();
  include dirname(__DIR__,3).'/resources/views/admin/smtp.php';
  return$this->html('SMTP','smtp',(string)ob_get_clean());
 }
 /**
  * Execute the save operation.
  *
  * @return mixed
  */
 public function save(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$stmt=$this->pdo->prepare("INSERT INTO settings (`group`,`key`,`value`) VALUES ('mail',?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");foreach(['smtp_host','smtp_port','smtp_username','smtp_encryption','smtp_from_address','smtp_from_name']as$key){$stmt->execute([(string)$request->input($key,''),$key]);}$password=trim((string)$request->input('smtp_password',''));if($password!=='')$stmt->execute([$password,'smtp_password']);$this->audit('update','smtp');return(new Response())->header('Location','/admin/smtp')->status(302)->body('');}
 /**
  * Execute the test operation.
  *
  * @return mixed
  */
 public function test(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$to=trim((string)$request->input('smtp_test_address',''));if(filter_var($to,FILTER_VALIDATE_EMAIL)===false)return(new Response())->status(422)->json(['error'=>'Valid recipient required']);$from=$this->value('smtp_from_address')?:'noreply@localhost';$ok=@mail($to,'AAF SMTP test','SMTP test from AAF Admin','From: '.$from);return(new Response())->json(['status'=>$ok?'sent':'failed'],$ok?200:503);}
}
