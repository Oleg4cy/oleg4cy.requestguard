<?php

namespace Oleg4cy\RequestGuard\Storage;

use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Cache\Adapter\RedisAdapter;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Lock\LockFactory;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Lock\Store\RedisStore as LockRedisStore;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\SemaphoreFactory;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\Store\RedisStore as SemaphoreRedisStore;

class RedisStorage
{
    private RedisAdapter $cache;
    private LockFactory $lockFactory;
    private SemaphoreFactory $semaphoreFactory;

    public function __construct(\Redis $redis)
    {
        $this->cache = new RedisAdapter($redis, 'requestguard');
        $this->lockFactory = new LockFactory(new LockRedisStore($redis));
        $this->semaphoreFactory = new SemaphoreFactory(new SemaphoreRedisStore($redis));
    }

    public function getCache(): RedisAdapter
    {
        return $this->cache;
    }

    public function getLockFactory(): LockFactory
    {
        return $this->lockFactory;
    }

    public function getSemaphoreFactory(): SemaphoreFactory
    {
        return $this->semaphoreFactory;
    }
}
