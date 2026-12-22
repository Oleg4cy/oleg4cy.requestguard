<?php

namespace Oleg4cy\RequestGuard;

use Oleg4cy\RequestGuard\Limiter\Complexity;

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
    }

    private static function checkComplexity(array $profile, string $uri): void
    {
        $mode = $profile['complexity_mode'];
        if ($mode === 'off') {
            return;
        }

        $error = Settings::validate($profile);
        if ($error !== null) {
            Logger::write($profile, [
                'event' => 'configuration_error',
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
        $maxProperties = Settings::parseLimit($profile['max_properties']);
        $maxValues = Settings::parseLimit($profile['max_values']);
        if (!Complexity::exceeds($counts, $maxProperties, $maxValues)) {
            return;
        }

        Logger::write($profile, [
            'event' => 'complexity_limit_exceeded',
            'mode' => $mode,
            'properties' => $counts['properties'],
            'values' => $counts['values'],
            'max_properties' => $maxProperties,
            'max_values' => $maxValues,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'uri' => $uri,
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
