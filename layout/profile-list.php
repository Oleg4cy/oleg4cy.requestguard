<?php

use Bitrix\Main\Localization\Loc;

$list = new CAdminList('tbl_oleg4cy_requestguard_profiles');
$list->AddHeaders([
    ['id' => 'NAME', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_NAME'), 'default' => true],
    ['id' => 'CATALOG_PREFIX', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_CATALOG_PREFIX'), 'default' => true],
    ['id' => 'MODE', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_COMPLEXITY_MODE_COLUMN'), 'default' => true],
    ['id' => 'RATE_MODE', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_RATE_LIMIT_MODE'), 'default' => true],
    ['id' => 'CONCURRENCY_MODE', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_CONCURRENCY_MODE'), 'default' => true],
]);
$deleteConfirm = json_encode(
    Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_DELETE_CONFIRM'),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
foreach ($profiles as $entry) {
    $editUrl = $baseUrl . '&profile=' . urlencode($entry['id']);
    $profileId = json_encode(
        (string) $entry['id'],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    );
    $row = $list->AddRow($entry['id'], [
        'NAME' => $entry['name'],
        'CATALOG_PREFIX' => $entry['catalog_prefix'],
        'MODE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($entry['complexity_mode'])),
        'RATE_MODE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($entry['rate_limit_mode'])),
        'CONCURRENCY_MODE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($entry['concurrency_mode'])),
    ]);
    $row->AddActions([
        ['ICON' => 'edit', 'TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_EDIT'), 'ACTION' => $list->ActionRedirect($editUrl)],
        ['ICON' => 'delete', 'TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_DELETE'), 'ACTION' => "if (confirm({$deleteConfirm})) { var form = document.getElementById('requestguard-profile-delete-form'); form.elements.profile.value = {$profileId}; form.submit(); }"],
    ]);
}
$list->AddAdminContextMenu([
    ['TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_CREATE'), 'LINK' => $baseUrl . '&edit=Y', 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_CREATE'), 'ICON' => 'btn_new'],
]);
?>
<form id="requestguard-profile-delete-form" method="post" action="<?= htmlspecialcharsbx($baseUrl) ?>" style="display:none">
    <?= bitrix_sessid_post() ?>
    <input type="hidden" name="requestguard_action" value="delete">
    <input type="hidden" name="profile" value="">
</form>
<tr>
    <td colspan="2">
        <?php $list->DisplayList(); ?>
    </td>
</tr>
