<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\ToolContentSanitizer;
use DateTimeImmutable;
use Throwable;

final class BlogCmsController extends AdminControllerBase
{
    private const PAGE_SIZE = 25;

    private function slugify(string $value): string
    {
        if (function_exists('iconv')) $value = (string)(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value) ?: $value);
        return substr(strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/','-', $value), '-')), 0, 190);
    }

    private function csrfValid(Request $request): bool
    {
        return $this->security !== null && $this->verifyCsrf($this->security, $request->input('_csrf', ''));
    }

    private function saveRevision(array $post): void
    {
        $metadata = [];
        foreach (['meta_title','meta_description','canonical_url','noindex','og_title','og_description','og_image','featured_image','featured_alt','category_id'] as $key) {
            $metadata[$key] = $post[$key] ?? null;
        }
        $this->pdo->prepare(
            'INSERT INTO post_revisions (post_id,title,slug,excerpt,content_html,metadata_json,created_by) VALUES (?,?,?,?,?,?,?)'
        )->execute([
            (int)$post['id'],(string)$post['title'],(string)$post['slug'],(string)($post['excerpt'] ?? ''),
            (string)$post['content_html'],json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            (int)($_SESSION['aaf_user_id'] ?? 0) ?: null,
        ]);
        $this->pdo->prepare('DELETE FROM post_revisions WHERE post_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM post_revisions WHERE post_id=? ORDER BY id DESC LIMIT 100) retained)')->execute([(int)$post['id'],(int)$post['id']]);
    }

    private function assertNoRedirectLoop(string $source, string $target): void
    {
        if ($source === $target) throw new \InvalidArgumentException('Redirect source and target cannot be the same.');
        $seen = [$source => true];
        $cursor = $target;
        for ($depth=0;$depth<12;$depth++) {
            if (isset($seen[$cursor])) throw new \InvalidArgumentException('Blog slug redirect loop detected.');
            $seen[$cursor] = true;
            $lookup = $this->pdo->prepare('SELECT target_url FROM redirects WHERE source_path=? AND is_active=1 LIMIT 1');
            $lookup->execute([$cursor]);
            $next = $lookup->fetchColumn();
            if (!is_string($next) || $next === '' || !str_starts_with($next,'/') || str_starts_with($next,'//')) return;
            $cursor = $next;
        }
        throw new \InvalidArgumentException('Blog redirect chain is too long.');
    }

    public function index(Request $request): Response
    {
        $status = (string)$request->query('status','all');
        if (!in_array($status,['all','draft','scheduled','published','archived','trash'],true)) $status='all';
        $query = trim((string)$request->query('q',''));
        $page = max(1,(int)$request->query('page',1));
        $where = ' WHERE 1=1'; $params=[];
        if ($status !== 'all') { $where .= ' AND p.status=:status'; $params['status']=$status; }
        if ($query !== '') { $where .= ' AND (p.title LIKE :q1 OR p.slug LIKE :q2)'; $params['q1']='%'.mb_substr($query,0,100).'%'; $params['q2']=$params['q1']; }
        $count=$this->pdo->prepare('SELECT COUNT(*) FROM posts p'.$where);$count->execute($params);$total=(int)$count->fetchColumn();
        $totalPages=max(1,(int)ceil($total/self::PAGE_SIZE));$page=min($page,$totalPages);
        $list=$this->pdo->prepare('SELECT p.*,u.name author_name,c.name category_name FROM posts p LEFT JOIN users u ON u.id=p.author_id LEFT JOIN blog_categories c ON c.id=p.category_id'.$where.' ORDER BY p.updated_at DESC,p.id DESC LIMIT '.self::PAGE_SIZE.' OFFSET '.(($page-1)*self::PAGE_SIZE));
        $list->execute($params);$posts=$list->fetchAll(\PDO::FETCH_ASSOC);
        $categories=$this->pdo->query('SELECT * FROM blog_categories ORDER BY name')->fetchAll(\PDO::FETCH_ASSOC);
        $tags=$this->pdo->query('SELECT * FROM blog_tags ORDER BY name')->fetchAll(\PDO::FETCH_ASSOC);
        $comments=$this->pdo->query('SELECT * FROM public_comments ORDER BY created_at DESC LIMIT 200')->fetchAll(\PDO::FETCH_ASSOC);
        $authors=$this->pdo->query("SELECT id,name FROM users WHERE status='active' ORDER BY name LIMIT 100")->fetchAll(\PDO::FETCH_ASSOC);
        $editId=(int)$request->query('edit',0);$edit=null;$revisions=[];
        if($editId>0){$one=$this->pdo->prepare('SELECT * FROM posts WHERE id=? LIMIT 1');$one->execute([$editId]);$edit=$one->fetch(\PDO::FETCH_ASSOC)?:null;if($edit){$revisionQuery=$this->pdo->prepare('SELECT id,created_at,created_by FROM post_revisions WHERE post_id=? ORDER BY id DESC LIMIT 20');$revisionQuery->execute([$editId]);$revisions=$revisionQuery->fetchAll(\PDO::FETCH_ASSOC);}}
        $token=$this->security?->csrfToken()??'';
        ob_start();include dirname(__DIR__,3).'/resources/views/admin/blog.php';return $this->html('Blog CMS','blog',(string)ob_get_clean());
    }

