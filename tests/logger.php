<?php

use Oleg4cy\RequestGuard\Logger;
use Oleg4cy\RequestGuard\Settings;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (!class_exists(\Bitrix\Main\Config\Option::class)) {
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
}

require dirname(__DIR__) . '/lib/Settings.php';
require dirname(__DIR__) . '/lib/Logger.php';

function loggerCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

function removeLoggerTestDirectory(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($directory);
}

$root = sys_get_temp_dir() . '/requestguard-logger-' . bin2hex(random_bytes(8));
$_SERVER['DOCUMENT_ROOT'] = $root . '/public';
mkdir($_SERVER['DOCUMENT_ROOT'], 0700, true);
$insideDocumentRoot = '/logs';
$_SERVER['REQUEST_URI'] = '/catalog/item?secret=value';
$_SERVER['REMOTE_ADDR'] = '192.0.2.40';
try {
    $defaults = Settings::getLogging();
    loggerCheck($defaults === Settings::LOGGING_DEFAULTS, 'logging defaults are enabled with seven day retention');
    loggerCheck(Logger::getDefaultDirectory() === dirname(__DIR__) . '/logs', 'default path remains the module logs directory');
    loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_directory' => $insideDocumentRoot])) === null, 'document root subdirectories are allowed');
    $temporaryDocumentRoot = $_SERVER['DOCUMENT_ROOT'];
    $_SERVER['DOCUMENT_ROOT'] = dirname(dirname(dirname(dirname(__DIR__))));
    loggerCheck(Logger::getDefaultDirectoryRelativeToDocumentRoot() === '/local/modules/oleg4cy.requestguard/logs/', 'administrative default display is site-relative');
    $_SERVER['DOCUMENT_ROOT'] = $temporaryDocumentRoot;
    loggerCheck(Settings::resolveLoggingDirectory('') === Logger::getDefaultDirectory(), 'empty path preserves module logs directory');
    loggerCheck(Settings::resolveLoggingDirectory('/') === realpath($_SERVER['DOCUMENT_ROOT']), 'slash resolves to document root');
    loggerCheck(Settings::resolveLoggingDirectory('/logs') === Settings::resolveLoggingDirectory('/logs/'), 'trailing slash is optional');
    loggerCheck(Settings::resolveLoggingDirectory('/nested/logs') === $_SERVER['DOCUMENT_ROOT'] . '/nested/logs', 'nested site-relative paths resolve');
    loggerCheck(!file_exists($_SERVER['DOCUMENT_ROOT'] . '/nested'), 'resolving a setting does not create directories');
    foreach (["/bad//path", "/./path", "/bad\\path", "/bad\0path"] as $malformedPath) {
        loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_directory' => $malformedPath])) !== null, 'malformed path is rejected');
    }
    loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_directory' => 'relative'])) !== null, 'relative paths are rejected');
    loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_directory' => '/'])) === null, 'document root path is allowed');
    foreach (['0', '-1', '1.5', (string) PHP_INT_MAX] as $invalidRetention) {
        loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_retention_days' => $invalidRetention])) !== null, 'invalid retention is rejected: ' . $invalidRetention);
    }
    $symlinkTarget = $root . '/outside';
    mkdir($symlinkTarget, 0700, true);
    symlink($symlinkTarget, $_SERVER['DOCUMENT_ROOT'] . '/symlink');
    loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_directory' => '/symlink/logs'])) === 'OLEG4CY_REQUESTGUARD_LOGGING_INVALID_DIRECTORY', 'escaping symlinks are rejected');
    file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/not-directory', 'x');
    loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_directory' => '/not-directory/child'])) === 'OLEG4CY_REQUESTGUARD_LOGGING_INVALID_DIRECTORY', 'existing non-directory components are rejected');
    loggerCheck(Settings::validateLogging(array_merge($defaults, ['logging_directory' => '/../outside'])) !== null, 'parent traversal is rejected');
    loggerCheck(Settings::saveLogging(['logging_enabled' => 'Y', 'logging_directory' => '/logs', 'logging_retention_days' => '2']) === null, 'custom logging settings save');
    $saved = Settings::getLogging();
    loggerCheck($saved['logging_directory'] === '/logs', 'custom logging settings retrieve');
    loggerCheck(Settings::saveLogging(['logging_enabled' => 'bad', 'logging_directory' => '', 'logging_retention_days' => '7']) !== null, 'invalid settings rejected');
    loggerCheck(Settings::getLogging() === $saved, 'invalid settings do not replace saved values');

    $directory = $_SERVER['DOCUMENT_ROOT'] . '/logs';
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'first', ['extra' => 'kept']);
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'second');
    Logger::write(['id' => 'two', 'name' => 'Beta'], 'other');
    Logger::write(['id' => 'fallback-id', 'name' => ''], 'fallback');
    $today = date('Y-m-d');
    $alpha = $directory . '/requestguard-Alpha-' . $today . '.log';
    loggerCheck(is_file($alpha), 'enabled logging creates custom directory and module-prefixed file');
    $records = array_map(static fn ($line) => json_decode($line, true), file($alpha, FILE_IGNORE_NEW_LINES));
    loggerCheck(count($records) === 2 && $records[0]['profile_name'] === 'Alpha' && $records[0]['extra'] === 'kept', 'events append with existing JSON structure and extra fields');
    loggerCheck($records[0]['uri'] === '/catalog/item', 'query string is removed from URI');
    loggerCheck(is_file($directory . '/requestguard-Beta-' . $today . '.log'), 'different names produce separate files');
    loggerCheck(is_file($directory . '/requestguard-fallback-id-' . $today . '.log'), 'missing name falls back to profile ID');
    Logger::write(['id' => 'ru-one', 'name' => 'Каталог'], 'russian');
    Logger::write(['id' => 'ru-two', 'name' => 'Новости'], 'russian');
    loggerCheck(is_file($directory . '/requestguard-Каталог-' . $today . '.log')
        && is_file($directory . '/requestguard-Новости-' . $today . '.log'), 'Russian profile names produce separate files');

    $old = $directory . '/requestguard-Old-' . date('Y-m-d', time() - 10 * 86400) . '.log';
    $recent = $directory . '/requestguard-Recent-' . $today . '.log';
    $unrelated = $directory . '/unrelated.log';
    $legacy = $directory . '/Old-' . $today . '.log';
    foreach ([$old, $recent, $unrelated, $legacy] as $path) {
        file_put_contents($path, 'old');
    }
    touch($old, time() - 3 * 86400);
    touch($recent, time());
    touch($unrelated, time() - 30 * 86400);
    touch($legacy, time() - 30 * 86400);
    $link = $directory . '/requestguard-Link-' . date('Y-m-d', time() - 10 * 86400) . '.log';
    symlink($unrelated, $link);
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'cleanup');
    loggerCheck(!file_exists($old), 'expired RequestGuard log is removed');
    loggerCheck(is_file($recent) && is_file($unrelated) && file_get_contents($unrelated) === 'old'
        && is_file($legacy) && file_get_contents($legacy) === 'old', 'recent and expired unrelated and legacy logs are preserved untouched');
    loggerCheck(is_link($link), 'symlink log is preserved');

    $disabledDir = $_SERVER['DOCUMENT_ROOT'] . '/disabled';
    $recordsBeforeDisabledWrite = count(file($alpha, FILE_IGNORE_NEW_LINES));
    Settings::saveLogging(['logging_enabled' => 'N', 'logging_directory' => '/logs', 'logging_retention_days' => '1']);
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'disabled existing file');
    loggerCheck(count(file($alpha, FILE_IGNORE_NEW_LINES)) === $recordsBeforeDisabledWrite, 'disabled logging does not append to an existing log file');
    Settings::saveLogging(['logging_enabled' => 'N', 'logging_directory' => '/disabled', 'logging_retention_days' => '1']);
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'disabled');
    loggerCheck(!file_exists($disabledDir), 'disabled logging does not create directory');
    Settings::saveLogging(['logging_enabled' => 'Y', 'logging_directory' => '/logs', 'logging_retention_days' => '1']);
    $expired = $directory . '/requestguard-Expired-' . date('Y-m-d', time() - 5 * 86400) . '.log';
    file_put_contents($expired, 'keep');
    touch($expired, time() - 5 * 86400);
    Settings::saveLogging(['logging_enabled' => 'N', 'logging_directory' => '/logs', 'logging_retention_days' => '1']);
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'disabled cleanup');
    loggerCheck(is_file($expired), 'disabled logging skips cleanup');

    $recordsBeforeInvalidWrite = count(file($alpha, FILE_IGNORE_NEW_LINES));
    LoggerTestOption::$values['logging_directory'] = '/../outside';
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'invalid stored path');
    loggerCheck(count(file($alpha, FILE_IGNORE_NEW_LINES)) === $recordsBeforeInvalidWrite, 'invalid stored path does not cause fallback writes');
    LoggerTestOption::$values['logging_enabled'] = 'Y';
    LoggerTestOption::$values['logging_directory'] = '/symlink/logs';
    LoggerTestOption::$values['logging_retention_days'] = '7';
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'symlink blocked');
    loggerCheck(!is_dir($symlinkTarget . '/logs'), 'runtime does not write through a directory symlink');
    Settings::saveLogging(['logging_enabled' => 'Y', 'logging_directory' => '/logs/file-child', 'logging_retention_days' => '7']);
    file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/logs/file-child', 'not directory');
    Logger::write(['id' => 'one', 'name' => 'Alpha'], 'invalid');
    loggerCheck(is_file($_SERVER['DOCUMENT_ROOT'] . '/logs/file-child'), 'invalid destination does not interrupt or replace file');
    echo "Logger tests passed.\n";
} finally {
    removeLoggerTestDirectory($root);
}
