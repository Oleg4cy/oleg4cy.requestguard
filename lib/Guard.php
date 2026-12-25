<?php

namespace Oleg4cy\RequestGuard;

use Oleg4cy\RequestGuard\Limiter\Complexity;
use Oleg4cy\RequestGuard\Limiter\Concurrency;
use Oleg4cy\RequestGuard\Limiter\Rate;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;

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
            Loc::loadMessages(__FILE__);
            $message = Loc::getMessage('OLEG4CY_REQUESTGUARD_COMPLEXITY_LIMIT_EXCEEDED');
            $message = is_string($message) && trim($message) !== ''
                ? $message
                : 'Слишком много фильтров. Уменьшите количество выбранных параметров.';
            self::setComplexityHeaders();
            if (self::isBrowserNavigation()) {
                $GLOBALS['OLEG4CY_REQUESTGUARD_COMPLEXITY_ERROR'] = true;
                return;
            }
            self::reject(400, $message, 'complexity_limit_exceeded');
        }

        if (Rate::handle($profile)) {
            self::reject(429, 'Too many requests.');
        }

        if (Concurrency::handle($profile)) {
            self::reject(429, 'Too many concurrent requests.');
        }
    }

    /** Runs from main:OnProlog, after the public prolog has selected the site template. */
    public static function onProlog(): void
    {
        Extension::load('ui.notification');
        Asset::getInstance()->addJs('/local/js/oleg4cy.requestguard/notifications.js');

        if (!empty($GLOBALS['OLEG4CY_REQUESTGUARD_COMPLEXITY_ERROR'])) {
            self::renderComplexityError();
        }
    }

    private static function isBrowserNavigation(): bool
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        return $method === 'GET'
            && str_contains($accept, 'text/html')
            && empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && empty($_SERVER['HTTP_BX_AJAX'])
            && !(defined('PUBLIC_AJAX_MODE') && PUBLIC_AJAX_MODE === true);
    }

    private static function setComplexityHeaders(): void
    {
        if (!headers_sent()) {
            http_response_code(400);
            header('X-RequestGuard-Error: complexity_limit_exceeded');
            header('Cache-Control: no-store');
        }
    }

    private static function renderComplexityError(): void
    {
        global $APPLICATION;

        self::setComplexityHeaders();
        if (isset($APPLICATION)) {
            $APPLICATION->RestartBuffer();
        }

        $documentRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $templateHeader = $documentRoot . SITE_TEMPLATE_PATH . '/header.php';
        $templateFooter = $documentRoot . SITE_TEMPLATE_PATH . '/footer.php';
        if (!is_file($templateHeader) || !is_file($templateFooter)) {
            // A navigation error must not fall through and execute the blocked page.
            http_response_code(400);
            echo htmlspecialcharsbx((string) Loc::getMessage('OLEG4CY_REQUESTGUARD_COMPLEXITY_LIMIT_EXCEEDED'));
            exit;
        }

        Asset::getInstance()->startTarget('TEMPLATE');
        include $templateHeader;
        Asset::getInstance()->startTarget('PAGE');
        include dirname(__DIR__) . '/layout/complexity-error.php';
        include $templateFooter;
        exit;
    }

    private static function reject(
        int $status,
        string $message,
        ?string $errorCode = null
    ): void
    {
        global $APPLICATION;
        if (isset($APPLICATION)) {
            $APPLICATION->RestartBuffer();
        }
        if (!headers_sent()) {
            http_response_code($status);
            if ($errorCode !== null) {
                header('X-RequestGuard-Error: ' . $errorCode);
                header('Cache-Control: no-store');
            }
        }
        echo $message;
        exit;
    }
}
