<?php

namespace Oleg4cy\RequestGuard;

use Bitrix\Main\Config\Configuration;
use Bitrix\Main\Config\Option;
use Oleg4cy\RequestGuard\Storage\StorageFactory;
use Throwable;

class Settings
{
    public const MODULE_ID = 'oleg4cy.requestguard';
    public const MODES = ['off', 'monitor', 'enforce'];
    public const PROFILE_DEFAULTS = [
        'name' => '',
        'catalog_prefix' => '',
        'complexity_mode' => 'off',
        'filter_segment' => '',
        'apply_segment' => '',
        'max_properties' => '',
        'max_values' => '',
        'rate_limit_mode' => 'off',
        'rate_limit_per_client' => '0',
        'rate_limit_per_profile' => '0',
        'rate_limit_interval' => '',
        'concurrency_mode' => 'off',
        'concurrency_limit_per_client' => '0',
        'concurrency_limit_per_profile' => '0',
        'concurrency_ttl' => '',
    ];
    public const STORAGE_DEFAULTS = [
        'storage_driver' => 'auto',
        'storage_directory' => '',
        'redis_host' => '',
        'redis_port' => '6379',
        'redis_password' => '',
        'redis_database' => '0',
    ];
    public const LOGGING_DEFAULTS = [
        'logging_enabled' => 'Y',
        'logging_directory' => '',
        'logging_retention_days' => '7',
    ];
    public const STORAGE_DRIVERS = ['auto', 'filesystem', 'redis'];

    private const FIELDS = ['catalog_prefix', 'filter_segment', 'apply_segment', 'max_properties', 'max_values'];

    public static function getStorage(): array
    {
        $values = [];
        foreach (self::STORAGE_DEFAULTS as $name => $default) {
            $values[$name] = Option::get(self::MODULE_ID, $name, $default);
        }

        return $values;
    }

    public static function getLogging(): array
    {
        $values = [];
        foreach (self::LOGGING_DEFAULTS as $name => $default) {
            $values[$name] = Option::get(self::MODULE_ID, $name, $default);
        }
        return $values;
    }

    public static function validateLogging(array $values): ?string
    {
        if (!in_array($values['logging_enabled'] ?? null, ['Y', 'N'], true)) {
            return 'OLEG4CY_REQUESTGUARD_LOGGING_INVALID_MODE';
        }
        $directory = $values['logging_directory'] ?? null;
        if (!is_string($directory)) {
            return 'OLEG4CY_REQUESTGUARD_LOGGING_INVALID_DIRECTORY';
        }
        if (self::resolveLoggingDirectory($directory) === null) {
            return 'OLEG4CY_REQUESTGUARD_LOGGING_INVALID_DIRECTORY';
        }
        $days = $values['logging_retention_days'] ?? null;
        $retentionDays = is_string($days) ? self::validateInteger($days, 1) : null;
        if ($retentionDays === null || $retentionDays > intdiv(PHP_INT_MAX, 86400)) {
            return 'OLEG4CY_REQUESTGUARD_LOGGING_INVALID_RETENTION';
        }
        return null;
    }

