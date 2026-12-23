<?php

/**
 * core/Cache/FileCache.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Cache;
/**
 * FileCache class implementation.
 */
final class FileCache implements CacheInterface {
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $directory){if(!is_dir($directory)){mkdir($directory,0700,true);} }
    /**
     * Execute the get operation.
     *
     * @return mixed
     */
    public function get(string $key,mixed $default=null):mixed{$f=$this->file($key);if(!is_file($f)){return $default;} $d=json_decode((string)file_get_contents($f),true);if(!is_array($d)||($d['expires']??0)<time()){return $default;}return $d['value']??$default;}
    /**
     * Execute the set operation.
     *
     * @return mixed
     */
    public function set(string $key,mixed $value,int $ttl=3600):bool{return file_put_contents($this->file($key),json_encode(['expires'=>time()+max(0,$ttl),'value'=>$value],JSON_THROW_ON_ERROR))!==false;}
    /**
     * Execute the delete operation.
     *
     * @return mixed
     */
    public function delete(string $key):bool{$f=$this->file($key);return !is_file($f)||unlink($f);}
    /**
     * Execute the clear operation.
     *
     * @return mixed
     */
    public function clear():bool{foreach(glob(rtrim($this->directory,'/').'/*.cache')?:[] as $f){unlink($f);}return true;}
    /**
     * Execute the file operation.
     *
     * @return mixed
     */
    private function file(string $key):string{return rtrim($this->directory,'/').'/'.hash('sha256',$key).'.cache';}
}
