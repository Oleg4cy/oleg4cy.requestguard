<?php

namespace Oleg4cy\RequestGuard;

class ProfileMatcher
{
    public static function select(array $profiles, string $requestUri): ?array
    {
        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path)) {
            return null;
        }
        $selected = null;
        $longest = -1;
        foreach ($profiles as $profile) {
            $prefix = self::normalize($profile['catalog_prefix'] ?? '');
            if ($prefix === '' || !self::matches($path, $prefix)) {
                continue;
            }
            $length = strlen($prefix);

            if ($length > $longest) {
                $longest = $length;
                $selected = $profile;
            }
        }
        return $selected;
    }

    public static function normalize(string $prefix): string
    {
        if ($prefix === '') {
            return '';
        }
        $path = trim($prefix, '/');
        return $path === '' ? '/' : '/' . $path . '/';
    }

    private static function matches(string $path, string $prefix): bool
    {
        $base = rtrim($prefix, '/');
        return $path === $base || strpos($path, $prefix) === 0;
    }
}
