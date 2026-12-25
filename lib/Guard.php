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
            self::rejectTooManyRequests();
            return;
        }

        if (Concurrency::handle($profile)) {
            self::rejectTooManyRequests();
        }
    }

    /** Runs from main:OnProlog, after the public prolog has selected the site template. */
    public static function onProlog(): void
    {
        if (!empty($GLOBALS['OLEG4CY_REQUESTGUARD_RENDERING_TEMPLATE'])) {
            return;
        }

        Extension::load('ui.notification');
        Asset::getInstance()->addJs('/local/js/oleg4cy.requestguard/notifications.js');

        if (!empty($GLOBALS['OLEG4CY_REQUESTGUARD_COMPLEXITY_ERROR'])) {
            self::renderComplexityError();
        }
        if (!empty($GLOBALS['OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS'])) {
            self::renderTooManyRequests();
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

    private static function rejectTooManyRequests(): void
    {
        if (!headers_sent()) {
            http_response_code(429);
            header('X-RequestGuard-Error: too_many_requests');
            header('Cache-Control: no-store');
        }

        Loc::loadMessages(__FILE__);
        if (self::isBrowserNavigation()) {
            if (self::canDeferToPublicProlog()) {
                $GLOBALS['OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS'] = true;
                return;
            }

            self::restartApplicationBuffer();
            self::renderStandaloneTooManyRequests();
            exit;
        }

        self::restartApplicationBuffer();
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=UTF-8');
        }
        $message = Loc::getMessage('OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS_DESCRIPTION');
        echo is_string($message) && trim($message) !== ''
            ? $message
            : 'Пожалуйста, попробуйте немного позже.';
        exit;
    }

    private static function renderComplexityError(): void
    {
        self::setComplexityHeaders();
        unset($GLOBALS['OLEG4CY_REQUESTGUARD_COMPLEXITY_ERROR']);
        $GLOBALS['OLEG4CY_REQUESTGUARD_RENDERING_TEMPLATE'] = true;
        if (!self::renderTemplatePage(dirname(__DIR__) . '/layout/complexity-error.php')) {
            unset($GLOBALS['OLEG4CY_REQUESTGUARD_RENDERING_TEMPLATE']);
            self::restartApplicationBuffer();
            Loc::loadMessages(__FILE__);
            $message = Loc::getMessage('OLEG4CY_REQUESTGUARD_COMPLEXITY_LIMIT_EXCEEDED');
            echo htmlspecialchars((string) $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        exit;
    }

    private static function canDeferToPublicProlog(): bool
    {
        if (!defined('START_EXEC_PROLOG_BEFORE_1')) {
            return false;
        }
        if (!function_exists('GetModuleEvents')) {
            return false;
        }

        foreach (GetModuleEvents('main', 'OnProlog', true) as $event) {
            if (($event['TO_CLASS'] ?? '') === self::class && ($event['TO_METHOD'] ?? '') === 'onProlog') {
                return true;
            }
        }

        return false;
    }

    private static function renderTooManyRequests(): void
    {
        unset($GLOBALS['OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS']);
        $GLOBALS['OLEG4CY_REQUESTGUARD_RENDERING_TEMPLATE'] = true;
        if (!self::renderTemplatePage(dirname(__DIR__) . '/layout/too-many-requests.php')) {
            unset($GLOBALS['OLEG4CY_REQUESTGUARD_RENDERING_TEMPLATE']);
            self::restartApplicationBuffer();
            self::renderStandaloneTooManyRequests();
        }
        exit;
    }

    private static function renderStandaloneTooManyRequests(): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }
        include dirname(__DIR__) . '/layout/too-many-requests.php';
    }

    private static function renderTemplatePage(string $layout): bool
    {
        global $MESS;

        $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $templatePath = defined('SITE_TEMPLATE_PATH') ? (string) SITE_TEMPLATE_PATH : '';
        if ($documentRoot === false || $templatePath === '' || $templatePath[0] !== '/' || !is_file($layout)) {
            return false;
        }

        $templateDirectory = realpath($documentRoot . $templatePath);
        if ($templateDirectory === false
            || !str_starts_with($templateDirectory, $documentRoot . DIRECTORY_SEPARATOR)
        ) {
            return false;
        }
        $templateHeader = $templateDirectory . '/header.php';
        $templateFooter = $templateDirectory . '/footer.php';
        if (!is_file($templateHeader) || !is_readable($templateHeader)
            || !is_file($templateFooter) || !is_readable($templateFooter)
        ) {
            return false;
        }

        self::restartApplicationBuffer();
        Asset::getInstance()->startTarget('TEMPLATE');
        include $templateHeader;
        Asset::getInstance()->startTarget('PAGE');
        include $layout;
        include $templateFooter;
        return true;
    }

    private static function restartApplicationBuffer(): void
    {
        global $APPLICATION;

        if (isset($APPLICATION)) {
            $APPLICATION->RestartBuffer();
        }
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
