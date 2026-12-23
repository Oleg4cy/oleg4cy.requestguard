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

$fields = ['complexity_mode', 'catalog_prefix', 'filter_segment', 'apply_segment', 'max_properties', 'max_values'];
$profiles = ProfileRepository::list();
$storage = Settings::getStorage();
$bitrixRedisConfig = Settings::getBitrixRedisConfig();
$id = is_string($_GET['profile'] ?? null) ? $_GET['profile'] : '';
$isEditor = isset($_GET['edit']) || $id !== '';
$profile = $profiles[$id] ?? [
    'name' => '',
    'complexity_mode' => 'off',
    'catalog_prefix' => '',
    'filter_segment' => '',
    'apply_segment' => '',
    'max_properties' => '',
    'max_values' => '',
];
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
        $postedId = is_string($_POST['profile'] ?? null) ? $_POST['profile'] : '';
        if ($action === 'delete' && $postedId !== '') {
            ProfileRepository::delete($postedId);
            LocalRedirect($baseUrl);
        } elseif ($action === 'save') {
            $profile['name'] = $_POST['name'] ?? null;
            foreach ($fields as $field) {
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
        ['DIV' => 'profile', 'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_TAB'), 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_TAB')],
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
    require __DIR__ . '/layout/profile-editor.php';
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
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['requestguard_action'] ?? '') === 'save_storage') {
        $_REQUEST['requestguard_main_tabs_active_tab'] = 'storage';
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
    ]);
    $storageTabUrl = $baseUrl . '&requestguard_main_tabs_active_tab=storage';
    $mainTabs->Begin();
    $mainTabs->BeginNextTab();
    require __DIR__ . '/layout/profile-list.php';
    $mainTabs->BeginNextTab();
    require __DIR__ . '/layout/storage-settings.php';
    $mainTabs->End();
}
