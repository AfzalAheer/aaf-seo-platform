<?php

/**
 * app/Controllers/Admin/AdsController.php component for the AAF platform.
 */
declare(strict_types=1); namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
/**
 * AdsController class implementation.
 */
final class AdsController extends AdminControllerBase {
 /**
  * Execute the root operation.
  *
  * @return mixed
  */
 private function root():string{return dirname(__DIR__,3);}
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{
  $zones=[];for($i=1;$i<=7;$i++){$zones[]=['zone'=>'zone-'.$i,'provider'=>'','code'=>'','is_active'=>0,'device_rule'=>'all','role_rule'=>'all'];}
  try{$stmt=$this->pdo->query('SELECT * FROM ad_placements');if($stmt){foreach($stmt->fetchAll() as$row){foreach($zones as$i=>$z){if($z['zone']===$row['zone']){$zones[$i]=$row;break;}}}}}catch(\Throwable){}
  $adsTxt=is_file($this->root().'/storage/ads.txt')?(string)file_get_contents($this->root().'/storage/ads.txt'):'';
  $settingsFile=$this->root().'/storage/ad-settings.json';$settings=is_file($settingsFile)?(json_decode((string)file_get_contents($settingsFile),true)?:[]):[];
  $token=$this->security?->csrfToken()??'';ob_start();include dirname(__DIR__,3).'/resources/views/admin/ads.php';return$this->html('Ads & AdSense','ads',(string)ob_get_clean());
 }
 /**
  * Execute the savePlacement operation.
  *
  * @return mixed
  */
 public function savePlacement(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$zone=(string)$request->input('zone','');if(!preg_match('/^zone-[1-7]$/',$zone))return(new Response())->status(422)->json(['error'=>'Invalid placement']);
  try{$this->pdo->prepare("INSERT INTO ad_placements (zone,name,provider,code,device_rule,role_rule,is_active) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name),provider=VALUES(provider),code=VALUES(code),device_rule=VALUES(device_rule),role_rule=VALUES(role_rule),is_active=VALUES(is_active)")->execute([$zone,(string)$request->input('name',$zone),(string)$request->input('provider','custom'),(string)$request->input('code',''),(string)$request->input('device_rule','all'),(string)$request->input('role_rule','all'),(int)(bool)$request->input('is_active',0)]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>'Unable to save placement: '.$e->getMessage()]);}$this->audit('save','ad_placement');return(new Response())->header('Location','/admin/ads')->status(302)->body('');
 }
 /**
  * Execute the saveAdsTxt operation.
  *
  * @return mixed
  */
 public function saveAdsTxt(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();file_put_contents($this->root().'/storage/ads.txt',(string)$request->input('content',''));$this->audit('update','ads_txt');return(new Response())->header('Location','/admin/ads')->status(302)->body('');
 }
 /**
  * Execute the saveGdpr operation.
  *
  * @return mixed
  */
 public function saveGdpr(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$settings=['enabled'=>(bool)$request->input('enabled',0),'message'=>(string)$request->input('message',''),'categories'=>(string)$request->input('categories','essential,analytics,advertising')];file_put_contents($this->root().'/storage/ad-settings.json',json_encode($settings,JSON_PRETTY_PRINT));$this->audit('update','gdpr');return(new Response())->header('Location','/admin/ads')->status(302)->body('');
 }
}
