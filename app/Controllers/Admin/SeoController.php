<?php

/**
 * app/Controllers/Admin/SeoController.php component for the AAF platform.
 */
declare(strict_types=1); namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response; use App\Services\SitemapGenerator;
/**
 * SeoController class implementation.
 */
final class SeoController extends AdminControllerBase {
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
 public function index(Request $request):Response{$robots=is_file($this->root().'/storage/robots.txt')?(string)file_get_contents($this->root().'/storage/robots.txt'):"User-agent: *\nAllow: /\n";$redirects=[];try{$redirects=$this->pdo->query('SELECT * FROM redirects ORDER BY id DESC')->fetchAll();}catch(\Throwable){}
 $token=$this->security?->csrfToken()??'';ob_start();include dirname(__DIR__,3).'/resources/views/admin/seo.php';return$this->html('SEO & Redirects','seo',(string)ob_get_clean());}
 /**
  * Execute the robots operation.
  *
  * @return mixed
  */
 public function robots(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$body=(string)$request->input('content','');if(strlen($body)>100000)return(new Response())->status(422)->json(['error'=>'robots.txt exceeds allowed length']);file_put_contents($this->root().'/storage/robots.txt',$body);$this->audit('update','robots_txt');return(new Response())->header('Location','/admin/seo')->status(302)->body('');}
 /**
  * Execute the sitemap operation.
  *
  * @return mixed
  */
 public function sitemap(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$base=rtrim((string)(getenv('APP_URL')?:'http://localhost'),'/');$xml=(new SitemapGenerator())->urls([$base.'/', $base.'/tools',$base.'/blog',$base.'/sitemap.xml']);file_put_contents($this->root().'/public/sitemap.xml',$xml);$this->audit('regenerate','sitemap');return(new Response())->header('Location','/admin/seo')->status(302)->body('');}
 /**
  * Execute the redirectSave operation.
  *
  * @return mixed
  */
 public function redirectSave(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$source=trim((string)$request->input('source_path',''));$target=trim((string)$request->input('target_url',''));$status=(int)$request->input('status_code',301);if(!str_starts_with($source,'/')||str_starts_with($source,'//')||str_contains($source,"\\\\")||preg_match('/[\\r\\n]/',$source)||!str_starts_with($target,'/')||str_starts_with($target,'//')||str_contains($target,"\\\\")||preg_match('/[\\r\\n]/',$target)||!in_array($status,[301,302],true))return(new Response())->status(422)->json(['error'=>'Valid source, target and redirect status required']);try{$this->pdo->prepare('INSERT INTO redirects (source_path,target_url,status_code,is_active) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE target_url=VALUES(target_url),status_code=VALUES(status_code),is_active=1')->execute([$source,$target,$status]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>'Unable to save redirect: '.$e->getMessage()]);}$this->audit('save','redirect');return(new Response())->header('Location','/admin/seo')->status(302)->body('');}
 /**
  * Execute the redirectDelete operation.
  *
  * @return mixed
  */
 public function redirectDelete(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid redirect']);try{$this->pdo->prepare('DELETE FROM redirects WHERE id=?')->execute([$id]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>$e->getMessage()]);}$this->audit('delete','redirect',$id);return(new Response())->header('Location','/admin/seo')->status(302)->body('');}
}
