<?php

use Oleg4cy\RequestGuard\ComplexityLimiter;
use Oleg4cy\RequestGuard\Settings;
use Oleg4cy\RequestGuard\ProfileMatcher;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/lib/ComplexityLimiter.php';
require dirname(__DIR__) . '/lib/Settings.php';
require dirname(__DIR__) . '/lib/ProfileMatcher.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

$measure = static function (string $path): ?array {
    return ComplexityLimiter::measure($path, '/shop/', 'pick', 'show');
};

check(
    $measure('/shop/s/pick/a-is-1-or-2/b-is-3/show/') === ['properties' => 2, 'values' => 3],
    'counts selected values independently'
);
check(
    $measure('/shop/s/pick/a-from-1-to-2/show/') === ['properties' => 1, 'values' => 2],
    'counts ranges as two selected bounds'
);
check($measure('/other/pick/a-is-1/show/') === null, 'ignores unrelated route');
check($measure('/shop/s/') === null, 'ignores ordinary catalog route');

$counts = $measure('/shop/pick/a-is-1-or-2/b-to-8/show/');
check(!ComplexityLimiter::exceeds($counts, 2, 3), 'accepts values on configured boundaries');
check(ComplexityLimiter::exceeds($counts, 1, 3), 'rejects excess properties');
check(ComplexityLimiter::exceeds($counts, 2, 2), 'rejects excess values');
check($measure('/shop/pick/clear/show/') === ['properties' => 0, 'values' => 0], 'accepts clear filter');
check($measure('/shop/pick//show/') === null, 'requires a nonempty filter path');
check($measure('/shop/filter/a-is-1/apply/') === null, 'requires the configured segments');
check(
    $measure('/shop/pick/a-is-0-or-/a-is-2/-is-3/show?ignored=1') === ['properties' => 2, 'values' => 2],
    'counts zero values and repeated properties while ignoring empty values and property names'
);
check(
    $measure('/shop/pick/a-is-or-1/pick/b-is--or-2/show/') === ['properties' => 2, 'values' => 2],
    'uses the first marker and preserves nonoverlapping delimiters'
);

check(Settings::validate([
    'complexity_mode' => 'off', 'catalog_prefix' => '', 'filter_segment' => '',
    'apply_segment' => '', 'max_properties' => '', 'max_values' => '',
]) === null, 'accepts empty settings while off');
check(
    Settings::validate([
        'complexity_mode' => 'monitor', 'catalog_prefix' => '', 'filter_segment' => '',
        'apply_segment' => '', 'max_properties' => '', 'max_values' => '',
    ])
        === 'OLEG4CY_REQUESTGUARD_REQUIRED_CATALOG_PREFIX',
    'requires all settings in monitor mode'
);
$settings = [
    'complexity_mode' => 'enforce',
    'catalog_prefix' => '/shop/',
    'filter_segment' => 'pick',
    'apply_segment' => 'show',
    'max_properties' => '02',
    'max_values' => '3',
];
check(Settings::validate($settings) === null, 'accepts valid settings including leading zeroes');
foreach (['0', '-1', '+1', '1e2', "1\n", (string) PHP_INT_MAX . '0'] as $invalidLimit) {
    check(
        Settings::validate(['max_values' => $invalidLimit] + $settings)
            === 'OLEG4CY_REQUESTGUARD_INVALID_MAX_VALUES',
        'rejects invalid or overflowing limits'
    );
}
check(
    Settings::validate(['filter_segment' => 'a/b'] + $settings) === 'OLEG4CY_REQUESTGUARD_INVALID_FILTER_SEGMENT',
    'rejects nested markers'
);
check(
    Settings::validate(['catalog_prefix' => '//host/'] + $settings) === 'OLEG4CY_REQUESTGUARD_INVALID_CATALOG_PREFIX',
    'rejects host URLs'
);
check(
    Settings::validate(['complexity_mode' => 'unknown'] + $settings) === 'OLEG4CY_REQUESTGUARD_INVALID_MODE',
    'rejects unknown modes'
);

check(Settings::parseLimit('02') === 2, 'converts a validated limit with leading zeroes');
check(
    ProfileMatcher::select([
        ['name' => 'base', 'catalog_prefix' => '/shop/', 'complexity_mode' => 'monitor'],
        ['name' => 'nested', 'catalog_prefix' => '/shop/tools/', 'complexity_mode' => 'enforce'],
    ], '/shop/tools/item/?x=1')['name'] === 'nested',
    'selects the longest matching path prefix'
);
check(
    ProfileMatcher::select([
        ['name' => 'base', 'catalog_prefix' => '/shop/', 'complexity_mode' => 'monitor'],
    ], '/shopping/item') === null,
    'matches complete path segments'
);
check(
    ProfileMatcher::normalize('/shop///') === '/shop/',
    'normalizes prefixes consistently'
);

echo "Complexity and settings tests passed.\n";
