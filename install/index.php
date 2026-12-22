<?php

use Bitrix\Main\EventManager;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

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

        ModuleManager::registerModule($this->MODULE_ID);
        EventManager::getInstance()->registerEventHandlerCompatible(
            "main",
            "OnPageStart",
            $this->MODULE_ID,
            "Oleg4cy\\RequestGuard\\Guard",
            "onPageStart"
        );
    }

    public function DoUninstall()
    {
        global $APPLICATION;
        if (!$APPLICATION->GetGroupRight($this->MODULE_ID) || $APPLICATION->GetGroupRight($this->MODULE_ID) < "W") {
            return false;
        }

        EventManager::getInstance()->unRegisterEventHandler(
            "main",
            "OnPageStart",
            $this->MODULE_ID,
            "Oleg4cy\\RequestGuard\\Guard",
            "onPageStart"
        );
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }
}
