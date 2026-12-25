<?php

use Oleg4cy\RequestGuard\Log\Logger;
use Oleg4cy\RequestGuard\Settings;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

class LoggerTestOption
{
    public static array $values = [];

    public static function get(string $module, string $name, string $default = ''): string
    {
        return self::$values[$name] ?? $default;
    }

    public static function set(string $module, string $name, string $value): void
    {
        self::$values[$name] = $value;
    }
}
class_alias(LoggerTestOption::class, \Bitrix\Main\Config\Option::class);

class LoggerTestRepository
{
    public static array $records = [];
    public static bool $fail = false;

    public function insert(array $record): void
    {
        if (self::$fail) {
            throw new RuntimeException('database unavailable');
        }
        self::$records[] = $record;
    }
}
class_alias(LoggerTestRepository::class, \Oleg4cy\RequestGuard\Log\Repository::class);

require dirname(__DIR__) . '/lib/Settings.php';
require dirname(__DIR__) . '/lib/Log/Logger.php';

function loggerCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

$_SERVER['REQUEST_URI'] = '/catalog/item?secret=value';
$_SERVER['REMOTE_ADDR'] = '192.0.2.40';
try {
    $defaults = Settings::getLogging();
    loggerCheck($defaults === ['logging_enabled' => 'Y', 'logging_retention_days' => '7'], 'database logging defaults');
    loggerCheck(Settings::validateLogging($defaults) === null, 'valid defaults');
    loggerCheck(Settings::validateLogging(['logging_enabled' => 'bad', 'logging_retention_days' => '7']) !== null, 'invalid enable value rejected');
    foreach (['0', '-1', '1.5', (string) PHP_INT_MAX] as $days) {
        loggerCheck(Settings::validateLogging(['logging_enabled' => 'Y', 'logging_retention_days' => $days]) !== null, 'invalid or overflowing retention rejected');
    }
    loggerCheck(Settings::saveLogging(['logging_enabled' => 'Y', 'logging_retention_days' => '2', 'logging_directory' => '/ignored']) === null, 'obsolete directory option ignored');
    loggerCheck(!array_key_exists('logging_directory', Settings::getLogging()), 'obsolete option is not returned');

    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'rate_limit_exceeded', ['mode' => 'monitor', 'limiter' => 'rate', 'exceeded' => ['client'], 'properties' => 3, 'values' => 4, 'configured_limit' => 5, 'interval_seconds' => 60, 'ttl_seconds' => 10]);
    loggerCheck(count(LoggerTestRepository::$records) === 1, 'one enabled event inserts exactly one record');
    $row = LoggerTestRepository::$records[0];
    loggerCheck($row['URI'] === '/catalog/item', 'query string omitted');
    $details = json_decode($row['DETAILS'], true);
    loggerCheck($details['mode'] === 'monitor' && $details['limiter'] === 'rate' && $details['exceeded'] === ['client']
        && $details['properties'] === 3 && $details['values'] === 4 && $details['configured_limit'] === 5
        && $details['interval_seconds'] === 60 && $details['ttl_seconds'] === 10, 'event fields preserved');
    Settings::saveLogging(['logging_enabled' => 'N', 'logging_retention_days' => '2']);
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'disabled');
    loggerCheck(count(LoggerTestRepository::$records) === 1, 'disabled event performs no insert');
    Settings::saveLogging(['logging_enabled' => 'Y', 'logging_retention_days' => '2']);
    LoggerTestRepository::$fail = true;
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'failure');
    loggerCheck(count(LoggerTestRepository::$records) === 1, 'database failure is swallowed');
    LoggerTestRepository::$fail = false;
    Logger::write(['id' => "bad\xFF", 'name' => "bad\xFF"], 'bad', ['value' => "bad\xFF"]);
    $badRow = LoggerTestRepository::$records[1];
    loggerCheck(json_last_error() === JSON_ERROR_NONE && json_decode($badRow['DETAILS']) !== null, 'invalid UTF-8 produces valid JSON');
    $_SERVER['REQUEST_URI'] = '/' . str_repeat('x', 9000);
    Logger::write([], 'long', ['value' => str_repeat('y', 20000)]);
    $long = LoggerTestRepository::$records[2];
    loggerCheck(strlen($long['URI']) <= 8192, 'URI is byte bounded');
    loggerCheck(strlen($long['DETAILS']) <= 16384 && json_decode($long['DETAILS']) !== null, 'details are byte bounded valid JSON');
    echo "Logger tests passed.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
