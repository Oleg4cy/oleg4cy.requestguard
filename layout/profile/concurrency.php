<?php

use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Settings;

?>
<tr><td colspan="2"><div class="requestguard-profile-description"><?php CAdminMessage::ShowMessage(['MESSAGE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_CONCURRENCY_DESCRIPTION'), 'TYPE' => 'OK']); ?></div></td></tr>
<?php foreach (['concurrency_mode', 'concurrency_limit_per_client', 'concurrency_limit_per_profile', 'concurrency_ttl'] as $field) : ?>
    <tr>
        <td width="40%"><label for="<?= htmlspecialcharsbx($field) ?>"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_FIELD_' . strtoupper($field))) ?></label> <span class="requestguard-field-hint"><?php ShowJSHint(Loc::getMessage('OLEG4CY_REQUESTGUARD_HINT_' . strtoupper($field === 'concurrency_mode' ? 'mode' : $field))); ?></span></td>
        <td>
            <?php if ($field === 'concurrency_mode') : ?>
                <select id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>">
                    <?php foreach (Settings::MODES as $mode) : ?>
                        <option value="<?= htmlspecialcharsbx($mode) ?>"<?= ($profile[$field] ?? '') === $mode ? ' selected' : '' ?>><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_MODE_' . strtoupper($mode))) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else : ?>
                <input type="number" min="<?= $field === 'concurrency_ttl' ? '1' : '0' ?>" id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>" value="<?= htmlspecialcharsbx((string) ($profile[$field] ?? '')) ?>" class="adm-input">
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
