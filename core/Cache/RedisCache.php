<?php
declare(strict_types=1);
namespace AAF\Cache;
final class RedisCache implements CacheInterface {
    public function __construct(private readonly mixed $redis){}
    public function get(string $key,mixed $default=null):mixed{if(!is_object($this->redis)||!method_exists($this->redis,'get')){return $default;} $v=$this->redis->get($key);return $v===false||$v===null?$default:json_decode((string)$v,true);}
    public function set(string $key,mixed $value,int $ttl=3600):bool{return is_object($this->redis)&&method_exists($this->redis,'setex')&&(bool)$this->redis->setex($key,$ttl,json_encode($value,JSON_THROW_ON_ERROR));}
    public function delete(string $key):bool{return is_object($this->redis)&&method_exists($this->redis,'del')&&(bool)$this->redis->del($key);}
    public function clear():bool{return is_object($this->redis)&&method_exists($this->redis,'flushDB')&&(bool)$this->redis->flushDB();}
}
