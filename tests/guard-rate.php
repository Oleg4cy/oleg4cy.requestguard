<?php

use Oleg4cy\RequestGuard\Guard;
use Oleg4cy\RequestGuard\Settings;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include.php';

if (!class_exists(\Bitrix\Main\Page\Asset::class)) {
    eval('namespace Bitrix\\Main\\Page; class Asset { public static array $targets = []; public static function getInstance(): self { return new self(); } public function startTarget(string $target): void { self::$targets[] = $target; } public function addJs(string $path): void {} }');
}
if (!class_exists(\Bitrix\Main\UI\Extension::class)) {
    eval('namespace Bitrix\\Main\\UI; class Extension { public static function load(string $extension): void {} }');
}
$GLOBALS['requestguard_test_on_prolog_handler'] = false;
if (!function_exists('GetModuleEvents')) {
    function GetModuleEvents(string $module, string $event, bool $returnArray = false): array
    {
        return !empty($GLOBALS['requestguard_test_on_prolog_handler'])
            ? [['TO_CLASS' => Guard::class, 'TO_METHOD' => 'onProlog']]
            : [];
    }
}

if (!class_exists(\Bitrix\Main\Localization\Loc::class)) {
    eval('namespace Bitrix\\Main\\Localization; class Loc { public static function loadMessages(string $file): void {} public static function getMessage(string $key): ?string { return ["OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS_TITLE" => "Слишком много запросов", "OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS_DESCRIPTION" => "Пожалуйста, попробуйте немного позже.", "OLEG4CY_REQUESTGUARD_COMPLEXITY_LIMIT_EXCEEDED" => "Слишком много фильтров. Уменьшите количество выбранных параметров."][ $key ] ?? null; } }');
}

if (!class_exists(\Bitrix\Main\Config\Option::class)) {
    class GuardRateTestOption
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
    class_alias(GuardRateTestOption::class, \Bitrix\Main\Config\Option::class);
}
if (!class_exists(\Bitrix\Main\Config\Configuration::class)) {
    class GuardRateTestConfiguration
    {
        public static function getValue(string $key): mixed
        {
            return null;
        }
    }
    class_alias(GuardRateTestConfiguration::class, \Bitrix\Main\Config\Configuration::class);
}