    public function postSave(Request $request): Response { return $this->savePost($request, false); }

    public function postSaveDraft(Request $request): Response { return $this->savePost($request, true); }

    private function savePost(Request $request, bool $forceDraft): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();
        $id=filter_var($request->input('id',0),FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        if($id===false)return(new Response())->status(422)->json(['error'=>'Invalid post ID.']);
        $title=trim((string)$request->input('title',''));
        $slug=$this->slugify(trim((string)$request->input('slug',''))?:$title);
        $excerpt=trim((string)$request->input('excerpt',''));
        $status=$forceDraft?'draft':(string)$request->input('status','draft');
        $publishedInput=$forceDraft?'':trim((string)$request->input('published_at',''));
        $metaTitle=trim((string)$request->input('meta_title',''));
        $metaDescription=trim((string)$request->input('meta_description',''));
        $canonical=trim((string)$request->input('canonical_url',''));
        $featuredImage=trim((string)$request->input('featured_image',''));
        $featuredAlt=trim((string)$request->input('featured_alt',''));
        $ogTitle=trim((string)$request->input('og_title',''));
        $ogDescription=trim((string)$request->input('og_description',''));
        $ogImage=trim((string)$request->input('og_image',''));
        if($title===''||mb_strlen($title)>255||preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)!==1||mb_strlen($excerpt)>500
            ||mb_strlen($metaTitle)>255||mb_strlen($metaDescription)>500||mb_strlen($canonical)>500
            ||mb_strlen($featuredAlt)>255||mb_strlen($ogTitle)>255||mb_strlen($ogDescription)>500||mb_strlen($ogImage)>500
            ||!in_array($status,['draft','published','scheduled'],true))return(new Response())->status(422)->json(['error'=>'Enter valid post content, slug, metadata and publication status.']);
        if($canonical!==''&&(!filter_var($canonical,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($canonical,PHP_URL_SCHEME)),['http','https'],true)))return(new Response())->status(422)->json(['error'=>'Canonical URL must be HTTP or HTTPS.']);
        foreach(['featured image'=>$featuredImage,'Open Graph image'=>$ogImage] as $label=>$image){
            if($image!==''&&!((str_starts_with($image,'/')&&!str_starts_with($image,'//'))||(filter_var($image,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($image,PHP_URL_SCHEME)),['https','http'],true))))return(new Response())->status(422)->json(['error'=>$label.' URL is invalid.']);
        }
        try{$content=ToolContentSanitizer::sanitize((string)$request->input('content_html',''));}catch(Throwable){return(new Response())->status(422)->json(['error'=>'Post content is invalid or exceeds the safe editor limit.']);}
        try{
            $publishedAt=null;
            if($publishedInput!=='')$publishedAt=(new DateTimeImmutable($publishedInput,new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            if($status==='scheduled'&&($publishedAt===null||new DateTimeImmutable($publishedAt)<=new DateTimeImmutable('now',new \DateTimeZone('UTC'))))return(new Response())->status(422)->json(['error'=>'Scheduled posts need a future publication date.']);
            if($status==='published'&&$publishedAt===null)$publishedAt=(new DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            if($status==='published'&&$publishedAt!==null&&new DateTimeImmutable($publishedAt)>new DateTimeImmutable('now',new \DateTimeZone('UTC')))$status='scheduled';
            $categoryId=(int)$request->input('category_id',0)?:null;
            $authorId=(int)$request->input('author_id',0)?:((int)($_SESSION['aaf_user_id']??0)?:null);
            if($authorId!==null){$authorCheck=$this->pdo->prepare("SELECT id FROM users WHERE id=? AND status='active' LIMIT 1");$authorCheck->execute([$authorId]);if(!$authorCheck->fetchColumn())return(new Response())->status(422)->json(['error'=>'Selected author is not active.']);}
            $tagIds=$request->input('tag_ids',[]);
            if(!is_array($tagIds)||count($tagIds)>100)return(new Response())->status(422)->json(['error'=>'Invalid post tags.']);
            $this->pdo->beginTransaction();
            $old=null;
            if($id>0){$find=$this->pdo->prepare('SELECT * FROM posts WHERE id=? LIMIT 1');$find->execute([$id]);$old=$find->fetch(\PDO::FETCH_ASSOC);if(!is_array($old)){$this->pdo->rollBack();return(new Response())->status(404)->json(['error'=>'Post not found.']);}if($forceDraft&&($old['status']!=='draft'||(int)$old['author_id']!==(int)($_SESSION['aaf_user_id']??0))){$this->pdo->rollBack();return $this->forbidden();}$this->saveRevision($old);}
            $values=[$slug,$title,$excerpt,$content,$metaTitle,$metaDescription,$canonical,(int)(bool)$request->input('noindex',0),$status,$publishedAt,$categoryId,$authorId,$featuredImage,$featuredAlt,$ogTitle,$ogDescription,$ogImage];
            if($id>0){
                if($old['slug']!==$slug&&$old['status']==='published'){$source='/blog/'.$old['slug'];$target='/blog/'.$slug;$this->assertNoRedirectLoop($source,$target);$this->pdo->prepare('INSERT INTO redirects (source_path,target_url,status_code,is_active) VALUES (?,?,301,1) ON DUPLICATE KEY UPDATE target_url=VALUES(target_url),status_code=301,is_active=1')->execute([$source,$target]);}
                $this->pdo->prepare('UPDATE posts SET slug=?,title=?,excerpt=?,content_html=?,meta_title=?,meta_description=?,canonical_url=?,noindex=?,status=?,published_at=?,category_id=?,author_id=?,featured_image=?,featured_alt=?,og_title=?,og_description=?,og_image=?,archived_at=NULL,deleted_at=NULL WHERE id=?')->execute([...$values,$id]);
            }else{
                $this->pdo->prepare('INSERT INTO posts (slug,title,excerpt,content_html,meta_title,meta_description,canonical_url,noindex,status,published_at,category_id,author_id,featured_image,featured_alt,og_title,og_description,og_image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($values);
                $id=(int)$this->pdo->lastInsertId();
                $this->saveRevision(['id'=>$id,'title'=>$title,'slug'=>$slug,'excerpt'=>$excerpt,'content_html'=>$content,'meta_title'=>$metaTitle,'meta_description'=>$metaDescription,'canonical_url'=>$canonical,'noindex'=>(int)(bool)$request->input('noindex',0),'og_title'=>$ogTitle,'og_description'=>$ogDescription,'og_image'=>$ogImage,'featured_image'=>$featuredImage,'featured_alt'=>$featuredAlt,'category_id'=>$categoryId]);
            }
            $this->pdo->prepare('DELETE FROM post_tags WHERE post_id=?')->execute([$id]);
            if($tagIds){$tagInsert=$this->pdo->prepare('INSERT IGNORE INTO post_tags (post_id,tag_id) SELECT ?,id FROM blog_tags WHERE id=?');foreach($tagIds as $tagId){$tagId=filter_var($tagId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($tagId)$tagInsert->execute([$id,$tagId]);}}
            $this->audit($old?'update':'create','post',$id);$this->pdo->commit();
        }catch(Throwable $exception){if($this->pdo->inTransaction())$this->pdo->rollBack();error_log('[AAF blog CMS] Save failed: '.$exception->getMessage());return(new Response())->status(422)->json(['error'=>'Post could not be saved. Check slug uniqueness and field limits.']);}
        return(new Response())->header('Location','/admin/blog?edit='.(int)$id)->status(303)->body('');
    }

    public function postAutosave(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();
        $id=filter_var($request->input('id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)return(new Response())->status(422)->json(['error'=>'Save the draft before autosaving.']);
        try{$content=ToolContentSanitizer::sanitize((string)$request->input('content_html',''));$find=$this->pdo->prepare('SELECT * FROM posts WHERE id=? LIMIT 1');$find->execute([$id]);$post=$find->fetch(\PDO::FETCH_ASSOC);if(!is_array($post))return(new Response())->status(404)->json(['error'=>'Post not found.']);if($post['status']!=='draft'||(int)$post['author_id']!==(int)($_SESSION['aaf_user_id']??0))return(new Response())->status(409)->json(['error'=>'Autosave is enabled for your own drafts only.']);if($content!==$post['content_html']){$this->saveRevision($post);$this->pdo->prepare('UPDATE posts SET content_html=? WHERE id=?')->execute([$content,$id]);$this->audit('autosave','post',$id);}return(new Response())->json(['saved'=>true,'saved_at'=>gmdate('c')]);}catch(Throwable $exception){error_log('[AAF blog CMS] Autosave failed: '.$exception->getMessage());return(new Response())->status(422)->json(['error'=>'Draft autosave failed.']);}
    }

    public function postArchive(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid post.']);
        $this->pdo->prepare("UPDATE posts SET status='archived',archived_at=UTC_TIMESTAMP(),deleted_at=NULL WHERE id=?")->execute([$id]);$this->audit('archive','post',$id);return(new Response())->header('Location','/admin/blog?status=archived')->status(303)->body('');
    }

    public function postDelete(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid post.']);
        $this->pdo->prepare("UPDATE posts SET status='trash',deleted_at=UTC_TIMESTAMP(),archived_at=NULL WHERE id=?")->execute([$id]);$this->audit('trash','post',$id);return(new Response())->header('Location','/admin/blog?status=trash')->status(303)->body('');
    }

    public function postRestore(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid post.']);
        $this->pdo->prepare("UPDATE posts SET status='draft',deleted_at=NULL,archived_at=NULL,published_at=NULL WHERE id=?")->execute([$id]);$this->audit('restore','post',$id);return(new Response())->header('Location','/admin/blog?status=draft')->status(303)->body('');
    }

    public function postBulk(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$ids=$request->input('ids',[]);$action=(string)$request->input('action','');
        if(!is_array($ids)||count($ids)<1||count($ids)>100||!in_array($action,['archive','trash','restore','publish'],true))return(new Response())->status(422)->json(['error'=>'Select valid posts and a bulk action.']);
        $valid=[];foreach($ids as $value){$id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($id)$valid[]=$id;}if(!$valid)return(new Response())->status(422)->json(['error'=>'No valid post IDs.']);
        $marks=implode(',',array_fill(0,count($valid),'?'));
        $sql=match($action){'archive'=>"UPDATE posts SET status='archived',archived_at=UTC_TIMESTAMP(),deleted_at=NULL WHERE id IN ($marks)",'trash'=>"UPDATE posts SET status='trash',deleted_at=UTC_TIMESTAMP(),archived_at=NULL WHERE id IN ($marks)",'restore'=>"UPDATE posts SET status='draft',deleted_at=NULL,archived_at=NULL,published_at=NULL WHERE id IN ($marks)",default=>"UPDATE posts SET status='published',published_at=UTC_TIMESTAMP(),deleted_at=NULL,archived_at=NULL WHERE id IN ($marks)"};
        $this->pdo->prepare($sql)->execute($valid);$this->audit('bulk_'.$action,'posts');return(new Response())->header('Location','/admin/blog')->status(303)->body('');
    }

    public function revisionRestore(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);$revisionId=(int)$request->input('revision_id',0);
        if($id<1||$revisionId<1)return(new Response())->status(422)->json(['error'=>'Invalid revision.']);
        try{$this->pdo->beginTransaction();$postQuery=$this->pdo->prepare('SELECT * FROM posts WHERE id=? LIMIT 1');$postQuery->execute([$id]);$post=$postQuery->fetch(\PDO::FETCH_ASSOC);$revisionQuery=$this->pdo->prepare('SELECT * FROM post_revisions WHERE id=? AND post_id=? LIMIT 1');$revisionQuery->execute([$revisionId,$id]);$revision=$revisionQuery->fetch(\PDO::FETCH_ASSOC);if(!is_array($post)||!is_array($revision)){$this->pdo->rollBack();return(new Response())->status(404)->json(['error'=>'Post or revision not found.']);}$this->saveRevision($post);$meta=json_decode((string)($revision['metadata_json']??'{}'),true);if(!is_array($meta))$meta=[];if($post['status']==='published'&&$post['slug']!==$revision['slug']){$source='/blog/'.$post['slug'];$target='/blog/'.$revision['slug'];$this->assertNoRedirectLoop($source,$target);$this->pdo->prepare('INSERT INTO redirects (source_path,target_url,status_code,is_active) VALUES (?,?,301,1) ON DUPLICATE KEY UPDATE target_url=VALUES(target_url),status_code=301,is_active=1')->execute([$source,$target]);}$this->pdo->prepare('UPDATE posts SET title=?,slug=?,excerpt=?,content_html=?,meta_title=?,meta_description=?,canonical_url=?,noindex=?,og_title=?,og_description=?,og_image=?,featured_image=?,featured_alt=?,category_id=?,status=\'draft\',published_at=NULL WHERE id=?')->execute([$revision['title'],$revision['slug'],$revision['excerpt'],$revision['content_html'],$meta['meta_title']??null,$meta['meta_description']??null,$meta['canonical_url']??null,(int)($meta['noindex']??0),$meta['og_title']??null,$meta['og_description']??null,$meta['og_image']??null,$meta['featured_image']??null,$meta['featured_alt']??null,$meta['category_id']??null,$id]);$this->audit('restore_revision','post',$id);$this->pdo->commit();}catch(Throwable $exception){if($this->pdo->inTransaction())$this->pdo->rollBack();error_log('[AAF blog CMS] Revision restore failed: '.$exception->getMessage());return(new Response())->status(422)->json(['error'=>'Revision could not be restored.']);}
        return(new Response())->header('Location','/admin/blog?edit='.$id)->status(303)->body('');
    }

    public function categorySave(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$name=trim((string)$request->input('name',''));$slug=$this->slugify(trim((string)$request->input('slug',''))?:$name);
        if($name===''||mb_strlen($name)>150||preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)!==1)return(new Response())->status(422)->json(['error'=>'Enter a valid category name and slug.']);
        try{$this->pdo->prepare('INSERT INTO blog_categories (slug,name,meta_title,meta_description,is_active) VALUES (?,?,?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name),meta_title=VALUES(meta_title),meta_description=VALUES(meta_description),is_active=1')->execute([$slug,$name,(string)$request->input('meta_title',''),(string)$request->input('meta_description','')]);$this->audit('save','blog_category');}catch(Throwable $exception){error_log('[AAF blog CMS] Category save failed: '.$exception->getMessage());return(new Response())->status(422)->json(['error'=>'Category could not be saved.']);}
        return(new Response())->header('Location','/admin/blog')->status(303)->body('');
    }

    public function categoryDelete(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid category.']);
        try{$this->pdo->prepare('DELETE FROM blog_categories WHERE id=?')->execute([$id]);$this->audit('delete','blog_category',$id);}catch(Throwable $exception){error_log('[AAF blog CMS] Category delete failed: '.$exception->getMessage());return(new Response())->status(422)->json(['error'=>'Category could not be deleted.']);}
        return(new Response())->header('Location','/admin/blog')->status(303)->body('');
    }

    public function tagSave(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$name=trim((string)$request->input('name',''));$slug=$this->slugify(trim((string)$request->input('slug',''))?:$name);
        if($name===''||mb_strlen($name)>150||preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)!==1)return(new Response())->status(422)->json(['error'=>'Enter a valid tag name and slug.']);
        try{$this->pdo->prepare('INSERT INTO blog_tags (slug,name) VALUES (?,?) ON DUPLICATE KEY UPDATE name=VALUES(name)')->execute([$slug,$name]);$this->audit('save','blog_tag');}catch(Throwable $exception){error_log('[AAF blog CMS] Tag save failed: '.$exception->getMessage());return(new Response())->status(422)->json(['error'=>'Tag could not be saved.']);}
        return(new Response())->header('Location','/admin/blog')->status(303)->body('');
    }

    public function tagDelete(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid tag.']);
        try{$this->pdo->prepare('DELETE FROM blog_tags WHERE id=?')->execute([$id]);$this->audit('delete','blog_tag',$id);}catch(Throwable $exception){error_log('[AAF blog CMS] Tag delete failed: '.$exception->getMessage());return(new Response())->status(422)->json(['error'=>'Tag could not be deleted.']);}
        return(new Response())->header('Location','/admin/blog')->status(303)->body('');
    }

    public function commentStatus(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);$status=(string)$request->input('status','');
        if($id<1||!in_array($status,['pending','approved','rejected'],true))return(new Response())->status(422)->json(['error'=>'Invalid comment or status.']);
        $this->pdo->prepare('UPDATE public_comments SET status=? WHERE id=?')->execute([$status,$id]);$this->audit('moderate','public_comment',$id);
        return(new Response())->header('Location','/admin/blog#community-comments')->status(303)->body('');
    }

    public function commentDelete(Request $request): Response
    {
        if(!$this->csrfValid($request))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid comment.']);
        $this->pdo->prepare('DELETE FROM public_comments WHERE id=?')->execute([$id]);$this->audit('delete','public_comment',$id);
        return(new Response())->header('Location','/admin/blog#community-comments')->status(303)->body('');
    }
}
