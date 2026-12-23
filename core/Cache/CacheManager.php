<?php

/**
 * core/Cache/CacheManager.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Cache;
/**
 * CacheManager class implementation.
 */
final class CacheManager {
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly array $capabilities, private readonly string $fileDirectory, private readonly mixed $redis=null){}
    /**
     * Execute the driver operation.
     *
     * @return mixed
     */
    public function driver(): CacheInterface{
        if(($this->capabilities['redis']??false)&&is_object($this->redis)){return new RedisCache($this->redis);}
        if(($this->capabilities['apcu']??false)&&function_exists('apcu_fetch')){return new ApcuCache();}
        return new FileCache($this->fileDirectory);
    }
}
