<?php

namespace Oleg4cy\RequestGuard\Limiter;

use Oleg4cy\RequestGuard\Log\Logger;
use Oleg4cy\RequestGuard\Settings;
use Oleg4cy\RequestGuard\Storage\StorageFactory;
use Throwable;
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

    public static function handle(array $profile): bool
    {
        $mode = $profile['rate_limit_mode'] ?? 'off';
        if ($mode === 'off') {
            return false;
        }

        $error = Settings::validateRate($profile);
        if ($error !== null) {
            Logger::write($profile, 'configuration_error', [
                'mode' => is_string($mode) ? $mode : '',
                'limiter' => 'rate',
                'error' => $error,
            ]);
            return false;
        }

        $clientLimit = (int) $profile['rate_limit_per_client'];
        $profileLimit = (int) $profile['rate_limit_per_profile'];
        $interval = (int) $profile['rate_limit_interval'];
        if ($clientLimit === 0 && $profileLimit === 0) {
            return false;
        }

        try {
            $storage = StorageFactory::getStorage();
            $limiter = new self($storage->getCache(), $storage->getLockFactory());
            $result = $limiter->check(
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                (string) ($profile['id'] ?? ''),
                $clientLimit,
                $profileLimit,
                $interval
            );
        } catch (Throwable) {
            Logger::write($profile, 'storage_error', [
                'limiter' => 'rate',
                'mode' => $mode,
            ]);
            return false;
        }

        if ($result['accepted']) {
            return false;
        }

        Logger::write($profile, 'rate_limit_exceeded', [
            'mode' => $mode,
            'exceeded' => $result['exceeded'],
            'client_limit' => $clientLimit,
            'profile_limit' => $profileLimit,
            'interval_seconds' => $interval,
        ]);

        return $mode === 'enforce';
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
