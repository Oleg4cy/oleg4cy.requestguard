<?php

use Bitrix\Main\Localization\Loc;

$list = new CAdminList('tbl_oleg4cy_requestguard_profiles');
$list->AddHeaders([
    ['id' => 'NAME', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_NAME'), 'default' => true],
    ['id' => 'CATALOG_PREFIX', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_CATALOG_PREFIX'), 'default' => true],
    ['id' => 'MODE', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_COMPLEXITY_MODE_COLUMN'), 'default' => true],
    ['id' => 'RATE_MODE', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_RATE_LIMIT_MODE'), 'default' => true],
    ['id' => 'CONCURRENCY_MODE', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_CONCURRENCY_MODE'), 'default' => true],
    ['id' => 'MAX_PROPERTIES', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_MAX_PROPERTIES'), 'default' => true],
    ['id' => 'MAX_VALUES', 'content' => Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_MAX_VALUES'), 'default' => true],
]);
foreach ($profiles as $entry) {
    $editUrl = $baseUrl . '&profile=' . urlencode($entry['id']);
    $row = $list->AddRow($entry['id'], [
        'NAME' => $entry['name'],
        'CATALOG_PREFIX' => $entry['catalog_prefix'],
        'MODE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($entry['complexity_mode'])),
        'RATE_MODE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($entry['rate_limit_mode'])),
        'CONCURRENCY_MODE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($entry['concurrency_mode'])),
        'MAX_PROPERTIES' => $entry['max_properties'],
        'MAX_VALUES' => $entry['max_values'],
    ]);
    $row->AddActions([
        ['ICON' => 'edit', 'TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_EDIT'), 'ACTION' => $list->ActionRedirect($editUrl)],
        ['ICON' => 'delete', 'TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_DELETE'), 'ACTION' => $list->ActionRedirect($editUrl)],
    ]);
}
$list->AddAdminContextMenu([
    ['TEXT' => Loc::getMessage('OLEG4CY_REQUESTGUARD_CREATE'), 'LINK' => $baseUrl . '&edit=Y', 'TITLE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_CREATE'), 'ICON' => 'btn_new'],
]);
?>
<tr>
    <td colspan="2">
        <?php $list->DisplayList(); ?>
    </td>
</tr>
