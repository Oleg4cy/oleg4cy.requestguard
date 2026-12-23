<?php

use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Settings;

?>
<tr><td colspan="2"><div class="requestguard-profile-description"><?php CAdminMessage::ShowMessage(['MESSAGE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_COMPLEXITY_DESCRIPTION'), 'TYPE' => 'OK']); ?></div></td></tr>
<?php foreach (['complexity_mode', 'filter_segment', 'apply_segment', 'max_properties', 'max_values'] as $field) : ?>
    <tr>
        <td width="40%"><label for="<?= htmlspecialcharsbx($field) ?>"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_' . strtoupper($field))) ?></label> <span class="requestguard-field-hint"><?php ShowJSHint(Loc::getMessage('OLEG4CY_REQUESTGUARD_HINT_' . strtoupper($field === 'complexity_mode' ? 'mode' : $field))); ?></span></td>
        <td>
            <?php if ($field === 'complexity_mode') : ?>
                <select id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>">
                    <?php foreach (Settings::MODES as $mode) : ?>
                        <option value="<?= htmlspecialcharsbx($mode) ?>"<?= ($profile[$field] ?? '') === $mode ? ' selected' : '' ?>><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($mode))) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else : ?>
                <input type="<?= str_starts_with($field, 'max_') ? 'number' : 'text' ?>" id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>" value="<?= htmlspecialcharsbx((string) ($profile[$field] ?? '')) ?>" class="adm-input">
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
