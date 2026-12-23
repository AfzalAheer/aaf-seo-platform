<?php
declare(strict_types=1);
namespace AAF\Cache;
final class CacheManager {
    public function __construct(private readonly array $capabilities, private readonly string $fileDirectory, private readonly mixed $redis=null){}
    public function driver(): CacheInterface{
        if(($this->capabilities['redis']??false)&&is_object($this->redis)){return new RedisCache($this->redis);}
        if(($this->capabilities['apcu']??false)&&function_exists('apcu_fetch')){return new ApcuCache();}
        return new FileCache($this->fileDirectory);
    }
}
