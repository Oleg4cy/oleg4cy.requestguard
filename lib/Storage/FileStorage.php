<?php

namespace Oleg4cy\RequestGuard\Storage;

use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Lock\LockFactory;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Lock\Store\FlockStore;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\SemaphoreFactory;
use RuntimeException;

class FileStorage
{
    private FilesystemAdapter $cache;
    private LockFactory $lockFactory;

    public function __construct(string $storageDirectory)
    {
        $storageDirectory = rtrim($storageDirectory, '/');
        foreach (['', '/cache', '/locks'] as $suffix) {
            $directory = $storageDirectory . $suffix;
            if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new RuntimeException('Unable to create storage directory: ' . $directory);
            }
            if (!is_writable($directory)) {
                throw new RuntimeException('Storage directory is not writable: ' . $directory);
            }
        }

        $this->cache = new FilesystemAdapter('requestguard', 0, $storageDirectory . '/cache');
        $this->lockFactory = new LockFactory(new FlockStore($storageDirectory . '/locks'));
    }

    public function getCache(): FilesystemAdapter
    {
        return $this->cache;
    }

    public function getLockFactory(): LockFactory
    {
        return $this->lockFactory;
    }

    public function getSemaphoreFactory(): SemaphoreFactory
    {
        return new SemaphoreFactory(new FileSemaphoreStore($this->cache, $this->lockFactory));
    }
}
