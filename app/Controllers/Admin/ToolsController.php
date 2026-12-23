<?php

/**
 * app/Controllers/Admin/ToolsController.php component for the AAF platform.
 */
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
/**
 * ToolsController class implementation.
 */
final class ToolsController extends AdminControllerBase {
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request): Response {
  $tools=$this->pdo->query('SELECT t.*,c.name category_name FROM tools t JOIN tool_categories c ON c.id=t.category_id ORDER BY t.name')->fetchAll();
  $token=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');$rows='';
  foreach($tools as $t){$id=(int)$t['id'];$rows.='<tr><td>'.htmlspecialchars((string)$t['name'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$t['slug'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$t['category_name'],ENT_QUOTES,'UTF-8').'</td><td>'.((int)$t['is_active']?'Enabled':'Disabled').'</td><td><a class="btn" href="#tool-'.$id.'">Configure</a></td></tr>';}
  $modals='';
  foreach($tools as $t){$id=(int)$t['id'];$modals.='<div id="tool-'.$id.'" class="modal"><div class="modal-content"><h2>'.htmlspecialchars((string)$t['name'],ENT_QUOTES,'UTF-8').' settings</h2><form method="post" action="/admin/tools/update"><input type="hidden" name="_csrf" value="'.$token.'"><input type="hidden" name="id" value="'.$id.'"><label><input type="checkbox" name="is_active" value="1"'.((int)$t['is_active']?' checked':'').'> Enabled</label><label><input type="checkbox" name="maintenance_mode" value="1"'.((int)$t['maintenance_mode']?' checked':'').'> Maintenance mode</label><label>Meta title<input name="meta_title" value="'.htmlspecialchars((string)($t['meta_title']??''),ENT_QUOTES,'UTF-8').'"></label><label>Meta description<textarea name="meta_description">'.htmlspecialchars((string)($t['meta_description']??''),ENT_QUOTES,'UTF-8').'</textarea></label><label>Canonical URL<input name="canonical_url" value="'.htmlspecialchars((string)($t['canonical_url']??''),ENT_QUOTES,'UTF-8').'"></label><div style="margin-top:.75rem"><button>Save</button> <a class="btn secondary" href="#">Close</a></div></form></div></div>';}
  $query=(string)$request->query('q','');
  $page=max(1,(int)$request->query('page',1));
  $tools=$this->pdo->query('SELECT t.*,c.name category_name FROM tools t JOIN tool_categories c ON c.id=t.category_id ORDER BY t.name')->fetchAll();
  $csrf=htmlspecialchars($this->security?->csrfToken()??'',ENT_QUOTES,'UTF-8');
  ob_start();
  include dirname(__DIR__,3).'/resources/views/admin/tools.php';
  return $this->html('Tools','tools',(string)ob_get_clean());
 }
 /**
  * Execute the update operation.
  *
  * @return mixed
  */
 public function update(Request $request): Response {
  if(!$this->verifyCsrf($this->security,$request->input('_csrf','')))return $this->forbidden();$id=(int)$request->input('id',0);if($id<1)return (new Response())->status(422)->json(['error'=>'Invalid tool']);
  $this->pdo->prepare('UPDATE tools SET is_active=?,maintenance_mode=?,meta_title=?,meta_description=?,canonical_url=? WHERE id=?')->execute([(int)$request->input('is_active',0),(int)$request->input('maintenance_mode',0),(string)$request->input('meta_title',''),(string)$request->input('meta_description',''),(string)$request->input('canonical_url',''),$id]);$this->audit('update','tool',$id);return (new Response())->header('Location','/admin/tools')->status(302)->body('');
 }
}
