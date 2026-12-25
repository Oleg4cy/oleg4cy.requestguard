<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use Oleg4cy\RequestGuard\ProfileRepository;
use Oleg4cy\RequestGuard\Settings;

if (!isset($USER) || !$USER->IsAdmin() || !Loader::includeModule(Settings::MODULE_ID)) {
    return;
}

Loc::loadMessages(__FILE__);

$profiles = ProfileRepository::list();
$storage = Settings::getStorage();
$logging = Settings::getLogging();
$bitrixRedisConfig = Settings::getBitrixRedisConfig();
$id = is_string($_GET['profile'] ?? null) ? $_GET['profile'] : '';
$isEditor = isset($_GET['edit']) || $id !== '';
$profile = array_merge(Settings::PROFILE_DEFAULTS, $profiles[$id] ?? []);
$message = '';
$baseUrl = $APPLICATION->GetCurPage() . '?mid=' . urlencode(Settings::MODULE_ID) . '&lang=' . urlencode(LANGUAGE_ID);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (($_POST['sessid'] ?? null) !== bitrix_sessid() || !check_bitrix_sessid()) {
        $message = 'OLEG4CY_REQUESTGUARD_SESSION_EXPIRED';
    } else {
        $action = $_POST['requestguard_action'] ?? '';
        if ($action === 'save_storage') {
            $storageValues = [];
            foreach (Settings::STORAGE_DEFAULTS as $name => $_) {
                $storageValues[$name] = $_POST[$name] ?? '';
            }

            if (isset($_POST['clear_redis_password'])) {
                $storageValues['redis_password'] = '';
            } elseif ($storageValues['redis_password'] === '') {
                $bitrixRedisConfig = Settings::getBitrixRedisConfig();
                $useBitrixPassword = isset($_POST['use_bitrix_redis_password'])
                    && $storageValues['storage_driver'] === 'redis';
                $storageValues['redis_password'] = $useBitrixPassword
                    && $bitrixRedisConfig !== null
                    && $bitrixRedisConfig['redis_password'] !== ''
                    ? $bitrixRedisConfig['redis_password']
                    : $storage['redis_password'];
            }

            $error = Settings::saveStorage($storageValues);
            if ($error === null) {
                LocalRedirect($baseUrl . '&requestguard_main_tabs_active_tab=storage');
            }

            $message = $error;
            $storage = $storageValues;
            $storage['redis_password'] = '';
        }
        if ($action === 'save_logging') {
            $loggingValues = [
                'logging_enabled' => isset($_POST['logging_enabled']) ? 'Y' : 'N',
                'logging_retention_days' => is_scalar($_POST['logging_retention_days'] ?? null) ? (string) $_POST['logging_retention_days'] : '',
            ];
            $error = Settings::saveLogging($loggingValues);
            if ($error === null) {
                LocalRedirect($baseUrl . '&requestguard_main_tabs_active_tab=logging');
            }
            $message = $error;
            $logging = $loggingValues;
        }
        $postedId = is_string($_POST['profile'] ?? null) ? $_POST['profile'] : '';
        if ($action === 'delete' && $postedId !== '') {
            ProfileRepository::delete($postedId);
            LocalRedirect($baseUrl);
        } elseif ($action === 'save') {
            foreach (Settings::PROFILE_DEFAULTS as $field => $_) {
                $profile[$field] = $_POST[$field] ?? null;
            }
            if ($postedId === '') {
                $error = ProfileRepository::create($profile, $postedId);
            } else {
                $error = ProfileRepository::update($postedId, $profile);
            }
            if ($error === null) {
                $redirectUrl = $baseUrl;

                if (isset($_POST['apply'])) {
                    $redirectUrl .= '&profile=' . urlencode($postedId);
                }

                LocalRedirect($redirectUrl);
            }
            $message = $error;
            $id = $postedId;
            $isEditor = true;
        }
    }
}

if ($message !== '') {
    CAdminMessage::ShowMessage(Loc::getMessage($message));
}

