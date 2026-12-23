<?php

/**
 * core/Diagnostics/SecurityAuditor.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Diagnostics;
/**
 * SecurityAuditor class implementation.
 */
final class SecurityAuditor {
    /**
     * Execute the audit operation.
     *
     * @return mixed
     */
    public function audit(string $root): array{$findings=[];foreach([$root . '/.env',$root.'/.env.example'] as $file){if(is_file($file)&&is_readable($file)&&filesize($file)>0){$findings[]=[$file,'reviewed, ensure secrets are not committed'];}}return $findings;}
}
