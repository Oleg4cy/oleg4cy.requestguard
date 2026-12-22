<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\ProfileRepository;
use Oleg4cy\RequestGuard\Settings;

if (!isset($USER) || !$USER->IsAdmin() || !Loader::includeModule(Settings::MODULE_ID)) {
    return;
}

Loc::loadMessages(__FILE__);

$fields = ['complexity_mode', 'catalog_prefix', 'filter_segment', 'apply_segment', 'max_properties', 'max_values'];
$profiles = ProfileRepository::list();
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

if ($isEditor) {
    $formUrl = $baseUrl . ($id !== '' ? '&profile=' . urlencode($id) : '&edit=Y');
    $tabControl = new CAdminTabControl('requestguard_profile_tabs', [
        ['DIV' => 'profile', 'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_TAB'), 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_TAB')],
    ]);
    ?>
    <?php if ($id !== '') : ?>
        <form id="requestguard-delete-form" method="post" action="<?= htmlspecialcharsbx($formUrl) ?>">
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="profile" value="<?= htmlspecialcharsbx($id) ?>">
        </form>
    <?php endif; ?>
    <form method="post" action="<?= htmlspecialcharsbx($formUrl) ?>">
        <?= bitrix_sessid_post() ?>
        <input type="hidden" name="profile" value="<?= htmlspecialcharsbx($id) ?>">
        <?php $tabControl->Begin(); ?>
        <?php $tabControl->BeginNextTab(); ?>
        <tr>
            <td width="40%"><label for="name"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_NAME')) ?></label></td>
            <td><input type="text" id="name" name="name" value="<?= htmlspecialcharsbx((string) $profile['name']) ?>"></td>
        </tr>
        <?php foreach ($fields as $field) : ?>
            <tr>
                <td width="40%"><label for="<?= htmlspecialcharsbx($field) ?>"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_' . strtoupper($field))) ?></label></td>
                <td>
                    <?php if ($field === 'complexity_mode') : ?>
                        <select id="complexity_mode" name="complexity_mode">
                            <?php foreach (Settings::MODES as $mode) : ?>
                                <option value="<?= htmlspecialcharsbx($mode) ?>"<?= $profile[$field] === $mode ? ' selected' : '' ?>><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($mode))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else : ?>
                        <input type="text" id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>" value="<?= htmlspecialcharsbx((string) $profile[$field]) ?>">
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php $tabControl->Buttons(['back_url' => $baseUrl]); ?>
        <input type="hidden" name="requestguard_action" value="save">
        <a class="adm-btn" href="<?= htmlspecialcharsbx($baseUrl . '&edit=Y') ?>">Создать новый профиль</a>
        <?php if ($id !== '') : ?>
            <button type="submit" class="adm-btn requestguard-delete" form="requestguard-delete-form" name="requestguard_action" value="delete" onclick="return confirm('Удалить профиль?');"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_DELETE')) ?></button>
        <?php endif; ?>
        <?php $tabControl->End(); ?>
    </form>
    <?php
} else {
    $tableId = 'tbl_oleg4cy_requestguard_profiles';
    $list = new CAdminList($tableId);
    $list->AddHeaders([
        ['id' => 'NAME', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_NAME'), 'default' => true],
        ['id' => 'CATALOG_PREFIX', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_CATALOG_PREFIX'), 'default' => true],
        ['id' => 'MODE', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_COMPLEXITY_MODE'), 'default' => true],
        ['id' => 'MAX_PROPERTIES', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_MAX_PROPERTIES'), 'default' => true],
        ['id' => 'MAX_VALUES', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_MAX_VALUES'), 'default' => true],
    ]);
    foreach ($profiles as $entry) {
        $editUrl = $baseUrl . '&profile=' . urlencode($entry['id']);
        $row = $list->AddRow($entry['id'], [
            'NAME' => $entry['name'],
            'CATALOG_PREFIX' => $entry['catalog_prefix'],
            'MODE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($entry['complexity_mode'])),
            'MAX_PROPERTIES' => $entry['max_properties'],
            'MAX_VALUES' => $entry['max_values'],
        ]);
        $row->AddActions([
            ['ICON' => 'edit', 'TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_EDIT'), 'ACTION' => $list->ActionRedirect($editUrl)],
            [
                'ICON' => 'delete',
                'TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_DELETE'),
                'ACTION' => $list->ActionRedirect($editUrl),
            ],
        ]);
    }
    $list->AddAdminContextMenu([
        ['TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_CREATE'), 'LINK' => $baseUrl . '&edit=Y', 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_CREATE'), 'ICON' => 'btn_new'],
    ]);
    $list->DisplayList();
}
?>
<style>
    .adm-workarea button.adm-btn.requestguard-delete,
    .adm-workarea button.adm-btn.requestguard-delete:hover,
    .adm-workarea button.adm-btn.requestguard-delete:active,
    .adm-workarea button.adm-btn.requestguard-delete:focus {
        height: 29px;
        padding: 1px 13px 3px;
        background: #922b21 !important;
        border-color: #922b21 !important;
        color: #fff !important;
        text-shadow: none;
    }
</style>
