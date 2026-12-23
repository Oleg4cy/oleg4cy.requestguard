<?php

use Bitrix\Main\Localization\Loc;

?>
<tr>
    <td width="40%"><label for="name"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_PROFILE_NAME')) ?></label> <span class="requestguard-field-hint"><?php ShowJSHint(Loc::getMessage('OLEG4CY_REQUESTGUARD_HINT_NAME')); ?></span></td>
    <td><input type="text" id="name" name="name" value="<?= htmlspecialcharsbx((string) ($profile['name'] ?? '')) ?>" class="adm-input"></td>
</tr>
<tr>
    <td><label for="catalog_prefix"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_CATALOG_PREFIX')) ?></label> <span class="requestguard-field-hint"><?php ShowJSHint(Loc::getMessage('OLEG4CY_REQUESTGUARD_HINT_CATALOG_PREFIX')); ?></span></td>
    <td><input type="text" id="catalog_prefix" name="catalog_prefix" value="<?= htmlspecialcharsbx((string) ($profile['catalog_prefix'] ?? '')) ?>" class="adm-input"></td>
</tr>
