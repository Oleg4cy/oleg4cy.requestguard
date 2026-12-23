<?php

namespace Oleg4cy\RequestGuard;

use Oleg4cy\RequestGuard\Limiter\Complexity;
use Oleg4cy\RequestGuard\Limiter\Rate;
use Oleg4cy\RequestGuard\Storage\StorageFactory;
use Throwable;

class Guard
{
    public static function onPageStart(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $profile = ProfileMatcher::select(
            ProfileRepository::list(),
            $uri
        );
        if ($profile === null) {
            return;
        }
        self::checkComplexity($profile, $uri);
        self::checkRate($profile);
    }

    private static function checkRate(array $profile): void
    {
        $mode = $profile['rate_limit_mode'] ?? 'off';
        if ($mode === 'off') {
            return;
        }

        $error = Settings::validateRate($profile);
        if ($error !== null) {
            Logger::write($profile, 'configuration_error', [
                'mode' => is_string($mode) ? $mode : '',
                'limiter' => 'rate',
                'error' => $error,
            ]);
            return;
        }

        $clientLimit = (int) $profile['rate_limit_per_client'];
        $profileLimit = (int) $profile['rate_limit_per_profile'];
        $interval = (int) $profile['rate_limit_interval'];
        if ($clientLimit === 0 && $profileLimit === 0) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        try {
            $storage = StorageFactory::create(Settings::getResolvedStorage());
            $limiter = new Rate($storage->getCache(), $storage->getLockFactory());
            $result = $limiter->check(
                (string) $ip,
                (string) ($profile['id'] ?? ''),
                $clientLimit,
                $profileLimit,
                $interval
            );
        } catch (Throwable) {
            Logger::write($profile, 'storage_error', [
                'limiter' => 'rate',
                'mode' => $mode,
            ]);
            return;
        }

        if ($result['accepted']) {
            return;
        }

        Logger::write($profile, 'rate_limit_exceeded', [
            'mode' => $mode,
            'exceeded' => $result['exceeded'],
            'client_limit' => $clientLimit,
            'profile_limit' => $profileLimit,
            'interval_seconds' => $interval,
        ]);

        if ($mode === 'enforce') {
            self::reject(429, 'Too many requests.');
        }
    }

    private static function checkComplexity(array $profile, string $uri): void
    {
        $mode = $profile['complexity_mode'];
        if ($mode === 'off') {
            return;
        }

        $error = Settings::validateComplexity($profile);
        if ($error !== null) {
            Logger::write($profile, 'configuration_error', [
                'mode' => $mode,
                'error' => $error,
            ]);
            return;
        }

        $counts = Complexity::measure(
            $uri,
            $profile['catalog_prefix'],
            $profile['filter_segment'],
            $profile['apply_segment']
        );
        $maxProperties = (int) $profile['max_properties'];
        $maxValues = (int) $profile['max_values'];
        if (!Complexity::exceeds($counts, $maxProperties, $maxValues)) {
            return;
        }

        Logger::write($profile, 'complexity_limit_exceeded', [
            'mode' => $mode,
            'properties' => $counts['properties'],
            'values' => $counts['values'],
            'max_properties' => $maxProperties,
            'max_values' => $maxValues,
        ]);

        if ($mode === 'monitor') {
            return;
        }

        self::reject(400, 'Request filter is too complex.');
    }

    private static function reject(int $status, string $message): void
    {
        global $APPLICATION;
        if (isset($APPLICATION)) {
            $APPLICATION->RestartBuffer();
        }
        if (!headers_sent()) {
            http_response_code($status);
        }
        echo $message;
        exit;
    }
}