require dirname(__DIR__) . '/lib/Settings.php';
require dirname(__DIR__) . '/lib/ProfileMatcher.php';
require dirname(__DIR__) . '/lib/ProfileRepository.php';
class GuardRateLogRepository
{
    public function insert(array $record): void
    {
        $path = getenv('REQUESTGUARD_LOG_CAPTURE');
        if (is_string($path) && $path !== '') {
            file_put_contents($path, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
}
class_alias(GuardRateLogRepository::class, \Oleg4cy\RequestGuard\Log\Repository::class);

require dirname(__DIR__) . '/lib/Log/Logger.php';
require dirname(__DIR__) . '/lib/Storage/FileSemaphoreStore.php';
require dirname(__DIR__) . '/lib/Storage/FileStorage.php';
require dirname(__DIR__) . '/lib/Storage/RedisStorage.php';
require dirname(__DIR__) . '/lib/Storage/StorageFactory.php';
require dirname(__DIR__) . '/lib/Limiter/Complexity.php';
require dirname(__DIR__) . '/lib/Limiter/Rate.php';
require dirname(__DIR__) . '/lib/Limiter/Concurrency.php';
require dirname(__DIR__) . '/lib/Guard.php';

class GuardRateTestApplication
{
    public int $restartCount = 0;

    public function RestartBuffer(): void
    {
        $this->restartCount++;
    }
}

function guardRateCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

function setGuardRateProfile(array $overrides = []): void
{
    foreach (array_keys(GuardRateTestOption::$values) as $key) {
        if (strpos($key, 'profile_') === 0) {
            unset(GuardRateTestOption::$values[$key]);
        }
    }
    $profile = array_merge(Settings::PROFILE_DEFAULTS, [
        'id' => 'profile-a',
        'name' => 'GuardRateTest',
        'catalog_prefix' => '/guard-rate/',
        'complexity_mode' => 'off',
        'rate_limit_mode' => 'monitor',
        'rate_limit_per_client' => '0',
        'rate_limit_per_profile' => '0',
        'rate_limit_interval' => '',
    ], $overrides);
    GuardRateTestOption::$values['profile_' . $profile['id']] = json_encode($profile);
}

function guardRateLogEvents(string $directory = ''): array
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

$storageDirectory = sys_get_temp_dir() . '/requestguard-guard-rate-' . bin2hex(random_bytes(8));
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
$_SERVER['REQUEST_URI'] = '/guard-rate/item';
$_SERVER['REMOTE_ADDR'] = '192.0.2.10';
GuardRateTestOption::$values = [
    'storage_resolved_driver' => 'filesystem',
    'storage_resolved_directory' => $storageDirectory,
    'logging_enabled' => 'Y',
    'logging_retention_days' => '7',
];

if (($argv[1] ?? '') === 'enforce-child' || ($argv[1] ?? '') === 'browser-child' || ($argv[1] ?? '') === 'embedded-child') {
    $GLOBALS['APPLICATION'] = new GuardRateTestApplication();
    if (($argv[1] ?? '') !== 'enforce-child') {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['HTTP_ACCEPT'] = 'text/html';
    }
    if (($argv[1] ?? '') === 'embedded-child') {
        // Bitrix dispatches OnPageStart before it defines SITE_TEMPLATE_PATH.
        define('START_EXEC_PROLOG_BEFORE_1', 1);
        $GLOBALS['requestguard_test_on_prolog_handler'] = true;
    }
    setGuardRateProfile(['id' => 'enforce-profile', 'rate_limit_mode' => 'enforce', 'rate_limit_per_client' => '1', 'rate_limit_interval' => '60']);
    Guard::onPageStart();
    Guard::onPageStart();
    if (($argv[1] ?? '') === 'embedded-child') {
        // Model the kernel's later template selection before OnProlog.
        define('SITE_TEMPLATE_PATH', '/bitrix/templates/requestguard-test');
        $template = $documentRoot . SITE_TEMPLATE_PATH;
        mkdir($template, 0700, true);
        file_put_contents($template . '/header.php', '<header>ACTIVE_TEMPLATE_HEADER</header>');
        file_put_contents($template . '/footer.php', '<footer>ACTIVE_TEMPLATE_FOOTER</footer>');
        Guard::onProlog();
    }
    echo 'ORIGINAL_PAGE_EXECUTED';
    exit(9);
}
if (($argv[1] ?? '') === 'storage-child') {
    setGuardRateProfile(['id' => 'broken-storage', 'rate_limit_per_client' => '1', 'rate_limit_interval' => '60']);
    GuardRateTestOption::$values['storage_resolved_driver'] = 'filesystem';
    GuardRateTestOption::$values['storage_resolved_directory'] = '/proc/requestguard-unavailable';
    Guard::onPageStart();
    GuardRateTestOption::$values['storage_resolved_driver'] = 'unknown';
    Guard::onPageStart();
    exit;
}

try {
    setGuardRateProfile(['rate_limit_mode' => 'off', 'rate_limit_per_client' => '1']);
    Guard::onPageStart();
    guardRateCheck(!is_dir($storageDirectory), 'off mode does not initialize storage');

    setGuardRateProfile();
    Guard::onPageStart();
    guardRateCheck(!is_dir($storageDirectory), 'zero limits do not initialize storage');

    setGuardRateProfile(['rate_limit_per_client' => '2', 'rate_limit_interval' => '60']);
    Guard::onPageStart();
    Guard::onPageStart();
    $events = guardRateLogEvents($loggingDirectory);
    guardRateCheck(count(array_filter($events, static fn ($event) => $event['event'] === 'rate_limit_exceeded')) === 0, 'requests within limits are accepted');
    Guard::onPageStart();
    $events = guardRateLogEvents($loggingDirectory);
    guardRateCheck(count(array_filter($events, static fn ($event) => $event['event'] === 'rate_limit_exceeded')) === 1, 'monitor mode logs violations');

    setGuardRateProfile(['id' => 'profile-b', 'rate_limit_per_profile' => '1', 'rate_limit_interval' => '60']);
    Guard::onPageStart();
    setGuardRateProfile(['id' => 'profile-c', 'rate_limit_per_profile' => '1', 'rate_limit_interval' => '60']);
    Guard::onPageStart();
    guardRateCheck(is_dir($storageDirectory), 'profiles receive independent counters');

    setGuardRateProfile(['id' => 'profile-d', 'rate_limit_per_client' => '1', 'rate_limit_per_profile' => '1', 'rate_limit_interval' => '60']);
    Guard::onPageStart();
    Guard::onPageStart();
    $events = guardRateLogEvents($loggingDirectory);
    $violations = array_values(array_filter($events, static fn ($event) => $event['event'] === 'rate_limit_exceeded'));
    $last = end($violations);
    guardRateCheck($last['exceeded'] === ['client', 'profile'], 'client and profile limits run independently and simultaneously');

    setGuardRateProfile(['id' => 'invalid-rate', 'rate_limit_per_client' => '-1', 'rate_limit_interval' => 'bad']);
    Guard::onPageStart();
    $events = guardRateLogEvents($loggingDirectory);
    guardRateCheck(count(array_filter($events, static fn ($event) => ($event['event'] ?? '') === 'configuration_error' && ($event['profile_id'] ?? '') === 'invalid-rate')) === 1, 'invalid rate configuration is logged safely');
    setGuardRateProfile(['id' => 'bad-concurrency', 'rate_limit_mode' => 'monitor', 'rate_limit_per_client' => '1', 'rate_limit_interval' => '60', 'concurrency_mode' => 'invalid']);
    Guard::onPageStart();
    Guard::onPageStart();
    $events = guardRateLogEvents($loggingDirectory);
    guardRateCheck(count(array_filter($events, static fn ($event) => ($event['event'] ?? '') === 'rate_limit_exceeded' && ($event['profile_id'] ?? '') === 'bad-concurrency')) === 1, 'invalid concurrency settings do not disable rate limiting');

    $storageChild = proc_open([PHP_BINARY, __FILE__, 'storage-child'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $storagePipes);
    fclose($storagePipes[0]);
    stream_get_contents($storagePipes[1]);
    fclose($storagePipes[1]);
    fclose($storagePipes[2]);
    proc_close($storageChild);
    $events = guardRateLogEvents($loggingDirectory);
    guardRateCheck(count(array_filter($events, static fn ($event) => ($event['event'] ?? '') === 'storage_error' && ($event['limiter'] ?? '') === 'rate')) > 0, 'unresolved storage is logged and does not cause a fatal error');

    // Guard::reject() exits, so run the enforcement scenario in a child PHP process.
    $child = proc_open([PHP_BINARY, __FILE__, 'enforce-child'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    guardRateCheck(is_resource($child), 'starts enforcement subprocess');
    fclose($pipes[0]);
    $body = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($child);
    guardRateCheck($status === 0 && $body === 'Пожалуйста, попробуйте немного позже.', 'enforce mode rejects with localized plain text and exits');
    $browser = proc_open([PHP_BINARY, __FILE__, 'browser-child'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $browserPipes);
    fclose($browserPipes[0]);
    $html = stream_get_contents($browserPipes[1]);
    fclose($browserPipes[1]);
    fclose($browserPipes[2]);
    $browserStatus = proc_close($browser);
    guardRateCheck($browserStatus === 0 && str_starts_with($html, '<!doctype html>') && str_contains($html, 'font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;') && str_contains($html, '429') && str_contains($html, 'Слишком много запросов') && str_contains($html, 'Пожалуйста, попробуйте немного позже.') && !str_contains($html, 'ORIGINAL_PAGE_EXECUTED'), 'browser navigation renders standalone fallback and terminates the rejected request');
    $embedded = proc_open([PHP_BINARY, __FILE__, 'embedded-child'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $embeddedPipes);
    fclose($embeddedPipes[0]);
    $embeddedHtml = stream_get_contents($embeddedPipes[1]);
    fclose($embeddedPipes[1]);
    fclose($embeddedPipes[2]);
    $embeddedStatus = proc_close($embedded);
    guardRateCheck($embeddedStatus === 0 && substr_count($embeddedHtml, 'ACTIVE_TEMPLATE_HEADER') === 1 && substr_count($embeddedHtml, 'ACTIVE_TEMPLATE_FOOTER') === 1 && substr_count($embeddedHtml, '<main class="requestguard-too-many-requests') === 1 && substr_count($embeddedHtml, '429') === 1 && str_contains($embeddedHtml, 'Слишком много запросов') && str_contains($embeddedHtml, 'Пожалуйста, попробуйте немного позже.') && !str_contains($embeddedHtml, 'class="requestguard-too-many-requests requestguard-too-many-requests--standalone"') && !str_contains($embeddedHtml, '<!doctype html>') && !str_contains($embeddedHtml, 'ORIGINAL_PAGE_EXECUTED'), 'public prolog renders the active template and 429 fragment exactly once, then terminates the rejected request');
    $embeddedTemplate = $documentRoot . '/bitrix/templates/requestguard-test';
    @unlink($embeddedTemplate . '/header.php');
    @unlink($embeddedTemplate . '/footer.php');
    @rmdir($embeddedTemplate);
    @rmdir(dirname($embeddedTemplate));
    @rmdir(dirname(dirname($embeddedTemplate)));
    echo "Guard rate integration tests passed.\n";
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
