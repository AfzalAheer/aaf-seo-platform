<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class UsersController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $users = $this->pdo->query('SELECT u.*, r.name role_name FROM users u LEFT JOIN roles r ON r.id=u.role_id ORDER BY u.id DESC')->fetchAll();
        $roles = $this->pdo->query('SELECT id,name FROM roles ORDER BY name')->fetchAll();
        $token = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $rows = '';
        foreach ($users as $u) {
            $id=(int)$u['id']; $name=htmlspecialchars((string)$u['name'],ENT_QUOTES,'UTF-8'); $email=htmlspecialchars((string)$u['email'],ENT_QUOTES,'UTF-8'); $status=htmlspecialchars((string)$u['status'],ENT_QUOTES,'UTF-8');
            $rows .= '<tr><td>'.$id.'</td><td>'.$name.'</td><td>'.$email.'</td><td>'.htmlspecialchars((string)($u['role_name']??''),ENT_QUOTES,'UTF-8').'</td><td>'.$status.'</td><td><a class="btn" href="#edit-'.$id.'">Edit</a></td></tr>';
        }
        $modals='';
        foreach ($users as $u) {
            $id=(int)$u['id']; $roleOptions='';
            foreach($roles as $r){$roleOptions .= '<option value="'.(int)$r['id'].'"'.((int)$u['role_id']===(int)$r['id']?' selected':'').'>'.htmlspecialchars((string)$r['name'],ENT_QUOTES,'UTF-8').'</option>';}
            $modals .= '<div id="edit-'.$id.'" class="modal"><div class="modal-content"><h2>Edit user</h2><form method="post" action="/admin/users/update"><input type="hidden" name="_csrf" value="'.$token.'"><input type="hidden" name="id" value="'.$id.'"><label>Name<input name="name" value="'.htmlspecialchars((string)$u['name'],ENT_QUOTES,'UTF-8').'" required></label><label>Email<input name="email" type="email" value="'.htmlspecialchars((string)$u['email'],ENT_QUOTES,'UTF-8').'" required></label><label>Role<select name="role_id"><option value="">None</option>'.$roleOptions.'</select></label><label>New password (optional)<input name="password" type="password"></label><div style="margin-top:.75rem"><button>Save</button> <a class="btn secondary" href="#">Close</a></div></form><form method="post" action="/admin/users/status" style="margin-top:.75rem"><input type="hidden" name="_csrf" value="'.$token.'"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="status" value="'.((string)$u['status']==='suspended'?'active':'suspended').'"><button class="secondary">'.((string)$u['status']==='suspended'?'Unsuspend':'Suspend').'</button></form></div></div>';
        }
        $content='<section class="panel"><table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>'.$rows.'</tbody></table></section>'.$modals;
        return $this->html('Users', 'users', $content);
    }

    public function update(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $id=(int)$request->input('id',0); $name=trim((string)$request->input('name','')); $email=trim((string)$request->input('email',''));
        if($id<1||$name===''||filter_var($email,FILTER_VALIDATE_EMAIL)===false) return (new Response())->status(422)->json(['error'=>'Valid user id, name and email are required']);
        $role=$request->input('role_id',''); $password=(string)$request->input('password','');
        $sql='UPDATE users SET name=?, email=?, role_id=?'.($password!==''?', password_hash=?':'').' WHERE id=?';
        $params=[$name,$email,$role===''?null:(int)$role]; if($password!== '')$params[]=password_hash($password,PASSWORD_ARGON2ID,['memory_cost'=>65536,'time_cost'=>4,'threads'=>1]); $params[]=$id;
        $this->pdo->prepare($sql)->execute($params); $this->audit('update','user',$id);
        return (new Response())->header('Location','/admin/users')->status(302)->body('');
    }

    public function status(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $id=(int)$request->input('id',0); $status=(string)$request->input('status','');
        if($id<1||!in_array($status,['active','suspended'],true)) return (new Response())->status(422)->json(['error'=>'Invalid status']);
        $this->pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$status,$id]); $this->audit('status_change','user',$id);
        return (new Response())->header('Location','/admin/users')->status(302)->body('');
    }
}
