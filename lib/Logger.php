<?php

namespace Oleg4cy\RequestGuard;

class Logger
{
    public static function write(array $profile, string $event, array $data = []): void
    {
        try {
            $directory = dirname(__DIR__) . '/logs';
            if (!is_dir($directory)) {
                @mkdir($directory, 0700);
            }

            self::cleanup($directory);

            $profileName = str_replace([' ', '/', '\\'], '_', (string) ($profile['name'] ?? ''));
            $file = $directory . '/' . $profileName . '-' . date('Y-m-d') . '.log';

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

            @file_put_contents($file, $message . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (\Throwable) {
            return;
        }
    }

    private static function cleanup(string $directory): void
    {
        $threshold = time() - 7 * 24 * 60 * 60;
        $files = glob($directory . '/*.log');

        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            $modified = @filemtime($file);
            if ($modified !== false && $modified < $threshold) {
                @unlink($file);
            }
        }
    }
}
