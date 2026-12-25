<?php

use Oleg4cy\RequestGuard\Guard;
use Oleg4cy\RequestGuard\Settings;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';

if (!class_exists(\Bitrix\Main\Config\Option::class)) {
    class GuardConcurrencyTestOption
    {
        public static array $values = [];

        public static function get(string $module, string $name, string $default = ''): string
        {
            return self::$values[$name] ?? $default;
        }

        public static function getForModule(string $module): array
        {
            return self::$values;
        }

        public static function set(string $module, string $name, string $value): void
        {
            self::$values[$name] = $value;
        }
    }
    class_alias(GuardConcurrencyTestOption::class, \Bitrix\Main\Config\Option::class);
}
if (!class_exists(\Bitrix\Main\Config\Configuration::class)) {
    class GuardConcurrencyTestConfiguration
    {
        public static function getValue(string $key): mixed
        {
            return null;
        }
    }
    class_alias(GuardConcurrencyTestConfiguration::class, \Bitrix\Main\Config\Configuration::class);
}

require dirname(__DIR__) . '/lib/Settings.php';
require dirname(__DIR__) . '/lib/ProfileMatcher.php';
require dirname(__DIR__) . '/lib/ProfileRepository.php';
class GuardConcurrencyLogRepository
{
    public function insert(array $record): void
    {
        $path = getenv('REQUESTGUARD_LOG_CAPTURE');
        if (is_string($path) && $path !== '') {
            file_put_contents($path, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
}
class_alias(GuardConcurrencyLogRepository::class, \Oleg4cy\RequestGuard\Log\Repository::class);

require dirname(__DIR__) . '/lib/Log/Logger.php';
require dirname(__DIR__) . '/lib/Storage/FileSemaphoreStore.php';
require dirname(__DIR__) . '/lib/Storage/FileStorage.php';
require dirname(__DIR__) . '/lib/Storage/RedisStorage.php';
require dirname(__DIR__) . '/lib/Storage/StorageFactory.php';
require dirname(__DIR__) . '/lib/Limiter/Complexity.php';
require dirname(__DIR__) . '/lib/Limiter/Rate.php';
require dirname(__DIR__) . '/lib/Limiter/Concurrency.php';
require dirname(__DIR__) . '/lib/Guard.php';

function guardConcurrencyCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

function setGuardConcurrencyProfile(array $overrides = []): void
{
    foreach (array_keys(GuardConcurrencyTestOption::$values) as $key) {
        if (strpos($key, 'profile_') === 0) {
            unset(GuardConcurrencyTestOption::$values[$key]);
        }
    }
    $profile = array_merge(Settings::PROFILE_DEFAULTS, [
        'id' => 'profile-a',
        'name' => 'GuardConcurrencyTest',
        'catalog_prefix' => '/guard-concurrency/',
        'complexity_mode' => 'off',
        'rate_limit_mode' => 'off',
        'concurrency_mode' => 'monitor',
        'concurrency_limit_per_client' => '0',
        'concurrency_limit_per_profile' => '0',
        'concurrency_ttl' => '',
    ], $overrides);
    GuardConcurrencyTestOption::$values['profile_' . $profile['id']] = json_encode($profile);
}

function guardConcurrencyEvents(string $directory = ''): array
{
    $path = getenv('REQUESTGUARD_LOG_CAPTURE');
    if (!is_string($path) || !is_file($path)) {
        return [];
    }
    $rows = array_map(static fn ($line) => json_decode($line, true), file($path, FILE_IGNORE_NEW_LINES));
    return array_map(static function ($row) {
        $details = json_decode($row['DETAILS'] ?? '{}', true);
        return array_merge(is_array($details) ? $details : [], [
            'event' => $row['EVENT'] ?? '',
            'profile_id' => $row['PROFILE_ID'] ?? '',
            'profile_name' => $row['PROFILE_NAME'] ?? '',
        ]);
    }, $rows);
}

$storageDirectory = sys_get_temp_dir() . '/requestguard-guard-concurrency-' . bin2hex(random_bytes(8));
$documentRoot = getenv('REQUESTGUARD_TEST_DOCUMENT_ROOT')
    ?: sys_get_temp_dir() . '/requestguard-public-' . bin2hex(random_bytes(6));
putenv('REQUESTGUARD_TEST_DOCUMENT_ROOT=' . $documentRoot);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
if (!is_dir($documentRoot)) {
    mkdir($documentRoot, 0700, true);
}
$loggingDirectory = $documentRoot . '/logs';
$logCapture = getenv('REQUESTGUARD_LOG_CAPTURE') ?: sys_get_temp_dir() . '/requestguard-log-capture-' . bin2hex(random_bytes(6));
putenv('REQUESTGUARD_LOG_CAPTURE=' . $logCapture);
$_SERVER['REQUEST_URI'] = '/guard-concurrency/item';
$_SERVER['REMOTE_ADDR'] = '192.0.2.20';
GuardConcurrencyTestOption::$values = [
    'storage_resolved_driver' => 'filesystem',
    'storage_resolved_directory' => $storageDirectory,
    'logging_enabled' => 'Y',
    'logging_retention_days' => '7',
];

if (($argv[1] ?? '') === 'hold-child') {
    GuardConcurrencyTestOption::$values['storage_resolved_directory'] = $argv[3];
    setGuardConcurrencyProfile(['id' => $argv[2], 'concurrency_limit_per_client' => '1', 'concurrency_limit_per_profile' => '1', 'concurrency_ttl' => '10']);
    Guard::onPageStart();
    echo "acquired\n";
    flush();
    sleep(2);
    exit;
}
if (($argv[1] ?? '') === 'enforce-child') {
    GuardConcurrencyTestOption::$values['storage_resolved_directory'] = $argv[2];
    setGuardConcurrencyProfile(['concurrency_mode' => 'enforce', 'concurrency_limit_per_profile' => '1', 'concurrency_ttl' => '10']);
    Guard::onPageStart();
    Guard::onPageStart();
    exit(9);
}
if (($argv[1] ?? '') === 'unavailable-child') {
    GuardConcurrencyTestOption::$values['storage_resolved_directory'] = '/proc/requestguard-unavailable';
    setGuardConcurrencyProfile(['id' => 'unavailable', 'concurrency_limit_per_profile' => '1', 'concurrency_ttl' => '10']);
    Guard::onPageStart();
    echo "continued\n";
    exit;
}

try {
    setGuardConcurrencyProfile(['concurrency_mode' => 'off', 'concurrency_limit_per_profile' => '1']);
    Guard::onPageStart();
    guardConcurrencyCheck(!is_dir($storageDirectory), 'disabled concurrency does not initialize storage');

    setGuardConcurrencyProfile();
    Guard::onPageStart();
    guardConcurrencyCheck(!is_dir($storageDirectory), 'zero limits do not initialize storage');

    setGuardConcurrencyProfile(['complexity_mode' => 'off']);
    Guard::onPageStart();
    guardConcurrencyCheck(!is_dir($storageDirectory), 'complexity only does not initialize storage');

    setGuardConcurrencyProfile(['id' => 'retained', 'concurrency_limit_per_profile' => '1', 'concurrency_ttl' => '10']);
    $holder = proc_open([PHP_BINARY, __FILE__, 'hold-child', 'retained', $storageDirectory], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    guardConcurrencyCheck(is_resource($holder), 'starts independent permit holder');
    fclose($pipes[0]);
    guardConcurrencyCheck(trim(fgets($pipes[1])) === 'acquired', 'holder acquired permit');
    Guard::onPageStart();
    $events = guardConcurrencyEvents($loggingDirectory);
    guardConcurrencyCheck(count(array_filter($events, static fn ($event) => ($event['event'] ?? '') === 'concurrency_limit_exceeded' && ($event['profile_id'] ?? '') === 'retained')) > 0, 'permit remains held after holder Guard check returns');
    $childOut = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($holder);

    $second = proc_open([PHP_BINARY, __FILE__, 'hold-child', 'retained', $storageDirectory], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    guardConcurrencyCheck(trim(fgets($pipes[1])) === 'acquired', 'shutdown releases permits for a subsequent PHP process');
    stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($second);

    $profileOne = proc_open([PHP_BINARY, __FILE__, 'hold-child', 'independent-one', $storageDirectory], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    guardConcurrencyCheck(trim(fgets($pipes[1])) === 'acquired', 'first independent profile acquires');
    $profileTwo = proc_open([PHP_BINARY, __FILE__, 'hold-child', 'independent-two', $storageDirectory], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipesTwo);
    fclose($pipesTwo[0]);
    guardConcurrencyCheck(trim(fgets($pipesTwo[1])) === 'acquired', 'different profiles have independent resources');
    foreach ([[$profileOne, $pipes], [$profileTwo, $pipesTwo]] as [$process, $childPipes]) {
        stream_get_contents($childPipes[1]);
        fclose($childPipes[1]);
        fclose($childPipes[2]);
        proc_close($process);
    }

    setGuardConcurrencyProfile(['id' => 'monitor', 'concurrency_limit_per_profile' => '1', 'concurrency_ttl' => '10']);
    $monitor = proc_open([PHP_BINARY, __FILE__, 'hold-child', 'monitor', $storageDirectory], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    fgets($pipes[1]);
    Guard::onPageStart();
    $events = guardConcurrencyEvents($loggingDirectory);
    guardConcurrencyCheck(count(array_filter($events, static fn ($event) => ($event['event'] ?? '') === 'concurrency_limit_exceeded' && ($event['profile_id'] ?? '') === 'monitor')) === 1, 'monitor mode logs violations and continues');
    stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($monitor);

    setGuardConcurrencyProfile(['id' => 'invalid', 'concurrency_limit_per_client' => '-1', 'concurrency_ttl' => 'bad']);
    Guard::onPageStart();
    $events = guardConcurrencyEvents($loggingDirectory);
    guardConcurrencyCheck(count(array_filter($events, static fn ($event) => ($event['event'] ?? '') === 'configuration_error' && ($event['limiter'] ?? '') === 'concurrency')) > 0, 'invalid settings log safely');

    $unavailable = proc_open([PHP_BINARY, __FILE__, 'unavailable-child'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    $continued = trim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($unavailable);
    $events = guardConcurrencyEvents($loggingDirectory);
    guardConcurrencyCheck($continued === 'continued' && count(array_filter($events, static fn ($event) => ($event['event'] ?? '') === 'storage_error' && ($event['limiter'] ?? '') === 'concurrency')) > 0, 'storage failure is fail open');

    // The CLI SAPI exposes response text and exit behavior; it does not provide an HTTP exchange to inspect.
    setGuardConcurrencyProfile(['id' => 'enforce', 'concurrency_mode' => 'enforce', 'concurrency_limit_per_profile' => '1', 'concurrency_ttl' => '10']);
    $child = proc_open([PHP_BINARY, __FILE__, 'enforce-child', $storageDirectory], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    $body = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($child);
    guardConcurrencyCheck($status === 0 && $body === 'Too many concurrent requests.', 'enforce rejection exits with expected response body');
    echo "Guard concurrency integration tests passed. HTTP status cannot be observed in this CLI test environment.\n";
} finally {
    if (is_dir($storageDirectory)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($storageDirectory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($storageDirectory);
    }
    @unlink($logCapture);
    if (is_dir($documentRoot)) {
        rmdir($documentRoot);
    }
}
