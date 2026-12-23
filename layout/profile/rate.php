<?php

use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Settings;

?>
<tr><td colspan="2"><div class="requestguard-profile-description"><?php CAdminMessage::ShowMessage(['MESSAGE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_RATE_DESCRIPTION'), 'TYPE' => 'OK']); ?></div></td></tr>
<?php foreach (['rate_limit_mode', 'rate_limit_per_client', 'rate_limit_per_profile', 'rate_limit_interval'] as $field) : ?>
    <tr>
        <td width="40%"><label for="<?= htmlspecialcharsbx($field) ?>"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_' . strtoupper($field))) ?></label> <span class="requestguard-field-hint"><?php ShowJSHint(Loc::getMessage('OLEG4CY_REQUESTGUARD_HINT_' . strtoupper($field === 'rate_limit_mode' ? 'mode' : $field))); ?></span></td>
        <td>
            <?php if ($field === 'rate_limit_mode') : ?>
                <select id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>">
                    <?php foreach (Settings::MODES as $mode) : ?>
                        <option value="<?= htmlspecialcharsbx($mode) ?>"<?= ($profile[$field] ?? '') === $mode ? ' selected' : '' ?>><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($mode))) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else : ?>
                <input type="number" min="<?= $field === 'rate_limit_interval' ? '1' : '0' ?>" id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>" value="<?= htmlspecialcharsbx((string) ($profile[$field] ?? '')) ?>" class="adm-input">
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
