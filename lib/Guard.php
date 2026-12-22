<?php

namespace Oleg4cy\RequestGuard;

class Guard
{
    public static function onPageStart(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $options = ProfileMatcher::select(
            ProfileRepository::list(),
            $uri
        );
        if ($options === null) {
            return;
        }
        $mode = $options['complexity_mode'];
        if ($mode === 'off') {
            return;
        }

        $error = Settings::validate($options);
        if ($error !== null) {
            Logger::write($options, [
                'event' => 'configuration_error',
                'mode' => $mode,
                'error' => $error,
            ]);
            return;
        }

        $counts = ComplexityLimiter::measure(
            $uri,
            $options['catalog_prefix'],
            $options['filter_segment'],
            $options['apply_segment']
        );
        $maxProperties = Settings::parseLimit($options['max_properties']);
        $maxValues = Settings::parseLimit($options['max_values']);
        if (!ComplexityLimiter::exceeds($counts, $maxProperties, $maxValues)) {
            return;
        }

        Logger::write($options, [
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

        global $APPLICATION;
        if (isset($APPLICATION)) {
            $APPLICATION->RestartBuffer();
        }
        if (!headers_sent()) {
            http_response_code(400);
        }
        echo 'Request filter is too complex.';
        exit;
    }
}
