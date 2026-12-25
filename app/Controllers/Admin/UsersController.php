<?php

/**
 * app/Controllers/Admin/UsersController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

/**
 * UsersController class implementation.
 */
final class UsersController extends AdminControllerBase
{
    /**
     * Execute the index operation.
     *
     * @return mixed
     */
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
        $query = (string) $request->query('q', '');
        $roleFilter = (string) $request->query('role', '');
        $statusFilter = (string) $request->query('status', '');
        $page = max(1, (int) $request->query('page', 1));
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/users.php';
        return $this->html('Users', 'users', (string) ob_get_clean());
    }

    /**
     * Execute the create operation.
     *
     * @return mixed
     */
    public function create(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $name = trim((string) $request->input('name',''));
        $email = strtolower(trim((string) $request->input('email','')));
        $password = (string) $request->input('password','');
        $roleId = (int) $request->input('role_id',0);
        if ($name === '' || strlen($name) > 150 || filter_var($email,FILTER_VALIDATE_EMAIL) === false || strlen($password) < 12) {
            return (new Response())->status(422)->json(['error'=>'Valid name, email, and 12-character password are required']);
        }
        if ($roleId > 0) {
            $roleCheck = $this->pdo->prepare('SELECT slug FROM roles WHERE id = ? LIMIT 1');
            $roleCheck->execute([$roleId]);
            $roleSlug = $roleCheck->fetchColumn();
            if (!is_string($roleSlug)) {
                return (new Response())->status(422)->json(['error' => 'Selected role does not exist']);
            }
            if ($roleSlug === 'super-admin' && !$this->actorIsSuperAdmin()) {
                return (new Response())->status(403)->json(['error' => 'Only a Super Admin may assign the Super Admin role']);
            }
            if (!$this->actorCanAssignRole($roleId)) {
                return (new Response())->status(403)->json(['error' => 'You cannot assign a role containing permissions you do not hold']);
            }
            if (!$this->actorCanAssignRole($roleId)) {
                return (new Response())->status(403)->json(['error' => 'You cannot assign a role containing permissions you do not hold']);
            }
        }
        $hash = password_hash($password,PASSWORD_ARGON2ID);
        $statement = $this->pdo->prepare('INSERT INTO users (role_id,name,email,password_hash,status,email_verified_at) VALUES (?, ?, ?, ?, "active", ?)');
        $statement->execute([$roleId ?: null,$name,$email,$hash,(int)$request->input('email_verified',0) ? gmdate('Y-m-d H:i:s') : null]);
        $this->audit('create','user',(int)$this->pdo->lastInsertId());
        $_SESSION['_flash']='User created successfully.';
        return (new Response())->header('Location','/admin/users')->status(302)->body('');
    }

    /**
     * Execute the update operation.
     *
     * @return mixed
     */
    public function update(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $id=(int)$request->input('id',0); $name=trim((string)$request->input('name','')); $email=trim((string)$request->input('email',''));
        if($id<1||$name===''||filter_var($email,FILTER_VALIDATE_EMAIL)===false) return (new Response())->status(422)->json(['error'=>'Valid user id, name and email are required']);
        $role=$request->input('role_id',''); $password=(string)$request->input('password','');
        $roleId = $role === '' ? null : (int) $role;
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $actorRoleStatement = $this->pdo->prepare('SELECT role_id FROM users WHERE id = ? LIMIT 1');
        $actorRoleStatement->execute([$actorId]);
        $actorRoleId = (int) $actorRoleStatement->fetchColumn();
        if ($id === $actorId && $roleId !== $actorRoleId) {
            return (new Response())->status(403)->json(['error' => 'You cannot change your own administrative role']);
        }
        if ($roleId !== null) {
            $roleCheck = $this->pdo->prepare('SELECT slug FROM roles WHERE id = ? LIMIT 1');
            $roleCheck->execute([$roleId]);
            $roleSlug = $roleCheck->fetchColumn();
            if (!is_string($roleSlug)) {
                return (new Response())->status(422)->json(['error' => 'Selected role does not exist']);
            }
            if ($roleSlug === 'super-admin' && !$this->actorIsSuperAdmin()) {
                return (new Response())->status(403)->json(['error' => 'Only a Super Admin may assign the Super Admin role']);
            }
        }
        $sql='UPDATE users SET name=?, email=?, role_id=?'.($password!==''?', password_hash=?':'').' WHERE id=?';
        $params=[$name,$email,$roleId]; if($password!== '')$params[]=password_hash($password,PASSWORD_ARGON2ID,['memory_cost'=>65536,'time_cost'=>4,'threads'=>1]); $params[]=$id;
        $this->pdo->prepare($sql)->execute($params); $this->audit('update','user',$id);
        return (new Response())->header('Location','/admin/users')->status(302)->body('');
    }

    private function actorCanAssignRole(int $roleId): bool
    {
        if ($this->actorIsSuperAdmin()) {
            return true;
        }
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $actorStatement = $this->pdo->prepare("SELECT role_id FROM users WHERE id = ? AND status = 'active' LIMIT 1");
        $actorStatement->execute([$actorId]);
        $actorRoleId = (int) $actorStatement->fetchColumn();
        if ($actorRoleId < 1) {
            return false;
        }

        $statement = $this->pdo->prepare(
            'SELECT p.slug FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ?'
        );
        $statement->execute([$roleId]);
        $rbac = new \\AAF\\Security\\RbacManager($this->pdo);
        foreach ($statement->fetchAll(\\PDO::FETCH_COLUMN) as $permissionSlug) {
            if (!$rbac->hasPermission($actorRoleId, (string) $permissionSlug)) {
                return false;
            }
        }
        return true;
    }

    private function actorIsSuperAdmin(): bool
    {
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($actorId < 1) {
            return false;
        }
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.status = 'active' AND r.slug = 'super-admin' LIMIT 1"
        );
        $statement->execute([$actorId]);
        return (bool) $statement->fetchColumn();
    }

    /**
     * Execute the status operation.
     *
     * @return mixed
     */
    public function status(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $id=(int)$request->input('id',0); $status=(string)$request->input('status','');
        if($id<1||!in_array($status,['active','suspended'],true)) return (new Response())->status(422)->json(['error'=>'Invalid status']);
        $this->pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$status,$id]); $this->audit('status_change','user',$id);
        return (new Response())->header('Location','/admin/users')->status(302)->body('');
    }
}
