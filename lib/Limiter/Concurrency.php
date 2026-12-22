<?php

namespace Oleg4cy\RequestGuard\Limiter;

use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\SemaphoreFactory;
use Oleg4cy\RequestGuard\Vendor\Symfony\Component\Semaphore\SemaphoreInterface;

class Concurrency
{
    public function __construct(private SemaphoreFactory $semaphoreFactory)
    {
    }

    /** @return array{accepted: bool, exceeded: array<int, string>, semaphores: array<string, SemaphoreInterface>} */
    public function acquire(
        string $clientId,
        string $profileId,
        int $clientLimit,
        int $profileLimit,
        float $permitLifetimeSeconds
    ): array {
        if ($clientLimit < 0 || $profileLimit < 0 || $permitLifetimeSeconds <= 0) {
            throw new \InvalidArgumentException('Limits must be non-negative and permit lifetime must be positive.');
        }

        $acquired = [];
        foreach ([
            'client' => [$this->clientResourceId($profileId, $clientId), $clientLimit],
            'profile' => [$this->profileResourceId($profileId), $profileLimit],
        ] as $scope => [$id, $limit]) {
            if ($limit === 0) {
                continue;
            }

            try {
                $semaphore = $this->semaphoreFactory->createSemaphore(
                    $id,
                    $limit,
                    1,
                    $permitLifetimeSeconds,
                    false
                );
                $wasAcquired = $semaphore->acquire();
            } catch (\Throwable $exception) {
                try {
                    $this->release($acquired);
                } catch (\Throwable) {
                    // Preserve the acquisition error that caused rollback.
                }
                throw $exception;
            }
            if (!$wasAcquired) {
                $this->release($acquired);
                return ['accepted' => false, 'exceeded' => [$scope], 'semaphores' => []];
            }
            $acquired[$scope] = $semaphore;
        }

        return ['accepted' => true, 'exceeded' => [], 'semaphores' => $acquired];
    }

    /** @param array<string, SemaphoreInterface> $semaphores */
    public function release(array $semaphores): void
    {
        $firstException = null;
        foreach ($semaphores as $semaphore) {
            try {
                $semaphore->release();
            } catch (\Throwable $exception) {
                $firstException ??= $exception;
            }
        }
        if ($firstException !== null) {
            throw $firstException;
        }
    }

    private function clientResourceId(string $profileId, string $clientId): string
    {
        return 'requestguard-concurrency-client-' . hash('sha256', strlen($profileId) . ':' . $profileId . strlen($clientId) . ':' . $clientId);
    }

    private function profileResourceId(string $profileId): string
    {
        return 'requestguard-concurrency-profile-' . hash('sha256', strlen($profileId) . ':' . $profileId);
    }
}
