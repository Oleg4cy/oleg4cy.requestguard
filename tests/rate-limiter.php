<?php

use Oleg4cy\RequestGuard\Limiter\Rate;
use Oleg4cy\RequestGuard\Storage\FileStorage;
use Oleg4cy\RequestGuard\Storage\RedisStorage;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';
require dirname(__DIR__) . '/lib/Storage/FileStorage.php';
require dirname(__DIR__) . '/lib/Storage/RedisStorage.php';
require dirname(__DIR__) . '/lib/Limiter/Rate.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

$directory = sys_get_temp_dir() . '/requestguard-rate-' . bin2hex(random_bytes(8));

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
        $firstLimiter = new Rate($firstStorage->getCache(), $firstStorage->getLockFactory());
        $secondLimiter = new Rate($secondStorage->getCache(), $secondStorage->getLockFactory());
        $allow = static fn ($limiter, $client, $profile, $clientLimit, $profileLimit, $window = 10) =>
            $limiter->check($tag . $client, $tag . $profile, $clientLimit, $profileLimit, $window)['accepted'];

        check($allow($firstLimiter, 'c', 'pc', 1, 0) && !$allow($secondLimiter, 'c', 'pc', 1, 0), 'client limit/shared instances');
        check($allow($firstLimiter, 'c1', 'pp', 0, 1) && !$allow($firstLimiter, 'c2', 'pp', 0, 1), 'profile limit');
        check($allow($firstLimiter, 'x', 'both', 1, 1) && !$allow($firstLimiter, 'x', 'both', 1, 1), 'both limits');
        check($allow($firstLimiter, 'same-client', 'profile-one', 1, 0) && $allow($firstLimiter, 'same-client', 'profile-two', 1, 0), 'same client is isolated across profiles');
        check($allow($firstLimiter, 'client-one', 'same-profile', 0, 1) && !$allow($firstLimiter, 'client-two', 'same-profile', 0, 1), 'different clients share profile limit');
        check($allow($firstLimiter, 'zero', 'zero', 0, 0) && $allow($firstLimiter, 'z2', 'zero', 1, 0), 'zero disables scope');
        check($allow($firstLimiter, 'expire', 'expire', 1, 0, 1), 'window starts');
        sleep(2);
        check($allow($firstLimiter, 'expire', 'expire', 1, 0, 1), 'window recovers');
        echo "Rate limiter $name passed.\n";
    }
} finally {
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