$modulePath = str_replace(rtrim($_SERVER['DOCUMENT_ROOT'], '/'), '', __DIR__);
?>
<link rel="stylesheet" href="<?= htmlspecialcharsbx($modulePath . '/layout/styles.css') ?>">
<?php
Asset::getInstance()->addJs(str_replace(rtrim($_SERVER['DOCUMENT_ROOT'], '/'), '', __DIR__) . '/layout/storage-settings.js');

if ($isEditor) {
    $tabControl = new CAdminTabControl('requestguard_profile_tabs', [
        ['DIV' => 'general', 'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_GENERAL'), 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_GENERAL')],
        ['DIV' => 'complexity', 'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_COMPLEXITY'), 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_COMPLEXITY')],
        ['DIV' => 'rate', 'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_RATE'), 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_RATE')],
        ['DIV' => 'concurrency', 'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_CONCURRENCY'), 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB_CONCURRENCY')],
    ]);
    $formUrl = $baseUrl . ($id !== '' ? '&profile=' . urlencode($id) : '&edit=Y');
    if ($id !== '') {
        ?>
        <form id="requestguard-delete-form" method="post" action="<?= htmlspecialcharsbx($formUrl) ?>">
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="profile" value="<?= htmlspecialcharsbx($id) ?>">
        </form>
        <?php
    }
    ?>
    <form method="post" action="<?= htmlspecialcharsbx($formUrl) ?>">
        <?= bitrix_sessid_post() ?>
        <input type="hidden" name="profile" value="<?= htmlspecialcharsbx($id) ?>">
        <input type="hidden" name="requestguard_action" value="save">
    <?php
    $tabControl->Begin();
    $tabControl->BeginNextTab();
    require __DIR__ . '/layout/profile/general.php';
    $tabControl->BeginNextTab();
    require __DIR__ . '/layout/profile/complexity.php';
    $tabControl->BeginNextTab();
    require __DIR__ . '/layout/profile/rate.php';
    $tabControl->BeginNextTab();
    require __DIR__ . '/layout/profile/concurrency.php';
    $tabControl->Buttons(['back_url' => $baseUrl]);
    if ($id !== '') {
        ?>
        <button type="submit" class="adm-btn requestguard-delete" form="requestguard-delete-form" name="requestguard_action" value="delete" onclick="return confirm('Удалить профиль?');"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_DELETE')) ?></button>
        <?php
    }
    $tabControl->End();
    ?>
    </form>
    <?php
} else {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (($_POST['requestguard_action'] ?? '') === 'save_storage') {
            $_REQUEST['requestguard_main_tabs_active_tab'] = 'storage';
        } elseif (($_POST['requestguard_action'] ?? '') === 'save_logging') {
            $_REQUEST['requestguard_main_tabs_active_tab'] = 'logging';
        }
    }
    $mainTabs = new CAdminTabControl('requestguard_main_tabs', [
        [
            'DIV' => 'profiles',
            'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MAIN_PROFILES_TAB'),
            'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MAIN_PROFILES_TAB'),
        ],
        [
            'DIV' => 'storage',
            'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MAIN_STORAGE_TAB'),
            'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MAIN_STORAGE_TAB'),
        ],
        [
            'DIV' => 'logging',
            'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_TAB'),
            'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_TAB'),
        ],
        [
            'DIV' => 'logs',
            'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_TAB'),
            'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_TAB'),
        ],
    ]);
    $storageTabUrl = $baseUrl . '&requestguard_main_tabs_active_tab=storage';
    $loggingTabUrl = $baseUrl . '&requestguard_main_tabs_active_tab=logging';
    $mainTabs->Begin();
    $mainTabs->BeginNextTab();
    require __DIR__ . '/layout/profile-list.php';
    $mainTabs->BeginNextTab();
    require __DIR__ . '/layout/storage-settings.php';
    $mainTabs->BeginNextTab();
    require __DIR__ . '/layout/logging-settings.php';
    $mainTabs->BeginNextTab();
    require __DIR__ . '/layout/log-list.php';
    $mainTabs->End();
}
