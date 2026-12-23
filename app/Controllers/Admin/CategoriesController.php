<?php

/**
 * app/Controllers/Admin/CategoriesController.php component for the AAF platform.
 */
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
/**
 * CategoriesController class implementation.
 */
final class CategoriesController extends AdminControllerBase {
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{$cats=$this->pdo->query('SELECT * FROM tool_categories ORDER BY sort_order,name')->fetchAll();$token=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');$rows='';foreach($cats as$c){$rows.='<tr><td>'.(int)$c['id'].'</td><td>'.htmlspecialchars((string)$c['name'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$c['slug'],ENT_QUOTES,'UTF-8').'</td><td>'.((int)$c['is_active']?'Active':'Inactive').'</td><td><form method="post" action="/admin/categories/delete" class="inline"><input type="hidden" name="_csrf" value="'.$token.'"><input type="hidden" name="id" value="'.(int)$c['id'].'"><button class="secondary">Delete</button></form></td></tr>';}
 $query=(string)$request->query('q','');
 $page=max(1,(int)$request->query('page',1));
 $categories=$this->pdo->query('SELECT c.*, (SELECT COUNT(*) FROM tools t WHERE t.category_id=c.id) tool_count FROM tool_categories c ORDER BY c.sort_order,c.name')->fetchAll();
 $csrf=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');
 ob_start();
 include dirname(__DIR__,3).'/resources/views/admin/categories.php';
 return $this->html('Tool categories','categories',(string)ob_get_clean());
 }
 /**
  * Execute the save operation.
  *
  * @return mixed
  */
 public function save(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$name=trim((string)$request->input('name',''));$slug=trim((string)$request->input('slug',''));if($name===''||!preg_match('/^[a-z0-9-]+$/',$slug))return(new Response())->status(422)->json(['error'=>'Name and valid slug required']);$this->pdo->prepare('INSERT INTO tool_categories (name,slug,sort_order,is_active) VALUES (?,?,?,1)')->execute([$name,$slug,(int)$request->input('sort_order',0)]);$this->audit('create','tool_category');return(new Response())->header('Location','/admin/categories')->status(302)->body('');}
 /**
  * Execute the delete operation.
  *
  * @return mixed
  */
 public function delete(Request $request):Response{if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return$this->forbidden();$id=(int)$request->input('id',0);if($id<1)return(new Response())->status(422)->json(['error'=>'Invalid category']);$this->pdo->prepare('DELETE FROM tool_categories WHERE id=?')->execute([$id]);$this->audit('delete','tool_category',$id);return(new Response())->header('Location','/admin/categories')->status(302)->body('');}
}
