<?php

/**
 * core/Diagnostics/FileIntegrityMonitor.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Diagnostics;
/**
 * FileIntegrityMonitor class implementation.
 */
final class FileIntegrityMonitor {
    /**
     * Execute the build operation.
     *
     * @return mixed
     */
    public function build(string $root,string $manifest): array{$files=[];$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));foreach($iterator as $file){if(!$file->isFile()||str_contains($file->getPathname(),'/vendor/')||str_contains($file->getPathname(),'/storage/'))continue;$path=str_replace('\\','/',substr($file->getPathname(),strlen(rtrim($root,'/'))+1));$files[$path]=hash_file('sha256',$file->getPathname());}file_put_contents($manifest,json_encode($files,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));return $files;}
    /**
     * Execute the verify operation.
     *
     * @return mixed
     */
    public function verify(string $root,string $manifest): array{$expected=is_file($manifest)?json_decode((string)file_get_contents($manifest),true):[];if(!is_array($expected)){return ['error'=>'Invalid manifest'];}$changed=[];foreach($expected as $path=>$hash){$file=rtrim($root,'/').'/'.$path;if(!is_file($file)||hash_file('sha256',$file)!==$hash){$changed[]=$path;}}return $changed;}
}
