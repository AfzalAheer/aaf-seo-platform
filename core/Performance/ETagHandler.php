<?php
declare(strict_types=1);
namespace AAF\Performance;
final class ETagHandler {
    public function forContent(string $content): string{ $etag='"'.hash('sha256',$content).'"'; header('ETag: '.$etag); return $etag; }
    public function isNotModified(string $etag,?string $ifNoneMatch): bool{return $ifNoneMatch!==null&&trim($ifNoneMatch)===$etag;}
}
