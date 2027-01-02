<?php

/**
 * app/Controllers/Admin/SeoController.php component for the AAF platform.
 */
declare(strict_types=1); namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response; use App\Services\SitemapBuildService;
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
 $sitemapFile=$this->root().'/public/sitemap.xml';$sitemapStatus=['exists'=>is_file($sitemapFile),'updated_at'=>is_file($sitemapFile)?gmdate(DATE_ATOM,(int)filemtime($sitemapFile)):'Not generated','url_count'=>is_file($sitemapFile)?substr_count((string)file_get_contents($sitemapFile),'<url>'):0];$token=$this->security?->csrfToken()??'';ob_start();include dirname(__DIR__,3).'/resources/views/admin/seo.php';return$this->html('SEO & Redirects','seo',(string)ob_get_clean());}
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
 public function sitemap(Request $request):Response{
    if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();
    $base=(string)(getenv('APP_URL')?:'http://localhost');
    if(strtolower((string)(getenv('APP_ENV')?:''))==='production'&&strtolower((string)parse_url($base,PHP_URL_SCHEME))!=='https')return(new Response())->status(422)->json(['error'=>'Production sitemap URLs must use HTTPS.']);
    try{$result=(new SitemapBuildService($this->pdo,$this->root().'/storage/blog/posts.json'))->build($base);}catch(\InvalidArgumentException $exception){return(new Response())->status(422)->json(['error'=>$exception->getMessage()]);}catch(\Throwable $exception){error_log('[AAF sitemap] '.$exception->getMessage());return(new Response())->status(503)->json(['error'=>'Unable to build sitemap. Check application logs.']);}
    $publicRoot=$this->root().'/public';
    if(is_link($publicRoot)||!is_dir($publicRoot)||realpath($publicRoot)!==$publicRoot)return(new Response())->status(503)->json(['error'=>'Public document root is not safe.']);
    $xmlTarget=$publicRoot.'/sitemap.xml';
    $gzipTarget=$publicRoot.'/sitemap.xml.gz';
    if(is_link($xmlTarget)||is_link($gzipTarget))return(new Response())->status(503)->json(['error'=>'Sitemap target is not safe.']);
    $suffix='.'.bin2hex(random_bytes(8)).'.tmp';
    $xmlTemporary=$xmlTarget.$suffix;
    $gzipTemporary=$gzipTarget.$suffix;
    if(@file_put_contents($xmlTemporary,$result['xml'],LOCK_EX)===false
        ||@file_put_contents($gzipTemporary,$result['gzip'],LOCK_EX)===false
        ||!@chmod($xmlTemporary,0644)||!@chmod($gzipTemporary,0644)
        ||!@rename($gzipTemporary,$gzipTarget)||!@rename($xmlTemporary,$xmlTarget)){
        foreach([$xmlTemporary,$gzipTemporary] as $temporary)if(is_file($temporary)&&!is_link($temporary))@unlink($temporary);
        return(new Response())->status(503)->json(['error'=>'Unable to publish XML and gzip sitemaps.']);
    }
    $this->audit('regenerate','sitemap');
    $_SESSION['_flash_success']='Sitemap regenerated with '.(int)$result['url_count'].' URLs (XML + gzip).';
    return(new Response())->header('Location','/admin/seo')->status(302)->body('');
}
 /**
  * Execute the redirectSave operation.
  *
  * @return mixed
  */
 public function redirectSave(Request $request): Response
 {
     if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
     $source = trim((string)$request->input('source_path', ''));
     $target = trim((string)$request->input('target_url', ''));
     $status = (int)$request->input('status_code', 301);
     if (!str_starts_with($source, '/') || str_starts_with($source, '//') || str_contains($source, "\\\\")
         || preg_match('/[\\r\\n]/', $source) || !str_starts_with($target, '/') || str_starts_with($target, '//')
         || str_contains($target, "\\\\") || preg_match('/[\\r\\n]/', $target)
         || $source === $target || !in_array($status, [301,302], true)) {
         return (new Response())->status(422)->json(['error'=>'Enter distinct safe internal source and target paths and a 301 or 302 status.']);
     }
     try {
         $seen = [$source => true];
         $cursor = $target;
         for ($depth = 0; $depth < 12; $depth++) {
             if (isset($seen[$cursor])) throw new \\InvalidArgumentException('Redirect loop detected.');
             $seen[$cursor] = true;
             $lookup = $this->pdo->prepare('SELECT target_url FROM redirects WHERE source_path=? AND is_active=1 LIMIT 1');
             $lookup->execute([$cursor]);
             $next = $lookup->fetchColumn();
             if (!is_string($next) || $next === '') break;
             if (!str_starts_with($next, '/') || str_starts_with($next, '//')) break;
             $cursor = $next;
             if ($depth === 11) throw new \\InvalidArgumentException('Redirect chain is too long.');
         }
         $this->pdo->prepare('INSERT INTO redirects (source_path,target_url,status_code,is_active) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE target_url=VALUES(target_url),status_code=VALUES(status_code),is_active=1')
             ->execute([$source,$target,$status]);
     } catch (Throwable $exception) {
         error_log('[AAF redirects] Save failed: ' . $exception->getMessage());
         return (new Response())->status(422)->json(['error'=>'Redirect could not be saved. Check that it does not create a loop.']);
     }
     $this->audit('save', 'redirect');
     return (new Response())->header('Location','/admin/seo')->status(303)->body('');
 }

 /**
  * Execute the redirectDelete operation.
  *
  * @return mixed
  */
 public function redirectDelete(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid redirect']);try{$this->pdo->prepare('DELETE FROM redirects WHERE id=?')->execute([$id]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>$e->getMessage()]);}$this->audit('delete','redirect',$id);return(new Response())->header('Location','/admin/seo')->status(302)->body('');}
}
