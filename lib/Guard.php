<?php

namespace Oleg4cy\RequestGuard;

class Guard
{
    public static function onPageStart(): void
    {
        $options = ProfileMatcher::select(
            ProfileRepository::list(),
            $_SERVER['REQUEST_URI'] ?? '/'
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
            AddMessage2Log('RequestGuard configuration error: ' . $error, Settings::MODULE_ID);
            return;
        }

        $counts = ComplexityLimiter::measure(
            $_SERVER['REQUEST_URI'] ?? '/',
            $options['catalog_prefix'],
            $options['filter_segment'],
            $options['apply_segment']
        );
        if (!ComplexityLimiter::exceeds(
            $counts,
            Settings::parseLimit($options['max_properties']),
            Settings::parseLimit($options['max_values'])
        )) {
            return;
        }

        if ($mode === 'monitor') {
            AddMessage2Log(
                'RequestGuard complexity limit exceeded: properties=' . $counts['properties']
                    . ', values=' . $counts['values'],
                Settings::MODULE_ID
            );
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
