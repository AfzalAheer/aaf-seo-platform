<?php

/**
 * app/Controllers/Admin/AuditController.php component for the AAF platform.
 */
declare(strict_types=1);namespace App\Controllers\Admin;use AAF\Http\Request;use AAF\Http\Response;
/**
 * AuditController class implementation.
 */
final class AuditController extends AdminControllerBase{
 /**
  * Execute the index operation.
  *
  * @return mixed
  */
 public function index(Request $request):Response{
  $audit=$this->pdo->query('SELECT a.*,u.name actor_name FROM admin_audit_logs a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.created_at DESC LIMIT 500')->fetchAll();
  $query=(string)$request->query('q','');
  $entity=(string)$request->query('entity','');
  $page=max(1,(int)$request->query('page',1));
  ob_start();
  include dirname(__DIR__,3).'/resources/views/admin/audit.php';
  return$this->html('Audit log','audit',(string)ob_get_clean());
 }
}
