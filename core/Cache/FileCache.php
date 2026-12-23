<?php
declare(strict_types=1);
namespace AAF\Cache;
final class FileCache implements CacheInterface {
    public function __construct(private readonly string $directory){if(!is_dir($directory)){mkdir($directory,0700,true);} }
    public function get(string $key,mixed $default=null):mixed{$f=$this->file($key);if(!is_file($f)){return $default;} $d=json_decode((string)file_get_contents($f),true);if(!is_array($d)||($d['expires']??0)<time()){return $default;}return $d['value']??$default;}
    public function set(string $key,mixed $value,int $ttl=3600):bool{return file_put_contents($this->file($key),json_encode(['expires'=>time()+max(0,$ttl),'value'=>$value],JSON_THROW_ON_ERROR))!==false;}
    public function delete(string $key):bool{$f=$this->file($key);return !is_file($f)||unlink($f);}
    public function clear():bool{foreach(glob(rtrim($this->directory,'/').'/*.cache')?:[] as $f){unlink($f);}return true;}
    private function file(string $key):string{return rtrim($this->directory,'/').'/'.hash('sha256',$key).'.cache';}
}
