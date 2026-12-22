<?php

use Oleg4cy\RequestGuard\Storage\RedisStorage;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';
require dirname(__DIR__) . '/lib/Storage/RedisStorage.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

if (!extension_loaded('redis')) {
    throw new RuntimeException('The Redis extension is required.');
}
$redis = new Redis();
$redis->connect(getenv('REDIS_HOST') ?: '127.0.0.1', (int) (getenv('REDIS_PORT') ?: 6379));
if (($password = getenv('REDIS_PASSWORD')) !== false && $password !== '') {
    $redis->auth($password);
}
$prefix = 'requestguard-test-' . bin2hex(random_bytes(8)) . '-';
$held = [];
$itemKey = $prefix . 'cache';
try {
    $first = new RedisStorage($redis);
    $second = new RedisStorage($redis);
    $item = $first->getCache()->getItem($itemKey);
    $item->set('value');
    check($first->getCache()->save($item), 'writes cache item');
    check($second->getCache()->getItem($itemKey)->get() === 'value', 'shares cache across instances');
    check($first->getCache()->deleteItem($itemKey), 'deletes cache item');
    check(!$second->getCache()->getItem($itemKey)->isHit(), 'cache item is deleted');

    $lockA = $first->getLockFactory()->createLock($prefix . 'lock');
    $lockB = $second->getLockFactory()->createLock($prefix . 'lock');
    check($lockA->acquire(), 'acquires lock');
    check(!$lockB->acquire(), 'enforces lock exclusion');
    $lockA->release();
    check($lockB->acquire(), 'acquires lock after release');

    $factory = $first->getSemaphoreFactory();
    $a = $factory->createSemaphore($prefix . 'sem', 2);
    $b = $second->getSemaphoreFactory()->createSemaphore($prefix . 'sem', 2);
    $held = [$a, $b];
    check($a->acquire() && $b->acquire(), 'acquires semaphore capacity');
    check(!$factory->createSemaphore($prefix . 'sem', 2)->acquire(), 'enforces capacity');
    $a->release();
    $again = $factory->createSemaphore($prefix . 'sem', 2);
    $held[] = $again;
    check($again->acquire(), 'acquires permit after release');
    $other = $factory->createSemaphore($prefix . 'other', 1);
    $held[] = $other;
    check($other->acquire(), 'independent semaphore resource');
    $weighted = $factory->createSemaphore($prefix . 'weighted', 3, 2);
    $held[] = $weighted;
    check($weighted->acquire(), 'acquires weighted permits');
    check(!$factory->createSemaphore($prefix . 'weighted', 3, 2)->acquire(), 'enforces weighted capacity');
    $short = $factory->createSemaphore($prefix . 'expiry', 1, 1, 0.2);
    $held[] = $short;
    check($short->acquire(), 'acquires expiring permit');
    usleep(300000);
    check(!$short->isAcquired(), 'permit expires');
    $recovery = $factory->createSemaphore($prefix . 'expiry', 1, 1, 2);
    $held[] = $recovery;
    check($recovery->acquire(), 'capacity recovers after expiration');
} finally {
    if (isset($lockA) && $lockA->isAcquired()) $lockA->release();
    if (isset($lockB) && $lockB->isAcquired()) $lockB->release();
    foreach ($held as $semaphore) if ($semaphore->isAcquired()) $semaphore->release();
    if (isset($first)) $first->getCache()->deleteItem($itemKey);
}
echo "Redis storage tests passed.\n";
