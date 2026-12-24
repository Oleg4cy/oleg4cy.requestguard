<?php

namespace Oleg4cy\RequestGuard\Storage;

use Oleg4cy\RequestGuard\Settings;
use RuntimeException;
use Throwable;

class StorageFactory
{
    private static FileStorage|RedisStorage|null $storage = null;
    private static bool $storageInitializationFailed = false;
    public const REDIS_INITIALIZATION_FAILURE = 1001;
    public const FILESYSTEM_INITIALIZATION_FAILURE = 1002;

    private const CONNECT_TIMEOUT = 1.0;
    private const READ_TIMEOUT = 1.0;

    public static function resolve(array $settings): array
    {
        $driver = $settings['storage_driver'] ?? 'auto';
        if (!in_array($driver, ['auto', 'filesystem', 'redis'], true)) {
            throw new RuntimeException('Unsupported storage driver.');
        }

        if ($driver === 'auto') {
            $redis = Settings::getBitrixRedisConfig();
            if ($redis !== null) {
                try {
                    $connection = self::connectRedis($redis);
                    new RedisStorage($connection);
                    return ['storage_resolved_driver' => 'redis'] + $redis;
                } catch (Throwable $exception) {
                    // Automatic mode falls back to filesystem if Bitrix Redis is unavailable.
                }
            }
            $driver = 'filesystem';
        }

        if ($driver === 'filesystem') {
            try {
                $directory = self::resolveDirectory((string) ($settings['storage_directory'] ?? ''));
                new FileStorage($directory);
            } catch (Throwable $exception) {
                throw new RuntimeException(
                    'Filesystem storage initialization failed.',
                    self::FILESYSTEM_INITIALIZATION_FAILURE,
                    $exception
                );
            }
            return ['storage_resolved_driver' => 'filesystem', 'storage_directory' => $directory];
        }

        $parameters = [
            'redis_host' => (string) ($settings['redis_host'] ?? ''),
            'redis_port' => (string) ($settings['redis_port'] ?? '6379'),
            'redis_password' => (string) ($settings['redis_password'] ?? ''),
            'redis_database' => (string) ($settings['redis_database'] ?? '0'),
        ];
        try {
            $connection = self::connectRedis($parameters);
            new RedisStorage($connection);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Redis initialization failed.',
                self::REDIS_INITIALIZATION_FAILURE,
                $exception
            );
        }
        return ['storage_resolved_driver' => 'redis'] + $parameters;
    }

    public static function create(array $settings): FileStorage|RedisStorage
    {
        $driver = $settings['storage_resolved_driver'] ?? null;
        if ($driver === 'filesystem') {
            return new FileStorage((string) ($settings['storage_directory'] ?? ''));
        }
        if ($driver === 'redis') {
            return new RedisStorage(self::connectRedis($settings));
        }
        throw new RuntimeException('Resolved storage driver is invalid.');
    }

    public static function getStorage(): FileStorage|RedisStorage
    {
        if (self::$storage !== null) {
            return self::$storage;
        }
        if (self::$storageInitializationFailed) {
            throw new RuntimeException('Storage initialization failed.');
        }

        try {
            self::$storage = self::create(Settings::getResolvedStorage());
        } catch (Throwable) {
            self::$storageInitializationFailed = true;
            throw new RuntimeException('Storage initialization failed.');
        }

        return self::$storage;
    }

    public static function getDefaultDirectory(): string
    {
        $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        $siteId = substr(hash('sha256', $documentRoot !== '' ? $documentRoot : getcwd()), 0, 16);

        return rtrim(sys_get_temp_dir(), '/') . '/oleg4cy-requestguard-' . $siteId;
    }

    private static function resolveDirectory(string $directory): string
    {
        if (trim($directory) === '') {
            $directory = self::getDefaultDirectory();
        }
        if ($directory[0] !== '/') {
            throw new RuntimeException('Filesystem storage directory must be absolute.');
        }

        $directory = rtrim($directory, '/') ?: '/';
        if ($directory === '/') {
            throw new RuntimeException('Filesystem storage directory cannot be the filesystem root.');
        }

        $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: null;
        $resolvedPath = realpath($directory);
        if ($resolvedPath === false) {
            $missingParts = [];
            $parent = $directory;
            $resolvedParent = realpath($parent);
            while ($resolvedParent === false && $parent !== dirname($parent)) {
                $missingParts[] = basename($parent);
                $parent = dirname($parent);
                $resolvedParent = realpath($parent);
            }
            if ($resolvedParent !== false) {
                $resolvedPath = rtrim($resolvedParent, '/');
                foreach (array_reverse($missingParts) as $part) {
                    $resolvedPath .= '/' . $part;
                }
            } else {
                $resolvedPath = $directory;
            }
        }
        if ($documentRoot !== null && ($resolvedPath === $documentRoot || str_starts_with($resolvedPath, rtrim($documentRoot, '/') . '/'))) {
            throw new RuntimeException('Filesystem storage directory must be outside the public document root.');
        }
        return $directory;
    }

    private static function connectRedis(array $parameters): \Redis
    {
        if (!class_exists(\Redis::class)) {
            throw new RuntimeException('Redis extension is unavailable.');
        }
        try {
            $redis = new \Redis();
            $connected = $redis->connect(
                (string) ($parameters['redis_host'] ?? ''),
                (int) ($parameters['redis_port'] ?? 6379),
                self::CONNECT_TIMEOUT,
                null,
                0,
                self::READ_TIMEOUT
            );
            if ($connected !== true) {
                throw new RuntimeException('Redis connection failed.');
            }
            $password = (string) ($parameters['redis_password'] ?? '');
            if ($password !== '' && $redis->auth($password) !== true) {
                throw new RuntimeException('Redis authentication failed.');
            }
            if ($redis->select((int) ($parameters['redis_database'] ?? 0)) !== true) {
                throw new RuntimeException('Redis database selection failed.');
            }
            if ($redis->ping() === false) {
                throw new RuntimeException('Redis server did not respond.');
            }
            return $redis;
        } catch (Throwable $exception) {
            throw new RuntimeException('Redis initialization failed.', 0, $exception);
        }
    }
}
