<?php

use Oleg4cy\RequestGuard\Storage\FileStorage;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';
require dirname(__DIR__) . '/lib/Storage/FileStorage.php';
require dirname(__DIR__) . '/lib/Storage/FileSemaphoreStore.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

$directory = sys_get_temp_dir() . '/requestguard-semaphore-' . bin2hex(random_bytes(8));
$held = [];
try {
    $first = new FileStorage($directory);
    $second = new FileStorage($directory);
    $factory = $first->getSemaphoreFactory();
    $a = $factory->createSemaphore('a', 2);
    $b = $factory->createSemaphore('a', 2);
    $held[] = $a;
    $held[] = $b;
    check($a->acquire() && $b->acquire(), 'acquires up to capacity');
    check(!$factory->createSemaphore('a', 2)->acquire(), 'rejects exhausted capacity');
    $a->release();
    $held[] = $afterRelease = $factory->createSemaphore('a', 2);
    check($afterRelease->acquire(), 'acquires after release');
    $held[] = $isolated = $factory->createSemaphore('b', 1);
    check($isolated->acquire(), 'isolates resources');
    $shared = $first->getSemaphoreFactory()->createSemaphore('shared', 1);
    $held[] = $shared;
    check($shared->acquire(), 'acquires shared state');
    check(!$second->getSemaphoreFactory()->createSemaphore('shared', 1)->acquire(), 'shares state across storage instances');
    $same = $factory->createSemaphore('repeat', 2);
    $held[] = $same;
    check($same->acquire() && $same->acquire(), 'supports repeated acquisition by owner');
    $weighted = $factory->createSemaphore('weighted', 3, 2);
    $held[] = $weighted;
    check($weighted->acquire(), 'supports weighted permits');
    check(!$factory->createSemaphore('weighted', 3, 2)->acquire(), 'enforces weighted capacity');
    $short = $factory->createSemaphore('expiry', 2, 1, 0.2);
    $long = $factory->createSemaphore('expiry', 2, 1, 3);
    $held[] = $short;
    $held[] = $long;
    check($short->acquire() && $long->acquire(), 'acquires permits with different TTLs');
    usleep(300000);
    check(!$short->isAcquired(), 'expired short-lived permit is no longer acquired');
    $long->refresh();
    check($long->isAcquired(), 'long permit remains after short permit expires');
    $replacement = $factory->createSemaphore('expiry', 2, 1, 3);
    $held[] = $replacement;
    check($replacement->acquire(), 'another permit occupies expired capacity');
    $refreshShort = $factory->createSemaphore('refresh-expiry', 2, 1, 0.2);
    $long2 = $factory->createSemaphore('refresh-expiry', 2, 1, 3);
    $held[] = $refreshShort;
    $held[] = $long2;
    check($refreshShort->acquire() && $long2->acquire(), 'acquires refresh test permits');
    $refreshShort->refresh();
    check($refreshShort->isAcquired(), 'refreshes short permit');
    usleep(300000);
    check($long2->isAcquired(), 'refreshing short permit preserves long permit');
    $last = $factory->createSemaphore('last', 1);
    check($last->acquire(), 'acquires final permit');
    $last->release();
    check(!$last->isAcquired(), 'releases last permit');
    $again = $factory->createSemaphore('last', 1);
    $held[] = $again;
    check($again->acquire(), 'same resource can be acquired after last release');
} finally {
    foreach ($held as $semaphore) {
        if ($semaphore->isAcquired()) {
            $semaphore->release();
        }
    }
    if (is_dir($directory)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}

echo "File semaphore tests passed.\n";
