<?php

namespace Oleg4cy\RequestGuard\Limiter;

use Oleg4cy\RequestGuard\Vendor\Psr\Cache\CacheItemPoolInterface;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Lock\LockFactory;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\RateLimiter\RateLimiterFactory;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\RateLimiter\Storage\CacheStorage;

class Rate
{
    private CacheItemPoolInterface $cache;
    private LockFactory $lockFactory;

    public function __construct(CacheItemPoolInterface $cache, LockFactory $lockFactory)
    {
        $this->cache = $cache;
        $this->lockFactory = $lockFactory;
    }

    public function check(
        string $clientId,
        string $profileId,
        int $clientLimit,
        int $profileLimit,
        int $intervalSeconds
    ): array {
        if ($clientLimit < 0 || $profileLimit < 0 || $intervalSeconds < 1) {
            throw new \InvalidArgumentException('Limits must be non-negative and interval must be positive.');
        }

        $exceeded = [];
        foreach ([
            'client' => [$this->clientResourceId($profileId, $clientId), $clientLimit],
            'profile' => [$this->hashId($profileId), $profileLimit],
        ] as $scope => [$id, $limit]) {
            if ($limit === 0) {
                continue;
            }

            $limiter = new RateLimiterFactory([
                'id' => 'requestguard-' . $scope,
                'policy' => 'fixed_window',
                'limit' => $limit,
                'interval' => $intervalSeconds . ' seconds',
            ], new CacheStorage($this->cache), $this->lockFactory)->create($id);

            if (!$limiter->consume()->isAccepted()) {
                $exceeded[] = $scope;
            }
        }

        return ['accepted' => $exceeded === [], 'exceeded' => $exceeded];
    }

    private function clientResourceId(string $profileId, string $clientId): string
    {
        return 'requestguard-rate-client-' . hash('sha256', strlen($profileId) . ':' . $profileId . strlen($clientId) . ':' . $clientId);
    }

    private function hashId(string $id): string
    {
        return 'requestguard-rate-profile-' . hash('sha256', strlen($id) . ':' . $id);
    }
}
