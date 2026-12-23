<?php

/**
 * core/Cache/RedisCache.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Cache;
/**
 * RedisCache class implementation.
 */
final class RedisCache implements CacheInterface {
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly mixed $redis){}
    /**
     * Execute the get operation.
     *
     * @return mixed
     */
    public function get(string $key,mixed $default=null):mixed{if(!is_object($this->redis)||!method_exists($this->redis,'get')){return $default;} $v=$this->redis->get($key);return $v===false||$v===null?$default:json_decode((string)$v,true);}
    /**
     * Execute the set operation.
     *
     * @return mixed
     */
    public function set(string $key,mixed $value,int $ttl=3600):bool{return is_object($this->redis)&&method_exists($this->redis,'setex')&&(bool)$this->redis->setex($key,$ttl,json_encode($value,JSON_THROW_ON_ERROR));}
    /**
     * Execute the delete operation.
     *
     * @return mixed
     */
    public function delete(string $key):bool{return is_object($this->redis)&&method_exists($this->redis,'del')&&(bool)$this->redis->del($key);}
    /**
     * Execute the clear operation.
     *
     * @return mixed
     */
    public function clear():bool{return is_object($this->redis)&&method_exists($this->redis,'flushDB')&&(bool)$this->redis->flushDB();}
}
