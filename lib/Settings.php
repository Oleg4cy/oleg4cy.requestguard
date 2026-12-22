<?php

namespace Oleg4cy\RequestGuard;

class Settings
{
    public const MODULE_ID = 'oleg4cy.requestguard';
    public const MODES = ['off', 'monitor', 'enforce'];

    private const FIELDS = ['catalog_prefix', 'filter_segment', 'apply_segment', 'max_properties', 'max_values'];

    public static function validate(array $options): ?string
    {
        $mode = $options['complexity_mode'] ?? null;
        if (!in_array($mode, self::MODES, true)) {
            return 'OLEG4CY_REQUESTGUARD_INVALID_MODE';
        }

        foreach (self::FIELDS as $name) {
            $value = $options[$name] ?? null;
            if (!is_string($value) || ($value === '' && $mode !== 'off')) {
                return 'OLEG4CY_REQUESTGUARD_REQUIRED_' . strtoupper($name);
            }
            if ($value === '') {
                continue;
            }

            if ($name === 'max_properties' || $name === 'max_values') {
                if (self::parseLimit($value) === null) {
                    return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($name);
                }
                continue;
            }

            if ($name === 'catalog_prefix') {
                $valid = self::validPath($value);
            } else {
                $valid = self::validateSegment($value);
            }

            if (!$valid) {
                return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($name);
            }
        }

        return null;
    }

    public static function parseLimit(string $value): ?int
    {
        $digits = strspn($value, '0123456789');

        if ($value === '' || $digits !== strlen($value)) {
            return null;
        }

        $number = filter_var(ltrim($value, '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $number === false ? null : $number;
    }

    private static function validateSegment(string $value): bool
    {
        return strpos($value, '/') === false && self::validPath('/' . $value);
    }

    private static function validPath(string $path): bool
    {
        $parts = explode('/', trim($path, '/'));
        return $path[0] === '/' && strpbrk($path, " \\?#") === false
            && strpos($path, '//') === false && parse_url($path, PHP_URL_PATH) === $path
            && !in_array('.', $parts, true) && !in_array('..', $parts, true);
    }
}
