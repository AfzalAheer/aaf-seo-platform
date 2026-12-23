<?php
declare(strict_types=1);
namespace AAF\Diagnostics;
final class SecurityAuditor {
    public function audit(string $root): array{$findings=[];foreach([$root . '/.env',$root.'/.env.example'] as $file){if(is_file($file)&&is_readable($file)&&filesize($file)>0){$findings[]=[$file,'reviewed, ensure secrets are not committed'];}}return $findings;}
}
