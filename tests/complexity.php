<?php

use Oleg4cy\RequestGuard\Limiter\Complexity;
use Oleg4cy\RequestGuard\Settings;
use Oleg4cy\RequestGuard\ProfileMatcher;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/lib/Limiter/Complexity.php';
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
    return Complexity::measure($path, '/shop/', 'pick', 'show');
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
check(!Complexity::exceeds($counts, 2, 3), 'accepts values on configured boundaries');
check(Complexity::exceeds($counts, 1, 3), 'rejects excess properties');
check(Complexity::exceeds($counts, 2, 2), 'rejects excess values');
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

check(Settings::validateComplexity([
    'complexity_mode' => 'off', 'catalog_prefix' => '', 'filter_segment' => '',
    'apply_segment' => '', 'max_properties' => '', 'max_values' => '',
]) === null, 'accepts empty settings while off');
check(
    Settings::validateComplexity([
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
check(Settings::validateComplexity($settings) === null, 'accepts valid settings including leading zeroes');
foreach (['0', '-1', '+1', '1e2', "1\n", (string) PHP_INT_MAX . '0'] as $invalidLimit) {
    check(
        Settings::validateComplexity(['max_values' => $invalidLimit] + $settings)
            === 'OLEG4CY_REQUESTGUARD_INVALID_MAX_VALUES',
        'rejects invalid or overflowing limits'
    );
}
foreach (['', [], 2] as $invalidTypeOrEmpty) {
    check(
        Settings::validateComplexity(['max_values' => $invalidTypeOrEmpty] + $settings) !== null,
        'rejects missing or non-string complexity limits'
    );
}
check(
    Settings::validateComplexity(['max_values' => ''] + $settings) === 'OLEG4CY_REQUESTGUARD_REQUIRED_MAX_VALUES',
    'requires complexity limits when enabled'
);
check(
    Settings::validateComplexity(['filter_segment' => 'a/b'] + $settings) === 'OLEG4CY_REQUESTGUARD_INVALID_FILTER_SEGMENT',
    'rejects nested markers'
);
check(
    Settings::validateComplexity(['catalog_prefix' => '//host/'] + $settings) === 'OLEG4CY_REQUESTGUARD_INVALID_CATALOG_PREFIX',
    'rejects host URLs'
);
check(
    Settings::validateComplexity(['complexity_mode' => 'unknown'] + $settings) === 'OLEG4CY_REQUESTGUARD_INVALID_MODE',
    'rejects unknown modes'
);

$profileDefaults = Settings::PROFILE_DEFAULTS;
$legacyProfile = array_merge($profileDefaults, ['id' => 'legacy-id', 'name' => 'Legacy', 'complexity_mode' => 'monitor']);
check(
    $legacyProfile['rate_limit_mode'] === 'off' && $legacyProfile['concurrency_mode'] === 'off'
        && $legacyProfile['id'] === 'legacy-id' && $legacyProfile['complexity_mode'] === 'monitor',
    'existing profiles receive disabled limiter defaults and preserve stored values'
);
$profileDefaults['name'] = 'Test';
$profile = $profileDefaults;
$profile['catalog_prefix'] = '/shop/';
$profile['rate_limit_mode'] = 'monitor';
$profile['rate_limit_per_client'] = '0';
$profile['rate_limit_per_profile'] = '0';
$profile['concurrency_mode'] = 'enforce';
$profile['concurrency_limit_per_client'] = '0';
$profile['concurrency_limit_per_profile'] = '0';
check(Settings::validateProfile($profile) === null, 'accepts independent limiter modes and zero limits');
foreach (['0', '0002', '2'] as $validLimit) {
    check(Settings::validateRate(array_merge($profile, ['rate_limit_per_client' => $validLimit, 'rate_limit_interval' => '5'])) === null, 'accepts zero and positive decimal rate limits');
}
foreach (['', '-1', '+1', '1e2', (string) PHP_INT_MAX . '0', [], 2] as $invalidLimit) {
    check(Settings::validateRate(array_merge($profile, ['rate_limit_per_client' => $invalidLimit])) !== null, 'rejects invalid rate limit input');
}
foreach ([
    ['rate_limit_mode' => 'invalid'],
    ['concurrency_mode' => 'invalid'],
    ['rate_limit_per_client' => '-1'],
    ['concurrency_limit_per_profile' => (string) PHP_INT_MAX . '0'],
] as $invalid) {
    check(Settings::validateProfile(array_merge($profile, $invalid)) !== null, 'rejects invalid limiter settings');
}
$activeRate = array_merge($profile, ['catalog_prefix' => '/shop/', 'rate_limit_per_client' => '1']);
check(Settings::validateProfile($activeRate) === 'OLEG4CY_REQUESTGUARD_INVALID_RATE_LIMIT_INTERVAL', 'requires rate interval for active limits');
$activeRate['rate_limit_interval'] = '10';
check(Settings::validateProfile($activeRate) === null, 'accepts valid rate interval');
$activeConcurrency = array_merge($profile, ['catalog_prefix' => '/shop/', 'concurrency_limit_per_profile' => '1']);
check(Settings::validateProfile($activeConcurrency) === 'OLEG4CY_REQUESTGUARD_INVALID_CONCURRENCY_TTL', 'requires permit lifetime for active limits');
$activeConcurrency['concurrency_ttl'] = '30';
check(Settings::validateProfile($activeConcurrency) === null, 'accepts valid permit lifetime');
check(
    Settings::validateProfile(array_merge($profile, ['catalog_prefix' => '', 'rate_limit_mode' => 'enforce'])) === 'OLEG4CY_REQUESTGUARD_REQUIRED_CATALOG_PREFIX',
    'enabled rate limiter requires a section prefix even with complexity disabled'
);
check(
    Settings::validateProfile(array_merge($profile, ['catalog_prefix' => '', 'concurrency_mode' => 'monitor'])) === 'OLEG4CY_REQUESTGUARD_REQUIRED_CATALOG_PREFIX',
    'enabled concurrency limiter requires a section prefix even with complexity disabled'
);
check(Settings::validateProfile(array_merge($profile, $settings)) === null, 'profile validation preserves existing complexity rules');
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
