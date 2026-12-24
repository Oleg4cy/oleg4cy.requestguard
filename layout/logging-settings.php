<?php

use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Logger;
?>
<tr>
    <td colspan="2">
        <?php CAdminMessage::ShowMessage(['MESSAGE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_DESCRIPTION'), 'TYPE' => 'OK']); ?>
        <form method="post" action="<?= htmlspecialcharsbx($loggingTabUrl) ?>">
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="requestguard_action" value="save_logging">
            <input type="hidden" name="requestguard_main_tabs_active_tab" value="logging">
            <table class="adm-detail-content-table edit-table">
                <tr>
                    <td width="40%"><label for="logging_enabled"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_ENABLE')) ?></label></td>
                    <td><input type="checkbox" id="logging_enabled" name="logging_enabled" value="Y"<?= $logging['logging_enabled'] === 'Y' ? ' checked' : '' ?>></td>
                </tr>
                <tr>
                    <td><label for="logging_directory"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_DIRECTORY')) ?></label></td>
                    <td>
                        <input type="text" id="logging_directory" name="logging_directory" value="<?= htmlspecialcharsbx((string) $logging['logging_directory']) ?>" class="adm-input">
                        <div class="adm-input-help"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_DIRECTORY_HINT', ['#DIRECTORY#' => Logger::getDefaultDirectoryRelativeToDocumentRoot()])) ?></div>
                    </td>
                </tr>
                <tr>
                    <td><label for="logging_retention_days"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_RETENTION')) ?></label></td>
                    <td>
                        <input type="number" min="1" step="1" id="logging_retention_days" name="logging_retention_days" value="<?= htmlspecialcharsbx((string) $logging['logging_retention_days']) ?>" class="adm-input">
                        <div class="adm-input-help"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGGING_RETENTION_HINT')) ?></div>
                    </td>
                </tr>
            </table>
            <input type="submit" class="adm-btn-save" value="<?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_SAVE')) ?>">
        </form>
    </td>
</tr>
