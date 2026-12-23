<?php

use Oleg4cy\RequestGuard\Settings;
use Oleg4cy\RequestGuard\Storage\FileStorage;
use Oleg4cy\RequestGuard\Storage\RedisStorage;
use Oleg4cy\RequestGuard\Storage\StorageFactory;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';
if (!class_exists(\Bitrix\Main\Config\Configuration::class)) {
    class StorageFactoryTestConfiguration
    {
        public static array $values = [];

        public static function getValue(string $key): mixed
        {
            return self::$values[$key] ?? null;
        }
    }
    class_alias(StorageFactoryTestConfiguration::class, \Bitrix\Main\Config\Configuration::class);
}
require dirname(__DIR__) . '/lib/Settings.php';
require dirname(__DIR__) . '/lib/Storage/FileStorage.php';
require dirname(__DIR__) . '/lib/Storage/RedisStorage.php';
require dirname(__DIR__) . '/lib/Storage/StorageFactory.php';

function scenario(string $name, callable $test): void
{
    $test();
    echo "PASS: {$name}\n";
}

function skipScenario(string $name, string $reason): void
{
    echo "SKIP: {$name} ({$reason})\n";
}

function checkFactory(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectFailure(callable $test, ?int $code = null): void
{
    try {
        $test();
    } catch (Throwable $exception) {
        if ($code !== null) {
            checkFactory($exception->getCode() === $code, 'unexpected exception code');
        }
        return;
    }
    throw new RuntimeException('Expected the operation to fail.');
}

$root = sys_get_temp_dir() . '/requestguard-factory-' . bin2hex(random_bytes(8));
$publicRoot = $root . '/public';
mkdir($publicRoot, 0700, true);
$_SERVER['DOCUMENT_ROOT'] = $publicRoot;
$baseSettings = [
    'storage_driver' => 'filesystem',
    'storage_directory' => $root . '/explicit',
    'redis_host' => '',
    'redis_port' => '6379',
    'redis_password' => '',
    'redis_database' => '0',
];

scenario('explicit filesystem resolution', function () use ($baseSettings): void {
    $resolved = StorageFactory::resolve($baseSettings);
    checkFactory($resolved['storage_resolved_driver'] === 'filesystem', 'wrong resolved driver');
});

scenario('filesystem creation using resolved settings', function () use ($baseSettings): void {
    checkFactory(StorageFactory::create(StorageFactory::resolve($baseSettings)) instanceof FileStorage, 'wrong storage instance');
});

scenario('automatic mode without Bitrix Redis configuration', function () use ($baseSettings): void {
    StorageFactoryTestConfiguration::$values['cache'] = null;
    $settings = $baseSettings;
    $settings['storage_driver'] = 'auto';
    $resolved = StorageFactory::resolve($settings);
    checkFactory($resolved['storage_resolved_driver'] === 'filesystem', 'automatic mode did not choose filesystem');
});

$redisHost = getenv('REDIS_HOST');
$redisEnabled = $redisHost !== false && trim($redisHost) !== '';
$redisPort = getenv('REDIS_PORT') ?: '6379';
$redisPassword = getenv('REDIS_PASSWORD') ?: '';
$redisSettings = $baseSettings;
$redisSettings['storage_driver'] = 'redis';
$redisSettings['redis_host'] = $redisEnabled ? $redisHost : '127.0.0.1';
$redisSettings['redis_port'] = (string) $redisPort;
$redisSettings['redis_password'] = $redisPassword;

scenario('automatic fallback when configured Bitrix Redis is unavailable', function () use ($baseSettings): void {
    StorageFactoryTestConfiguration::$values['cache'] = [
        'type' => ['extension' => 'redis'],
        'servers' => [['host' => '127.0.0.1', 'port' => 1]],
    ];
    $settings = $baseSettings;
    $settings['storage_driver'] = 'auto';
    checkFactory(StorageFactory::resolve($settings)['storage_resolved_driver'] === 'filesystem', 'automatic fallback failed');
});

scenario('explicit Redis failure without filesystem fallback', function () use ($redisSettings): void {
    $unavailable = $redisSettings;
    $unavailable['redis_port'] = '1';
    expectFailure(static fn () => StorageFactory::resolve($unavailable), StorageFactory::REDIS_INITIALIZATION_FAILURE);
});

if ($redisEnabled) {
    scenario('automatic mode with compatible and reachable Bitrix Redis configuration', function () use ($baseSettings, $redisSettings): void {
        StorageFactoryTestConfiguration::$values['cache'] = [
            'type' => ['extension' => 'redis'],
            'servers' => [[
                'host' => $redisSettings['redis_host'],
                'port' => (int) $redisSettings['redis_port'],
            ]],
        ];
        $settings = $baseSettings;
        $settings['storage_driver'] = 'auto';
        $resolved = StorageFactory::resolve($settings);
        checkFactory($resolved['storage_resolved_driver'] === 'redis', 'automatic mode did not select configured Redis');
    });

    scenario('explicit Redis resolution', function () use ($redisSettings): void {
        checkFactory(StorageFactory::resolve($redisSettings)['storage_resolved_driver'] === 'redis', 'Redis resolution failed');
    });

    scenario('Redis creation using resolved settings', function () use ($redisSettings): void {
        checkFactory(StorageFactory::create(StorageFactory::resolve($redisSettings)) instanceof RedisStorage, 'wrong storage instance');
    });

    scenario('creation using saved resolved settings without repeating automatic discovery', function () use ($baseSettings, $redisSettings): void {
        StorageFactoryTestConfiguration::$values['cache'] = [
            'type' => ['extension' => 'redis'],
            'servers' => [['host' => $redisSettings['redis_host'], 'port' => (int) $redisSettings['redis_port']]],
        ];
        $settings = $baseSettings;
        $settings['storage_driver'] = 'auto';
        $resolved = StorageFactory::resolve($settings);
        StorageFactoryTestConfiguration::$values['cache'] = null;
        checkFactory(StorageFactory::create($resolved) instanceof RedisStorage, 'resolved Redis settings depended on discovery');
    });
} else {
    foreach ([
        'automatic mode with compatible and reachable Bitrix Redis configuration',
        'explicit Redis resolution',
        'Redis creation using resolved settings',
        'creation using saved resolved settings without repeating automatic discovery',
    ] as $name) {
        skipScenario($name, 'REDIS_HOST is not set');
    }
}

scenario('invalid storage driver rejection', function () use ($baseSettings): void {
    $settings = $baseSettings;
    $settings['storage_driver'] = 'unknown';
    expectFailure(static fn () => StorageFactory::resolve($settings));
});

scenario('relative filesystem directory rejection', function () use ($baseSettings): void {
    $settings = $baseSettings;
    $settings['storage_directory'] = 'relative/path';
    expectFailure(static fn () => StorageFactory::resolve($settings));
});

scenario('root filesystem directory rejection', function () use ($baseSettings): void {
    $settings = $baseSettings;
    $settings['storage_directory'] = '/';
    expectFailure(static fn () => StorageFactory::resolve($settings));
});

scenario('filesystem directory inside public document root rejection', function () use ($baseSettings, $publicRoot): void {
    $settings = $baseSettings;
    $settings['storage_directory'] = $publicRoot . '/storage';
    expectFailure(static fn () => StorageFactory::resolve($settings));
});

if (is_dir($root)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $entry) {
        $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($root);
}
