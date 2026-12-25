<?php

use Oleg4cy\RequestGuard\Log\Logger;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

class CleanupTestOption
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
class_alias(CleanupTestOption::class, \Bitrix\Main\Config\Option::class);

function ConvertTimeStamp(int $timestamp, string $type): string
{
    return date('Y-m-d H:i:s', $timestamp);
}

class CleanupTestRepository
{
    public static array $createdAt = [];
    public static int $batches = 0;

    public function deleteExpiredBatch(int $threshold): int
    {
        self::$batches++;
        $before = count(self::$createdAt);
        $deleted = 0;
        foreach (self::$createdAt as $id => $createdAt) {
            if ($createdAt < $threshold && $deleted < 1000) {
                unset(self::$createdAt[$id]);
                $deleted++;
            }
        }
        return $before - count(self::$createdAt);
    }
}
class_alias(CleanupTestRepository::class, \Oleg4cy\RequestGuard\Log\Repository::class);

require dirname(__DIR__) . '/lib/Settings.php';
require dirname(__DIR__) . '/lib/Log/Logger.php';

function cleanupCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

$zone = new DateTimeZone('Europe/Moscow');
$before = new DateTimeImmutable('2026-02-01 00:59:59', $zone);
$after = new DateTimeImmutable('2026-02-01 01:00:01', $zone);
date_default_timezone_set('Europe/Moscow');
cleanupCheck(Logger::initialExecutionDate($before) === '2026-02-01 01:00:00', 'first execution before Moscow 01:00');
cleanupCheck(Logger::initialExecutionDate($after) === '2026-02-02 01:00:00', 'first execution after Moscow 01:00');
CleanupTestOption::$values['logging_enabled'] = 'N';
CleanupTestOption::$values['logging_retention_days'] = '1';
$threshold = time() - 86400;
CleanupTestRepository::$createdAt = [$threshold - 1, $threshold, $threshold + 1];
cleanupCheck(Logger::cleanup() === '\\Oleg4cy\\RequestGuard\\Log\\Logger::cleanup();', 'agent callback retained');
cleanupCheck(count(CleanupTestRepository::$createdAt) === 2, 'strict retention threshold leaves equality intact');
$batches = CleanupTestRepository::$batches;
Logger::cleanup();
cleanupCheck(CleanupTestRepository::$batches === $batches, 'same Moscow day is deduplicated');

CleanupTestRepository::$createdAt = range(1, 2001);
CleanupTestOption::$values['logging_last_cleanup_day'] = '';
CleanupTestOption::$values['logging_retention_days'] = '1';
Logger::cleanup();
cleanupCheck(CleanupTestRepository::$createdAt === [], 'cleanup loops through batches');
cleanupCheck(CleanupTestRepository::$batches - $batches >= 3, 'batch deletion continues until empty');
echo "Log cleanup tests passed.\n";
