<?php

namespace Oleg4cy\RequestGuard\Storage;

use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Oleg4cy\RequestGuard\Vendor\Psr\Cache\CacheItemInterface;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Lock\LockFactory;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\Exception\SemaphoreAcquiringException;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\Exception\SemaphoreExpiredException;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\Key;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\PersistingStoreInterface;
use RuntimeException;

class FileSemaphoreStore implements PersistingStoreInterface
{
    private const STATE = self::class;

    public function __construct(private FilesystemAdapter $cache, private LockFactory $lockFactory)
    {
    }

    public function save(Key $key, float $ttlInSecond): void
    {
        $token = $this->token($key);
        $lock = $this->lockFactory->createLock($this->cacheKey($key));
        if (!$lock->acquire(true)) {
            throw new RuntimeException('Unable to acquire semaphore state lock.');
        }
        try {
            $item = $this->cache->getItem($this->cacheKey($key));
            $permits = $item->isHit() ? $item->get() : [];
            $now = microtime(true);
            $permits = array_filter($permits, static fn (array $permit): bool => $permit['expires'] > $now);
            if (!isset($permits[$token]) && array_sum(array_column($permits, 'weight')) + $key->getWeight() > $key->getLimit()) {
                throw new SemaphoreAcquiringException($key, 'the resource capacity is exhausted');
            }
            $permits[$token] = ['weight' => $key->getWeight(), 'expires' => $now + $ttlInSecond];
            $this->persist($item, $permits);
        } finally {
            $lock->release();
        }
    }

    public function delete(Key $key): void
    {
        $lock = $this->lockFactory->createLock($this->cacheKey($key));
        if (!$lock->acquire(true)) {
            throw new RuntimeException('Unable to acquire semaphore state lock.');
        }
        try {
            $item = $this->cache->getItem($this->cacheKey($key));
            if ($item->isHit()) {
                $permits = $item->get();
                unset($permits[$this->token($key)]);
                $permits = array_filter($permits, static fn (array $permit): bool => $permit['expires'] > microtime(true));
                $this->persist($item, $permits);
            }
        } finally {
            $lock->release();
        }
    }

    public function exists(Key $key): bool
    {
        $item = $this->cache->getItem($this->cacheKey($key));
        $permit = $item->isHit() ? ($item->get()[$this->token($key)] ?? null) : null;
        return null !== $permit && $permit['expires'] > microtime(true);
    }

    public function putOffExpiration(Key $key, float $ttlInSecond): void
    {
        $lock = $this->lockFactory->createLock($this->cacheKey($key));
        if (!$lock->acquire(true)) {
            throw new RuntimeException('Unable to acquire semaphore state lock.');
        }
        try {
            $item = $this->cache->getItem($this->cacheKey($key));
            $permits = $item->isHit() ? $item->get() : [];
            $token = $this->token($key);
            if (!isset($permits[$token]) || $permits[$token]['expires'] <= microtime(true)) {
                throw new SemaphoreExpiredException($key, 'the permit no longer exists');
            }
            $permits[$token]['expires'] = microtime(true) + $ttlInSecond;
            $this->persist($item, $permits);
        } finally {
            $lock->release();
        }
    }

    private function token(Key $key): string
    {
        if (!$key->hasState(self::STATE)) {
            $key->setState(self::STATE, bin2hex(random_bytes(32)));
        }
        return $key->getState(self::STATE);
    }

    private function cacheKey(Key $key): string
    {
        return 'semaphore-' . hash('sha256', (string) $key);
    }

    private function persist(CacheItemInterface $item, array $permits): void
    {
        if ($permits === []) {
            if (!$this->cache->deleteItem($item->getKey())) {
                throw new RuntimeException('Unable to delete semaphore state.');
            }
            return;
        }
        $item->set($permits);
        $expires = max(array_column($permits, 'expires'));
        $item->expiresAfter(max(1, (int) ceil($expires - microtime(true))));
        if (!$this->cache->save($item)) {
            throw new RuntimeException('Unable to persist semaphore state.');
        }
    }
}
