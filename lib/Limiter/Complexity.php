<?php

namespace Oleg4cy\RequestGuard\Limiter;

use Oleg4cy\RequestGuard\ProfileMatcher;
use Oleg4cy\RequestGuard\Log\Logger;
use Oleg4cy\RequestGuard\Settings;

class Complexity
{
    public static function handle(array $profile, string $uri): bool
    {
        $mode = $profile['complexity_mode'] ?? 'off';
        if ($mode === 'off') {
            return false;
        }

        $error = Settings::validateComplexity($profile);
        if ($error !== null) {
            Logger::write($profile, 'configuration_error', [
                'mode' => $mode,
                'error' => $error,
            ]);
            return false;
        }

        $counts = self::measure(
            $uri,
            $profile['catalog_prefix'],
            $profile['filter_segment'],
            $profile['apply_segment']
        );
        $maxProperties = (int) $profile['max_properties'];
        $maxValues = (int) $profile['max_values'];
        if (!self::exceeds($counts, $maxProperties, $maxValues)) {
            return false;
        }

        Logger::write($profile, 'complexity_limit_exceeded', [
            'mode' => $mode,
            'properties' => $counts['properties'],
            'values' => $counts['values'],
            'max_properties' => $maxProperties,
            'max_values' => $maxValues,
        ]);

        return $mode !== 'monitor';
    }

    public static function measure(
        string $path,
        string $catalogPrefix,
        string $filterSegment,
        string $applySegment
    ): ?array {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';
        $prefix = ProfileMatcher::normalize($catalogPrefix);
        if (strncmp($path, $prefix, strlen($prefix)) !== 0) {
            return null;
        }

        $relative = '/' . substr($path, strlen($prefix));
        if (substr($relative, -1) === '/') {
            $relative = substr($relative, 0, -1);
        }
        $suffix = '/' . $applySegment;
        if (substr($relative, -strlen($suffix)) !== $suffix) {
            return null;
        }
        $relative = substr($relative, 0, -strlen($suffix));
        $marker = '/' . $filterSegment . '/';
        $start = strpos($relative, $marker);
        if ($start === false || $start + strlen($marker) === strlen($relative)) {
            return null;
        }

        $properties = 0;
        $values = 0;
        $filterPath = substr($relative, $start + strlen($marker));
        foreach (explode('/', trim($filterPath, '/')) as $part) {
            // parse_url replaces control bytes, so NUL can only come from a delimiter.
            $normalized = strtr($part, [
                '-from-' => "\0",
                '-to-' => "\0",
                '-is-' => "\0",
                '-or-' => "\0",
            ]);
            $elements = explode("\0", $normalized);
            if ($elements[0] === '') {
                continue;
            }

            $propertyValues = 0;
            foreach ($elements as $index => $value) {
                if ($index > 0 && $value !== '') {
                    $propertyValues++;
                }
            }
            if ($propertyValues > 0) {
                $properties++;
                $values += $propertyValues;
            }
        }

        return ['properties' => $properties, 'values' => $values];
    }

    public static function exceeds(?array $counts, int $maxProperties, int $maxValues): bool
    {
        return $counts !== null && ($counts['properties'] > $maxProperties || $counts['values'] > $maxValues);
    }
}
