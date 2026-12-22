<?php

namespace Oleg4cy\RequestGuard;

use Bitrix\Main\Config\Option;

class Settings
{
    public const MODULE_ID = 'oleg4cy.requestguard';
    public const MODES = ['off', 'monitor', 'enforce'];

    private const FIELDS = ['catalog_prefix', 'filter_segment', 'apply_segment', 'max_properties', 'max_values'];

    public static function read(): array
    {
        $settings = [];
        foreach (array_merge(['complexity_mode'], self::FIELDS) as $name) {
            $settings[$name] = Option::get(self::MODULE_ID, $name, '', '');
        }

        return $settings;
    }

    public static function save(array $settings): ?string
    {
        $error = self::validate($settings);
        if ($error !== null) {
            return $error;
        }

        foreach (array_merge(['complexity_mode'], self::FIELDS) as $name) {
            Option::set(self::MODULE_ID, $name, $settings[$name]);
        }

        return null;
    }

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

            $isPrefix = $name === 'catalog_prefix';
            $path = $isPrefix ? $value : '/' . $value;
            $parts = explode('/', trim($path, '/'));
            if (
                $path[0] !== '/'
                || (!$isPrefix && strpos($value, '/') !== false)
                || strpbrk($path, " \\?#") !== false
                || strpos($path, '//') !== false
                || parse_url($path, PHP_URL_PATH) !== $path
                || in_array('.', $parts, true)
                || in_array('..', $parts, true)
            ) {
                return 'OLEG4CY_REQUESTGUARD_INVALID_' . strtoupper($name);
            }
        }

        return null;
    }

    public static function parseLimit(string $value): ?int
    {
        if (strspn($value, '0123456789') !== strlen($value)) {
            return null;
        }

        $number = filter_var(ltrim($value, '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $number === false ? null : $number;
    }
}
