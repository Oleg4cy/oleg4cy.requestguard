<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Settings;

if (!isset($USER) || !$USER->IsAdmin()) {
    return;
}

if (!Loader::includeModule('oleg4cy.requestguard')) {
    return;
}

Loc::loadMessages(__FILE__);

$fields = [
    'complexity_mode' => 'FIELD_COMPLEXITY_MODE',
    'catalog_prefix' => 'FIELD_CATALOG_PREFIX',
    'filter_segment' => 'FIELD_FILTER_SEGMENT',
    'apply_segment' => 'FIELD_APPLY_SEGMENT',
    'max_properties' => 'FIELD_MAX_PROPERTIES',
    'max_values' => 'FIELD_MAX_VALUES',
];
$settings = Settings::read();

$error = Settings::validate($settings);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['requestguard_save'])) {
    if (($_POST['sessid'] ?? null) !== bitrix_sessid() || !check_bitrix_sessid()) {
        CAdminMessage::ShowMessage(Loc::getMessage('OLEG4CY_REQUESTGUARD_SESSION_EXPIRED'));
    } else {
        foreach (array_keys($fields) as $name) {
            $settings[$name] = $_POST[$name] ?? null;
        }
        $error = Settings::save($settings);
        if ($error === null) {
            CAdminMessage::ShowMessage(['TYPE' => 'OK', 'MESSAGE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_SAVED')]);
        }
    }
}
if ($error !== null) {
    CAdminMessage::ShowMessage(Loc::getMessage(
        'OLEG4CY_REQUESTGUARD_CONFIGURATION_ERROR',
        ['#ERROR#' => Loc::getMessage($error)]
    ));
}

$tabs = new CAdminTabControl('requestGuardTabs', [
    [
        'DIV' => 'request_guard',
        'TAB' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TAB'),
        'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_TITLE'),
    ],
]);
?>
<form method="post">
    <?= bitrix_sessid_post() ?>
    <input type="hidden" name="mid" value="<?= htmlspecialcharsbx(Settings::MODULE_ID) ?>">
    <?php $tabs->Begin(); ?>
    <?php $tabs->BeginNextTab(); ?>
    <?php foreach ($fields as $name => $labelKey) : ?>
        <?php $value = is_string($settings[$name]) ? $settings[$name] : ''; ?>
        <tr>
            <td width="40%">
                <label for="<?= htmlspecialcharsbx($name) ?>">
                    <?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_' . $labelKey)) ?>
                </label>
            </td>
            <td>
                <?php if ($name === 'complexity_mode') : ?>
                    <select id="complexity_mode" name="complexity_mode">
                        <?php if (!in_array($value, Settings::MODES, true)) : ?>
                            <option value="" selected>
                                <?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_SELECT_MODE')) ?>
                            </option>
                        <?php endif; ?>
                        <?php foreach (Settings::MODES as $mode) : ?>
                            <option
                                value="<?= htmlspecialcharsbx($mode) ?>"<?= $value === $mode ? ' selected' : '' ?>
                            >
                                <?= htmlspecialcharsbx(Loc::getMessage(
                                    'OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($mode)
                                )) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else : ?>
                    <input
                        type="text"
                        id="<?= htmlspecialcharsbx($name) ?>"
                        name="<?= htmlspecialcharsbx($name) ?>"
                        value="<?= htmlspecialcharsbx($value) ?>"
                    >
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php $tabs->Buttons(); ?>
    <input
        type="submit"
        name="requestguard_save"
        value="<?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_SAVE')) ?>"
        class="adm-btn-save"
    >
    <?php $tabs->End(); ?>
</form>
