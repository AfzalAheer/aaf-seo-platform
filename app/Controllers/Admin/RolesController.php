<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class RolesController extends AdminControllerBase {
 public function index(Request $request): Response {
  $roles=$this->pdo->query('SELECT * FROM roles ORDER BY name')->fetchAll(); $token=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8'); $rows='';
  foreach($roles as $r){$rows.='<tr><td>'.(int)$r['id'].'</td><td>'.htmlspecialchars((string)$r['name'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$r['slug'],ENT_QUOTES,'UTF-8').'</td><td><form method="post" action="/admin/roles/delete" class="inline"><input type="hidden" name="_csrf" value="'.$token.'"><input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="secondary">Delete</button></form></td></tr>';}
  $content='<section class="panel"><form method="post" action="/admin/roles/save" class="grid"><input type="hidden" name="_csrf" value="'.$token.'"><label>Name<input name="name" required></label><label>Slug<input name="slug" required></label><button>Add role</button></form><table style="margin-top:1rem"><thead><tr><th>ID</th><th>Name</th><th>Slug</th><th></th></tr></thead><tbody>'.$rows.'</tbody></table></section>';
  return $this->html('Roles','roles',$content);
 }
 public function save(Request $request): Response {
  if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return $this->forbidden(); $name=trim((string)$request->input('name',''));$slug=trim((string)$request->input('slug','')); if($name===''||!preg_match('/^[a-z0-9-]+$/',$slug))return (new Response())->status(422)->json(['error'=>'Name and valid slug required']);
  $this->pdo->prepare('INSERT INTO roles (name,slug) VALUES (?,?)')->execute([$name,$slug]);$this->audit('create','role');return (new Response())->header('Location','/admin/roles')->status(302)->body('');
 }
 public function delete(Request $request): Response {
  if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return (new Response())->status(422)->json(['error'=>'Invalid role']);
  $this->pdo->prepare('DELETE FROM roles WHERE id=?')->execute([$id]);$this->audit('delete','role',$id);return (new Response())->header('Location','/admin/roles')->status(302)->body('');
 }
}
