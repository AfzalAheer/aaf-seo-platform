<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use AAF\Http\Request; use AAF\Http\Response;
final class BackupController {
    public function create(Request $request): Response {
        $target=dirname(__DIR__,3).'/storage/backups';
        if(!is_dir($target)){mkdir($target,0700,true);}
        $file=$target.'/backup-'.gmdate('Ymd-His').'.json';
        file_put_contents($file,json_encode(['created_at'=>gmdate(DATE_ATOM),'database'=>'mysqldump required'],JSON_UNESCAPED_SLASHES));
        return (new Response())->json(['status'=>'created','file'=>basename($file)]);
    }
    public function restore(Request $request): Response { return (new Response())->json(['status'=>'restore endpoint requires explicit administrator confirmation and mysqldump-compatible backup'],202); }
}
