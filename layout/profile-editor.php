<?php

use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Settings;

?>
    <?php foreach (['name', ...$fields] as $field) : ?>
        <tr>
            <td width="40%"><label for="<?= htmlspecialcharsbx($field) ?>"><?= htmlspecialcharsbx(Loc::getMessage($field === 'name' ? 'OLEG4CY_REQUESTGUARD_PROFILE_NAME' : 'OLEG4CY_REQUESTGUARD_FIELD_' . strtoupper($field))) ?></label></td>
            <td>
                <?php if ($field === 'complexity_mode') : ?>
                    <select id="complexity_mode" name="complexity_mode">
                        <?php foreach (Settings::MODES as $mode) : ?>
                            <option value="<?= htmlspecialcharsbx($mode) ?>"<?= $profile[$field] === $mode ? ' selected' : '' ?>><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($mode))) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else : ?>
                    <input type="text" id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>" value="<?= htmlspecialcharsbx((string) ($profile[$field] ?? '')) ?>" class="adm-input">
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