    /** Resolve a stored site-relative logging path, or return null when it is unsafe. */
    public static function resolveLoggingDirectory(string $directory): ?string
    {
        if ($directory === '') {
            return Logger::getDefaultDirectory();
        }
        if ($directory[0] !== '/' || str_contains($directory, "\0") || str_contains($directory, '\\')
            || parse_url($directory, PHP_URL_PATH) !== $directory) {
            return null;
        }
        $root = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $root = is_string($root) && $root !== '' ? realpath($root) : false;
        if ($root === false || !is_dir($root)) {
            return null;
        }
        $parts = $directory === '/' ? [] : explode('/', trim($directory, '/'));
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return null;
            }
        }
        $resolved = $root;
        foreach ($parts as $part) {
            $resolved .= '/' . $part;
            if (is_link($resolved) || (file_exists($resolved) && !is_dir($resolved))) {
                return null;
            }
            if (file_exists($resolved)) {
                $real = realpath($resolved);
                if ($real === false || ($real !== $root && !str_starts_with($real, $root . DIRECTORY_SEPARATOR))) {
                    return null;
                }
            }
        }
        return $resolved;
    }

    public static function saveLogging(array $values): ?string
    {
        $error = self::validateLogging($values);
        if ($error !== null) {
            return $error;
        }
        foreach (self::LOGGING_DEFAULTS as $name => $_) {
            Option::set(self::MODULE_ID, $name, (string) $values[$name]);
        }
        return null;
    }

    public static function getResolvedStorage(): array
    {
        $driver = Option::get(self::MODULE_ID, 'storage_resolved_driver', '');
        if ($driver === 'filesystem') {
            return [
                'storage_resolved_driver' => $driver,
                'storage_directory' => Option::get(self::MODULE_ID, 'storage_resolved_directory', ''),
            ];
        }
        if ($driver === 'redis') {
            return [
                'storage_resolved_driver' => $driver,
                'redis_host' => Option::get(self::MODULE_ID, 'storage_resolved_redis_host', ''),
                'redis_port' => Option::get(self::MODULE_ID, 'storage_resolved_redis_port', '6379'),
                'redis_password' => Option::get(self::MODULE_ID, 'storage_resolved_redis_password', ''),
                'redis_database' => Option::get(self::MODULE_ID, 'storage_resolved_redis_database', '0'),
            ];
        }
        return [];
    }

    public static function getBitrixRedisConfig(): ?array
    {
        $config = Configuration::getValue('cache');
        if (!is_array($config)) {
            return null;
        }
        $type = is_array($config['type'] ?? null) ? ($config['type']['extension'] ?? null) : ($config['type'] ?? null);
        if ($type !== 'redis') {
            return null;
        }

        $servers = [];
        if (isset($config['redis']['host'])) {
            $servers[] = [
                'host' => $config['redis']['host'],
                'port' => $config['redis']['port'] ?? 6379,
            ];
        }
        if (isset($config['servers']) && is_array($config['servers'])) {
            $servers = array_merge($servers, $config['servers']);
        }
        if (count($servers) !== 1 || !is_array($servers[0])) {
            return null;
        }

        $host = $servers[0]['host'] ?? null;
        $port = filter_var($servers[0]['port'] ?? null, FILTER_VALIDATE_INT);
        if (!is_string($host) || trim($host) === '' || $port === false || $port < 1 || $port > 65535) {
            return null;
        }

        return [
            'redis_host' => $host,
            'redis_port' => (string) $port,
            'redis_database' => '0',
            'redis_password' => '',
        ];
    }

    public static function validateStorage(array $values): ?string
    {
        if (!in_array($values['storage_driver'] ?? null, self::STORAGE_DRIVERS, true)) {
            return 'OLEG4CY_REQUESTGUARD_STORAGE_INVALID_DRIVER';
        }

        if (
            !is_string($values['storage_directory'] ?? null)
            || !is_string($values['redis_host'] ?? null)
            || !is_string($values['redis_password'] ?? null)
        ) {
            return 'OLEG4CY_REQUESTGUARD_STORAGE_INVALID_VALUE';
        }

        $port = filter_var($values['redis_port'] ?? null, FILTER_VALIDATE_INT);
        if ($port === false || $port < 1 || $port > 65535) {
            return 'OLEG4CY_REQUESTGUARD_STORAGE_INVALID_PORT';
        }

        $database = filter_var($values['redis_database'] ?? null, FILTER_VALIDATE_INT);
        if ($database === false || $database < 0) {
            return 'OLEG4CY_REQUESTGUARD_STORAGE_INVALID_DATABASE';
        }

        if ($values['storage_driver'] === 'redis' && trim($values['redis_host']) === '') {
            return 'OLEG4CY_REQUESTGUARD_STORAGE_REQUIRED_HOST';
        }

        return null;
    }

    public static function saveStorage(array $values): ?string
    {
        $error = self::validateStorage($values);
        if ($error !== null) {
            return $error;
        }

        try {
            $resolved = StorageFactory::resolve($values);
        } catch (Throwable $exception) {
            if ($exception->getCode() === StorageFactory::REDIS_INITIALIZATION_FAILURE) {
                return 'OLEG4CY_REQUESTGUARD_STORAGE_REDIS_FAILURE';
            }
            if ($exception->getCode() === StorageFactory::FILESYSTEM_INITIALIZATION_FAILURE) {
                return 'OLEG4CY_REQUESTGUARD_STORAGE_FILESYSTEM_FAILURE';
            }
            return 'OLEG4CY_REQUESTGUARD_STORAGE_RESOLUTION_FAILURE';
        }

        foreach (self::STORAGE_DEFAULTS as $name => $_) {
            Option::set(self::MODULE_ID, $name, (string) $values[$name]);
        }
        Option::set(self::MODULE_ID, 'storage_resolved_driver', $resolved['storage_resolved_driver']);
        if ($resolved['storage_resolved_driver'] === 'filesystem') {
            Option::set(self::MODULE_ID, 'storage_resolved_directory', $resolved['storage_directory']);
            foreach (['redis_host', 'redis_port', 'redis_password', 'redis_database'] as $name) {
                Option::delete(self::MODULE_ID, ['name' => 'storage_resolved_' . $name]);
            }
        } else {
            foreach (['redis_host', 'redis_port', 'redis_password', 'redis_database'] as $name) {
                Option::set(self::MODULE_ID, 'storage_resolved_' . $name, (string) $resolved[$name]);
            }
            Option::delete(self::MODULE_ID, ['name' => 'storage_resolved_directory']);
        }

        return null;
    }

    public static function validateComplexity(array $options): ?string
    {
        $mode = $options['complexity_mode'] ?? null;
        if (!in_array($mode, self::MODES, true)) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_MODE';
        }

        foreach (self::FIELDS as $name) {
            $value = $options[$name] ?? null;
            if (!is_string($value) || ($value === '' && $mode !== 'off')) {
                return 'OLEG4CY_REQUESTGUARD_REQUIRED_' . strtoupper($name);
            }
            if ($value === '') {
                continue;
            }

            if ($name === 'max_properties' || $name === 'max_values') {
                if (self::validateInteger($value, 1) === null) {
                    return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($name);
                }
                continue;
            }

            if ($name === 'catalog_prefix') {
                $valid = self::validPath($value);
            } else {
                $valid = self::validateSegment($value);
            }

            if (!$valid) {
                return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($name);
            }
        }

        return null;
    }

    public static function validateRate(array $profile): ?string
    {
        return self::validateLimiter(
            $profile,
            'rate_limit_mode',
            'rate_limit_per_client',
            'rate_limit_per_profile',
            'rate_limit_interval'
        );
    }

    public static function validateConcurrency(array $profile): ?string
    {
        return self::validateLimiter(
            $profile,
            'concurrency_mode',
            'concurrency_limit_per_client',
            'concurrency_limit_per_profile',
            'concurrency_ttl'
        );
    }

    public static function validateProfile(array $profile): ?string
    {
        if (!is_string($profile['name'] ?? null) || trim($profile['name']) === '') {
            return 'OLEG4CY_REQUESTGUARD_REQUIRED_NAME';
        }

        $error = self::validateComplexity($profile);
        if ($error !== null) {
            return $error;
        }

        $error = self::validateRate($profile);
        if ($error !== null) {
            return $error;
        }
        $error = self::validateConcurrency($profile);
        if ($error !== null) {
            return $error;
        }
        $activeLimiter = ($profile['rate_limit_mode'] ?? 'off') !== 'off'
            || ($profile['concurrency_mode'] ?? 'off') !== 'off';

        if ($activeLimiter && (!is_string($profile['catalog_prefix'] ?? null)
            || $profile['catalog_prefix'] === '' || !self::validPath($profile['catalog_prefix']))) {
            return 'OLEG4CY_REQUESTGUARD_REQUIRED_CATALOG_PREFIX';
        }
        return null;
    }

    private static function validateLimiter(
        array $profile,
        string $modeField,
        string $clientField,
        string $profileField,
        string $durationField
    ): ?string {
        $mode = $profile[$modeField] ?? null;
        if (!in_array($mode, self::MODES, true)) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($modeField);
        }

        $clientLimit = self::validateIntegerField($profile, $clientField, 0);
        if ($clientLimit === null) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($clientField);
        }
        $profileLimit = self::validateIntegerField($profile, $profileField, 0);
        if ($profileLimit === null) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($profileField);
        }

        $duration = $profile[$durationField] ?? null;
        $hasLimit = $clientLimit > 0 || $profileLimit > 0;
        if (!is_string($duration)) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($durationField);
        }
        if ($mode !== 'off' && $hasLimit && self::validateInteger($duration, 1) === null) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($durationField);
        }
        if (($mode === 'off' || !$hasLimit) && $duration !== '' && self::validateInteger($duration, 1) === null) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($durationField);
        }

        return null;
    }

    private static function validateIntegerField(array $values, string $field, int $minimum): ?int
    {
        $value = $values[$field] ?? null;
        if (!is_string($value)) {
            return null;
        }
        return self::validateInteger($value, $minimum);
    }

    private static function validateInteger(string $value, int $minimum): ?int
    {
        if ($value === '' || strspn($value, '0123456789') !== strlen($value)) {
            return null;
        }
        $normalized = ltrim($value, '0');
        if ($normalized === '') {
            $normalized = '0';
        }
        $number = filter_var($normalized, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum]]);
        return $number === false ? null : $number;
    }

    private static function validateSegment(string $value): bool
    {
        return strpos($value, '/') === false && self::validPath('/' . $value);
    }

    private static function validPath(string $path): bool
    {
        $parts = explode('/', trim($path, '/'));
        return $path[0] === '/' && strpbrk($path, " \\?#") === false
            && strpos($path, '//') === false && parse_url($path, PHP_URL_PATH) === $path
            && !in_array('.', $parts, true) && !in_array('..', $parts, true);
    }
}
