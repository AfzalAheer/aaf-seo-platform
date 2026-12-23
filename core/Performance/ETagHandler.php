<?php

/**
 * core/Performance/ETagHandler.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Performance;
/**
 * ETagHandler class implementation.
 */
final class ETagHandler {
    /**
     * Execute the forContent operation.
     *
     * @return mixed
     */
    public function forContent(string $content): string{ $etag='"'.hash('sha256',$content).'"'; header('ETag: '.$etag); return $etag; }
    /**
     * Execute the isNotModified operation.
     *
     * @return mixed
     */
    public function isNotModified(string $etag,?string $ifNoneMatch): bool{return $ifNoneMatch!==null&&trim($ifNoneMatch)===$etag;}
}
