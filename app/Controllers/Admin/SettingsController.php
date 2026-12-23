<?php
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
final class SettingsController extends AdminControllerBase{
 public function index(Request $request):Response{$rows=$this->pdo->query('SELECT * FROM settings ORDER BY `key`')->fetchAll();$token=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');$fields='';
 foreach($rows as$r){$key=(string)$r['key'];$fields.='<label>'.htmlspecialchars($key,ENT_QUOTES,'UTF-8').'<input name="settings['.htmlspecialchars($key,ENT_QUOTES,'UTF-8').']" value="'.htmlspecialchars((string)($r['value']??''),ENT_QUOTES,'UTF-8').'"></label>';}
 return$this->html('Settings','settings','<section class="panel"><form method="post" action="/admin/settings/save"><input type="hidden" name="_csrf" value="'.$token.'"><div class="grid">'.$fields.'</div><button style="margin-top:1rem">Save settings</button></form></section>');
 }
 public function save(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$settings=$request->input('settings',[]);if(!is_array($settings))return(new Response())->status(422)->json(['error'=>'Invalid settings']);
 $stmt=$this->pdo->prepare('UPDATE settings SET `value`=? WHERE `key`=?');foreach($settings as$key=>$value){if(is_string($key)&&is_string($value))$stmt->execute([$value,$key]);}$this->audit('update','settings');return(new Response())->header('Location','/admin/settings')->status(302)->body('');
 }
}
