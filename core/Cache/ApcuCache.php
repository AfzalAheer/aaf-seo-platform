<?php

/**
 * core/Cache/ApcuCache.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Cache;
/**
 * ApcuCache class implementation.
 */
final class ApcuCache implements CacheInterface {
    /**
     * Execute the get operation.
     *
     * @return mixed
     */
    public function get(string $key,mixed $default=null):mixed{return function_exists('apcu_fetch')?(apcu_fetch($key,$success)?($success?apcu_fetch($key):$default):$default):$default;}
    /**
     * Execute the set operation.
     *
     * @return mixed
     */
    public function set(string $key,mixed $value,int $ttl=3600):bool{return function_exists('apcu_store')&&apcu_store($key,$value,$ttl);}
    /**
     * Execute the delete operation.
     *
     * @return mixed
     */
    public function delete(string $key):bool{return function_exists('apcu_delete')&&apcu_delete($key);}
    /**
     * Execute the clear operation.
     *
     * @return mixed
     */
    public function clear():bool{return function_exists('apcu_clear_cache')&&apcu_clear_cache();}
}
