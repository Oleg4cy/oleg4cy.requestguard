<?php

use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Oleg4cy\RequestGuard\Log\Logger;
use Oleg4cy\RequestGuard\Log\Repository;
use Oleg4cy\RequestGuard\Settings;

Loc::loadMessages(__FILE__);

class oleg4cy_requestguard extends CModule
{
    public function __construct()
    {
        $this->MODULE_ID = "oleg4cy.requestguard";
        $this->MODULE_NAME = Loc::getMessage('OLEG4CY_REQUESTGUARD_MODULE_NAME');
        $this->PARTNER_NAME = "Oleg4cy";
        $this->MODULE_DESCRIPTION = Loc::getMessage('OLEG4CY_REQUESTGUARD_MODULE_DESCRIPTION');

        include __DIR__ . "/version.php";
        $this->MODULE_VERSION = $arModuleVersion["VERSION"];
        $this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];
    }

    public function DoInstall()
    {
        global $APPLICATION;
        if (!$APPLICATION->GetGroupRight($this->MODULE_ID) || $APPLICATION->GetGroupRight($this->MODULE_ID) < "W") {
            return false;
        }

        $step = 'register module';
        try {
            ModuleManager::registerModule($this->MODULE_ID);
            $step = 'load module';
            if (!Loader::includeModule($this->MODULE_ID)) {
                throw new \RuntimeException('Loader::includeModule returned false.');
            }

            $step = 'create logging table';
            Repository::createTable();
            $step = 'register cleanup agent';
            self::registerCleanupAgent();
            $step = 'register OnPageStart event';
            EventManager::getInstance()->registerEventHandlerCompatible(
                "main",
                "OnPageStart",
                $this->MODULE_ID,
                "Oleg4cy\\RequestGuard\\Guard",
                "onPageStart"
            );
            $step = 'register OnProlog event';
            EventManager::getInstance()->registerEventHandlerCompatible(
                "main",
                "OnProlog",
                $this->MODULE_ID,
                "Oleg4cy\\RequestGuard\\Guard",
                "onProlog"
            );
            $step = 'install module JavaScript';
            if (!CopyDirFiles(
                __DIR__ . "/js/oleg4cy.requestguard",
                $_SERVER["DOCUMENT_ROOT"] . "/local/js/oleg4cy.requestguard",
                true,
                true
            )) {
                throw new \RuntimeException('CopyDirFiles returned false.');
            }
        } catch (\Throwable $exception) {
            EventManager::getInstance()->unRegisterEventHandler(
                "main", "OnPageStart", $this->MODULE_ID, "Oleg4cy\\RequestGuard\\Guard", "onPageStart"
            );
            EventManager::getInstance()->unRegisterEventHandler(
                "main", "OnProlog", $this->MODULE_ID, "Oleg4cy\\RequestGuard\\Guard", "onProlog"
            );
            self::removeModuleJavaScript();
            \CAgent::RemoveAgent('\\Oleg4cy\\RequestGuard\\Log\\Logger::cleanup();', $this->MODULE_ID);
            ModuleManager::unRegisterModule($this->MODULE_ID);
            $reason = strip_tags($exception->getMessage());
            $reason = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $reason) ?? '';
            $reason = htmlspecialcharsbx(trim(substr($reason, 0, 240)));
            if ($reason === '') {
                $reason = get_class($exception);
            }
            $APPLICATION->ThrowException(strtr(
                (string) Loc::getMessage('OLEG4CY_REQUESTGUARD_INSTALL_LOGGING_FAILURE'),
                ['#STEP#' => $step, '#REASON#' => $reason]
            ));
            return false;
        }
    }

    private static function registerCleanupAgent(): void
    {
        $callback = '\\Oleg4cy\\RequestGuard\\Log\\Logger::cleanup();';
        $result = \CAgent::GetList([], ['NAME' => $callback, 'MODULE_ID' => Settings::MODULE_ID]);
        if ($result->Fetch()) {
            return;
        }

        $nextExec = Logger::initialExecutionDate();
        $id = \CAgent::AddAgent($callback, Settings::MODULE_ID, 'Y', 86400, '', 'Y', $nextExec, 100, false, false);
        if (!$id) {
            throw new \RuntimeException('CAgent::AddAgent returned no agent ID.');
        }
    }

    private static function removeModuleJavaScript(): void
    {
        $directory = rtrim((string) $_SERVER["DOCUMENT_ROOT"], "/") . "/local/js/oleg4cy.requestguard";
        $file = $directory . "/notifications.js";
        if (is_file($file) || is_link($file)) {
            @unlink($file);
        }
        if (is_dir($directory)) {
            @rmdir($directory);
        }
    }

    public function DoUninstall()
    {
        global $APPLICATION;
        if (!$APPLICATION->GetGroupRight($this->MODULE_ID) || $APPLICATION->GetGroupRight($this->MODULE_ID) < "W") {
            return false;
        }

        \CAgent::RemoveAgent('\\Oleg4cy\\RequestGuard\\Log\\Logger::cleanup();', $this->MODULE_ID);
        EventManager::getInstance()->unRegisterEventHandler(
            "main",
            "OnPageStart",
            $this->MODULE_ID,
            "Oleg4cy\\RequestGuard\\Guard",
            "onPageStart"
        );
        EventManager::getInstance()->unRegisterEventHandler(
            "main",
            "OnProlog",
            $this->MODULE_ID,
            "Oleg4cy\\RequestGuard\\Guard",
            "onProlog"
        );
        self::removeModuleJavaScript();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }
}
