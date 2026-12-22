<?php

use Oleg4cy\RequestGuard\Storage\FileStorage;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';
require dirname(__DIR__) . '/lib/Storage/FileStorage.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        throw new RuntimeException("FAIL: $message");
    }
}

$directory = sys_get_temp_dir() . '/requestguard-' . bin2hex(random_bytes(8));
$firstLock = null;
$secondLock = null;
try {
    $first = new FileStorage($directory);
    check(true, 'initializes storage');
    $item = $first->getCache()->getItem('shared-value');
    $item->set('value');
    check($first->getCache()->save($item), 'saves cached value');
    $second = new FileStorage($directory);
    $item = $second->getCache()->getItem('shared-value');
    check($item->isHit() && $item->get() === 'value', 'shares cached values');

    $firstLock = $first->getLockFactory()->createLock('resource');
    $secondLock = $second->getLockFactory()->createLock('resource');
    check($firstLock->acquire(), 'acquires first lock');
    check(!$secondLock->acquire(), 'prevents simultaneous second lock');
    $firstLock->release();
    check($secondLock->acquire(), 'acquires second lock after release');
} finally {
    if (is_dir($directory)) {
        if ($firstLock && $firstLock->isAcquired()) {
            $firstLock->release();
        }
        if ($secondLock && $secondLock->isAcquired()) {
            $secondLock->release();
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}

echo "File storage tests passed.\n";
