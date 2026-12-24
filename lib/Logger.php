<?php

namespace Oleg4cy\RequestGuard;

class Logger
{
    public static function getDefaultDirectory(): string
    {
        return dirname(__DIR__) . '/logs';
    }

    public static function getDefaultDirectoryRelativeToDocumentRoot(): string
    {
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $module = realpath(dirname(__DIR__));
        if ($root !== false && $module !== false && str_starts_with($module, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            return '/' . ltrim(substr($module, strlen(rtrim($root, DIRECTORY_SEPARATOR))), DIRECTORY_SEPARATOR) . '/logs/';
        }
        return '';
    }

    public static function write(array $profile, string $event, array $data = []): void
    {
        try {
            $settings = Settings::getLogging();
            if ($settings['logging_enabled'] !== 'Y') {
                return;
            }
            $directory = Settings::resolveLoggingDirectory((string) $settings['logging_directory']);
            if ($directory === null) {
                return;
            }
            if (self::hasSymlinkComponent($directory)) {
                return;
            }
            if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
                return;
            }
            if (self::hasSymlinkComponent($directory) || !is_dir($directory) || !is_writable($directory)) {
                return;
            }

            $profileName = (string) ($profile['name'] ?? '');
            $safeName = preg_replace('/[^\p{L}\p{N}._-]+/u', '_', $profileName);
            $safeName = is_string($safeName) ? trim($safeName, '._-') : '';
            if ($safeName === '') {
                $safeName = preg_replace('/[^\p{L}\p{N}._-]+/u', '_', (string) ($profile['id'] ?? ''));
                $safeName = is_string($safeName) ? trim($safeName, '._-') : '';
            }
            $safeName = $safeName !== '' ? $safeName : 'unknown';
            $file = $directory . '/requestguard-' . $safeName . '-' . date('Y-m-d') . '.log';
            if (is_link($file)) {
                return;
            }

            $record = array_merge([
                'time' => date('c'),
                'profile_id' => $profile['id'] ?? '',
                'profile_name' => $profile['name'] ?? '',
                'event' => $event,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                'uri' => $_SERVER['REQUEST_URI'] ?? '/',
            ], $data);
            if (isset($record['uri'])) {
                $path = parse_url((string) $record['uri'], PHP_URL_PATH);
                $record['uri'] = is_string($path) ? $path : '/';
            }
            $message = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($message === false) {
                return;
            }
            self::cleanup($directory, (int) $settings['logging_retention_days']);
            @file_put_contents($file, $message . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (\Throwable) {
            return;
        }
    }

    private static function hasSymlinkComponent(string $path): bool
    {
        $current = '';
        foreach (explode('/', trim($path, '/')) as $part) {
            $current .= '/' . $part;
            if (is_link($current)) {
                return true;
            }
        }
        return false;
    }

    private static function cleanup(string $directory, int $retentionDays): void
    {
        $threshold = time() - $retentionDays * 86400;
        $files = glob($directory . '/requestguard-*-????-??-??.log');
        if ($files === false) {
            return;
        }
        foreach ($files as $file) {
            if (is_link($file) || !is_file($file)
                || !preg_match('/^requestguard-.+-\d{4}-\d{2}-\d{2}\.log$/D', basename($file))) {
                continue;
            }
            $modified = @filemtime($file);
            if ($modified !== false && $modified < $threshold) {
                @unlink($file);
            }
        }
    }
}
