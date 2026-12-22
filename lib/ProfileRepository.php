<?php

namespace Oleg4cy\RequestGuard;

use Bitrix\Main\Config\Option;

class ProfileRepository
{
    private const PREFIX = 'profile_';
    private const OPTION_LIMIT = 2000;

    public static function list(): array
    {
        $profiles = [];
        foreach (Option::getForModule(Settings::MODULE_ID) as $name => $value) {
            if (strpos($name, self::PREFIX) !== 0) {
                continue;
            }
            $profile = json_decode($value, true);
            if (is_array($profile) && isset($profile['id'])) {
                $profiles[$profile['id']] = $profile;
            }
        }
        return $profiles;
    }

    public static function get(string $id): ?array
    {
        return self::list()[$id] ?? null;
    }

    public static function create(array $profile, ?string &$id = null): ?string
    {
        $profile['id'] = bin2hex(random_bytes(8));

        $error = self::save($profile);

        if ($error === null) {
            $id = $profile['id'];
        }

        return $error;
    }

    public static function update(string $id, array $profile): ?string
    {
        if (self::get($id) === null) {
            return 'OLEG4CY_REQUESTGUARD_PROFILE_NOT_FOUND';
        }
        $profile['id'] = $id;
        return self::save($profile);
    }

    public static function delete(string $id): void
    {
        Option::delete(Settings::MODULE_ID, ['name' => self::PREFIX . $id]);
    }

    private static function save(array $profile): ?string
    {
        if (!is_string($profile['name'] ?? null) || trim($profile['name']) === '') {
            return 'OLEG4CY_REQUESTGUARD_REQUIRED_NAME';
        }
        $error = Settings::validate($profile);
        if ($error !== null) {
            return $error;
        }
        $catalogPrefix = ProfileMatcher::normalize($profile['catalog_prefix']);

        foreach (self::list() as $existing) {
            if (($existing['id'] ?? null) !== $profile['id']
                && ProfileMatcher::normalize($existing['catalog_prefix']) === $catalogPrefix) {
                return 'OLEG4CY_REQUESTGUARD_DUPLICATE_PREFIX';
            }
        }
        $serialized = json_encode($profile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($serialized === false || strlen($serialized) > self::OPTION_LIMIT) {
            return 'OLEG4CY_REQUESTGUARD_PROFILE_TOO_LARGE';
        }
        Option::set(Settings::MODULE_ID, self::PREFIX . $profile['id'], $serialized);
        return null;
    }
}
