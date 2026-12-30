<?php

/**
 * app/Controllers/Admin/BlogCmsController.php component for the AAF platform.
 */
declare(strict_types=1); namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
/**
 * BlogCmsController class implementation.
 */
final class BlogCmsController extends AdminControllerBase {
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{$posts=[];$categories=[];$tags=[];$comments=[];try{$posts=$this->pdo->query('SELECT p.*,u.name author_name,c.name category_name FROM posts p LEFT JOIN users u ON u.id=p.author_id LEFT JOIN blog_categories c ON c.id=p.category_id ORDER BY p.created_at DESC')->fetchAll();$categories=$this->pdo->query('SELECT * FROM blog_categories ORDER BY name')->fetchAll();$tags=$this->pdo->query('SELECT * FROM blog_tags ORDER BY name')->fetchAll();$comments=$this->pdo->query('SELECT * FROM public_comments ORDER BY created_at DESC LIMIT 200')->fetchAll();}catch(\Throwable){}
 $token=$this->security?->csrfToken()??'';$edit=null;$editId=(int)$request->query('edit',0);foreach($posts as$p){if((int)$p['id']===$editId)$edit=$p;}ob_start();include dirname(__DIR__,3).'/resources/views/admin/blog.php';return$this->html('Blog CMS','blog',(string)ob_get_clean());}
 /**
  * Execute the postSave operation.
  *
  * @return mixed
  */
 public function postSave(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$id=(int)$request->input('id',0);$title=trim((string)$request->input('title',''));$slug=trim((string)$request->input('slug',''));$content=(string)$request->input('content_html','');try{$content=\\App\\Services\\ToolContentSanitizer::sanitize($content);}catch(\\InvalidArgumentException $exception){return(new Response())->status(422)->json(['error'=>$exception->getMessage()]);}$status=(string)$request->input('status','draft');if($title===''||!preg_match('/^[a-z0-9-]+$/',$slug)||!in_array($status,['draft','published','scheduled'],true))return(new Response())->status(422)->json(['error'=>'Valid title, slug and status required']);
 $params=[$slug,$title,(string)$request->input('excerpt',''),$content,(string)$request->input('meta_title',''),(string)$request->input('meta_description',''),(string)$request->input('canonical_url',''),(int)(bool)$request->input('noindex',0),$status,(string)$request->input('published_at','')?:null,(int)$request->input('category_id',0)?:null,(int)($_SESSION['aaf_user_id']??0)?:null];
 try{if($id){$sql='UPDATE posts SET slug=?,title=?,excerpt=?,content_html=?,meta_title=?,meta_description=?,canonical_url=?,noindex=?,status=?,published_at=?,category_id=?,author_id=? WHERE id=?';$this->pdo->prepare($sql)->execute([...$params,$id]);}else{$sql='INSERT INTO posts (slug,title,excerpt,content_html,meta_title,meta_description,canonical_url,noindex,status,published_at,category_id,author_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';$this->pdo->prepare($sql)->execute($params);}}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>'Unable to save post: '.$e->getMessage()]);}$this->audit('save','post',$id?:null);return(new Response())->header('Location','/admin/blog')->status(302)->body('');
 }
 /**
  * Execute the postDelete operation.
  *
  * @return mixed
  */
 public function postDelete(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid post']);try{$this->pdo->prepare('DELETE FROM posts WHERE id=?')->execute([$id]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>$e->getMessage()]);}$this->audit('delete','post',$id);return(new Response())->header('Location','/admin/blog')->status(302)->body('');}
 /**
  * Execute the categorySave operation.
  *
  * @return mixed
  */
 public function categorySave(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$name=trim((string)$request->input('name',''));$slug=trim((string)$request->input('slug',''));if($name===''||!preg_match('/^[a-z0-9-]+$/',$slug))return(new Response())->status(422)->json(['error'=>'Name and valid slug required']);try{$this->pdo->prepare('INSERT INTO blog_categories (slug,name,meta_title,meta_description,is_active) VALUES (?,?,?,?,1)')->execute([$slug,$name,(string)$request->input('meta_title',''),(string)$request->input('meta_description','')]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>$e->getMessage()]);}$this->audit('save','blog_category');return(new Response())->header('Location','/admin/blog')->status(302)->body('');}
 /**
  * Execute the categoryDelete operation.
  *
  * @return mixed
  */
 public function categoryDelete(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$id=(int)$request->input('id',0);try{$this->pdo->prepare('DELETE FROM blog_categories WHERE id=?')->execute([$id]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>$e->getMessage()]);}$this->audit('delete','blog_category',$id);return(new Response())->header('Location','/admin/blog')->status(302)->body('');}
 /**
  * Execute the tagSave operation.
  *
  * @return mixed
  */
 public function tagSave(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$name=trim((string)$request->input('name',''));$slug=trim((string)$request->input('slug',''));if($name===''||!preg_match('/^[a-z0-9-]+$/',$slug))return(new Response())->status(422)->json(['error'=>'Name and valid slug required']);try{$this->pdo->prepare('INSERT INTO blog_tags (slug,name) VALUES (?,?)')->execute([$slug,$name]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>$e->getMessage()]);}$this->audit('save','blog_tag');return(new Response())->header('Location','/admin/blog')->status(302)->body('');}
 /**
  * Execute the tagDelete operation.
  *
  * @return mixed
  */
 public function tagDelete(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$id=(int)$request->input('id',0);try{$this->pdo->prepare('DELETE FROM blog_tags WHERE id=?')->execute([$id]);}catch(\Throwable $e){return(new Response())->status(422)->json(['error'=>$e->getMessage()]);}$this->audit('delete','blog_tag',$id);return(new Response())->header('Location','/admin/blog')->status(302)->body('');}

 /**
  * Update a public comment moderation status.
  */
 public function commentStatus(Request $request):Response{
  if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();
  $id=(int)$request->input('id',0);$status=(string)$request->input('status','');
  if($id<1||!in_array($status,['pending','approved','rejected'],true))return(new Response())->status(422)->json(['error'=>'Invalid comment or status']);
  $this->pdo->prepare('UPDATE public_comments SET status=? WHERE id=?')->execute([$status,$id]);
  $this->audit('moderate','public_comment',$id);
  return(new Response())->header('Location','/admin/blog#community-comments')->status(302)->body('');
 }
 /**
  * Delete a public comment.
  */
 public function commentDelete(Request $request):Response{
  if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();
  $id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid comment']);
  $this->pdo->prepare('DELETE FROM public_comments WHERE id=?')->execute([$id]);
  $this->audit('delete','public_comment',$id);
  return(new Response())->header('Location','/admin/blog#community-comments')->status(302)->body('');
 }

}
