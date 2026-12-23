<?php

use Oleg4cy\RequestGuard\Limiter\Concurrency;
use Oleg4cy\RequestGuard\Storage\FileStorage;
use Oleg4cy\RequestGuard\Storage\RedisStorage;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';
require dirname(__DIR__) . '/lib/Storage/FileStorage.php';
require dirname(__DIR__) . '/lib/Storage/FileSemaphoreStore.php';
require dirname(__DIR__) . '/lib/Storage/RedisStorage.php';
require dirname(__DIR__) . '/lib/Limiter/Concurrency.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

$directory = sys_get_temp_dir() . '/requestguard-concurrency-' . bin2hex(random_bytes(8));
$heldPermits = [];

try {
    $redis = new Redis();
    $redis->connect(getenv('REDIS_HOST') ?: '127.0.0.1', (int) (getenv('REDIS_PORT') ?: 6379));
    if (($password = getenv('REDIS_PASSWORD')) !== false && $password !== '') {
        $redis->auth($password);
    }

    $storagePairs = [
        'file' => [new FileStorage($directory), new FileStorage($directory)],
        'redis' => [new RedisStorage($redis), new RedisStorage($redis)],
    ];

    foreach ($storagePairs as $name => [$firstStorage, $secondStorage]) {
        $tag = $name . '-' . bin2hex(random_bytes(8));
        $firstLimiter = new Concurrency($firstStorage->getSemaphoreFactory());
        $secondLimiter = new Concurrency($secondStorage->getSemaphoreFactory());
        $take = static function ($limiter, $client, $profile, $clientLimit, $profileLimit, $ttl = 5) use ($tag, &$heldPermits) {
            $result = $limiter->acquire($tag . $client, $tag . $profile, $clientLimit, $profileLimit, $ttl);
            if ($result['accepted']) {
                $heldPermits[] = $result['semaphores'];
            }

            return $result;
        };

        check($take($firstLimiter, 'c', 'pc', 1, 0)['accepted'] && !$take($secondLimiter, 'c', 'pc', 1, 0)['accepted'], 'client limit/shared instances');
        check($take($firstLimiter, 'c1', 'pp', 0, 1)['accepted'] && !$take($firstLimiter, 'c2', 'pp', 0, 1)['accepted'], 'profile capacity');
        check($take($firstLimiter, 'c', 'both', 1, 1)['accepted'] && !$take($firstLimiter, 'c', 'both', 1, 1)['accepted'], 'both limits');
        check($take($firstLimiter, 'same-client', 'profile-one', 1, 0)['accepted'] && $take($firstLimiter, 'same-client', 'profile-two', 1, 0)['accepted'], 'same client is isolated across profiles');
        check($take($firstLimiter, 'client-one', 'same-profile', 0, 1)['accepted'] && !$take($firstLimiter, 'client-two', 'same-profile', 0, 1)['accepted'], 'different clients share profile capacity');
        check($take($firstLimiter, 'z', 'z', 0, 0)['accepted'] && $take($firstLimiter, 'z2', 'z', 1, 0)['accepted'], 'zero disables scopes');

        $block = $take($firstLimiter, 'block', 'rollback', 0, 1);
        check($block['accepted'], 'fills profile');
        $failed = $firstLimiter->acquire($tag . 'rollback-client', $tag . 'rollback', 1, 1, 5);
        check(!$failed['accepted'], 'profile rejection rolls back acquired client');
        check($take($firstLimiter, 'rollback-client', 'rollback', 1, 0)['accepted'], 'rollback restored client capacity');

        $heldRequest = $take($firstLimiter, 'rel', 'rel', 2, 0);
        $otherRequest = $take($firstLimiter, 'rel', 'rel', 2, 0);
        $firstLimiter->release($heldRequest['semaphores']);
        check($take($firstLimiter, 'rel', 'rel', 2, 0)['accepted'], 'released permit restores one slot while preserving the other permit');
        check(!$take($firstLimiter, 'rel', 'rel', 2, 0)['accepted'], 'other request permit remains held');

        $take($firstLimiter, 'exp', 'exp', 1, 0, 0.3);
        usleep(500000);
        check($take($firstLimiter, 'exp', 'exp', 1, 0)['accepted'], 'capacity recovers after expiration');
        echo "Concurrency limiter $name passed.\n";
    }
} finally {
    foreach ($heldPermits as $permits) {
        foreach ($permits as $semaphore) {
            if ($semaphore->isAcquired()) {
                $semaphore->release();
            }
        }
    }

    if (is_dir($directory)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($directory);
    }
}
