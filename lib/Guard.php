<?php

namespace Oleg4cy\RequestGuard;

use Oleg4cy\RequestGuard\Limiter\Complexity;
use Oleg4cy\RequestGuard\Limiter\Concurrency;
use Oleg4cy\RequestGuard\Limiter\Rate;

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

        if (Complexity::handle($profile, $uri)) {
            self::reject(400, 'Request filter is too complex.');
        }

        if (Rate::handle($profile)) {
            self::reject(429, 'Too many requests.');
        }

        if (Concurrency::handle($profile)) {
            self::reject(429, 'Too many concurrent requests.');
        }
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
