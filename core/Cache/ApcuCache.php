<?php
declare(strict_types=1);
namespace AAF\Cache;
final class ApcuCache implements CacheInterface {
    public function get(string $key,mixed $default=null):mixed{return function_exists('apcu_fetch')?(apcu_fetch($key,$success)?($success?apcu_fetch($key):$default):$default):$default;}
    public function set(string $key,mixed $value,int $ttl=3600):bool{return function_exists('apcu_store')&&apcu_store($key,$value,$ttl);}
    public function delete(string $key):bool{return function_exists('apcu_delete')&&apcu_delete($key);}
    public function clear():bool{return function_exists('apcu_clear_cache')&&apcu_clear_cache();}
}
