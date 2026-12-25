<?php

namespace Oleg4cy\RequestGuard\Log;

use Oleg4cy\RequestGuard\Settings;

use Bitrix\Main\Config\Option;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class Logger
{
    public static function write(array $profile, string $event, array $data = []): void
    {
        try {
            $settings = Settings::getLogging();
            if (($settings['logging_enabled'] ?? 'N') !== 'Y') {
                return;
            }

            $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            $path = parse_url($uri, PHP_URL_PATH);
            $path = is_string($path) ? $path : '/';
            $path = self::boundedUtf8($path, 8192);
            $details = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            if (!is_string($details)) {
                $details = '{}';
            }
            $details = self::boundedJson($details, 16384);

            (new Repository())->insert([
                'CREATED_AT' => time(),
                'PROFILE_ID' => self::boundedUtf8((string) ($profile['id'] ?? ''), 64),
                'PROFILE_NAME' => self::validUtf8((string) ($profile['name'] ?? '')),
                'EVENT' => self::boundedUtf8($event, 64),
                'IP' => self::boundedUtf8((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 45),
                'URI' => $path,
                'DETAILS' => $details,
            ]);
        } catch (Throwable) {
            return;
        }
    }

    private const LAST_DAY_OPTION = 'logging_last_cleanup_day';
    private const CALLBACK = '\\Oleg4cy\\RequestGuard\\Log\\Logger::cleanup();';

    public static function initialExecutionDate(?DateTimeImmutable $now = null): string
    {
        $moscow = new DateTimeZone('Europe/Moscow');
        $current = ($now ?? new DateTimeImmutable('now', $moscow))->setTimezone($moscow);
        $next = $current->setTime(1, 0, 0);
        if ($current >= $next) {
            $next = $next->modify('+1 day')->setTime(1, 0, 0);
        }
        return ConvertTimeStamp($next->getTimestamp(), 'FULL');
    }

    public static function cleanup(): string
    {
        try {
            $moscow = new DateTimeZone('Europe/Moscow');
            $now = new DateTimeImmutable('now', $moscow);
            $today = $now->format('Y-m-d');
            if (Option::get(Settings::MODULE_ID, self::LAST_DAY_OPTION, '') === $today) {
                return self::CALLBACK;
            }

            $settings = Settings::getLogging();
            $days = filter_var($settings['logging_retention_days'] ?? null, FILTER_VALIDATE_INT);
            if ($days === false || $days < 1 || $days > intdiv(PHP_INT_MAX, 86400)) {
                return self::CALLBACK;
            }
            $duration = $days * 86400;
            $timestamp = time();
            if ($timestamp < $duration) {
                return self::CALLBACK;
            }
            $repository = new Repository();
            while ($repository->deleteExpiredBatch($timestamp - $duration) > 0) {
                // Each statement commits independently.
            }
            Option::set(Settings::MODULE_ID, self::LAST_DAY_OPTION, $today);
        } catch (Throwable) {
            return self::CALLBACK;
        }

        return self::CALLBACK;
    }

    private static function validUtf8(string $value): string
    {
        if (preg_match('//u', $value)) {
            return $value;
        }
        $converted = iconv('UTF-8', 'UTF-8//IGNORE', $value);
        return is_string($converted) ? $converted : '';
    }

    private static function boundedUtf8(string $value, int $bytes): string
    {
        $value = self::validUtf8($value);
        if (strlen($value) <= $bytes) {
            return $value;
        }
        $value = substr($value, 0, $bytes);
        while ($value !== '' && !preg_match('//u', $value)) {
            $value = substr($value, 0, -1);
        }
        return $value;
    }

    private static function boundedJson(string $json, int $bytes): string
    {
        if (strlen($json) <= $bytes) {
            return $json;
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return '{}';
        }
        $result = [];
        foreach ($decoded as $key => $value) {
            $candidate = $result;
            $candidate[$key] = $value;
            $encoded = json_encode($candidate, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            if (is_string($encoded) && strlen($encoded) <= $bytes) {
                $result = $candidate;
            }
        }
        $encoded = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return is_string($encoded) ? $encoded : '{}';
    }
}
