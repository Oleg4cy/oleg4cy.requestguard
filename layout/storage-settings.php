<?php

use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Settings;
use Oleg4cy\RequestGuard\Storage\StorageFactory;

$resolvedStorage = Settings::getResolvedStorage();
?>
<tr>
    <td colspan="2">
        <?php CAdminMessage::ShowMessage(['MESSAGE' => Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_GENERAL_DESCRIPTION'), 'TYPE' => 'OK']); ?>
        <?php if ($storage['storage_driver'] === 'auto') : ?>
            <?php if ($resolvedStorage === []) : ?>
                <div><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_UNINITIALIZED')) ?></div>
            <?php else : ?>
                <div><?= htmlspecialcharsbx(sprintf(
                    Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_RESOLVED_DRIVER'),
                    Loc::getMessage($resolvedStorage['storage_resolved_driver'] === 'redis'
                        ? 'OLEG4CY_REQUESTGUARD_STORAGE_DRIVER_REDIS'
                        : 'OLEG4CY_REQUESTGUARD_STORAGE_DRIVER_FILESYSTEM')
                )) ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <form method="post" action="<?= htmlspecialcharsbx($storageTabUrl) ?>">
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="requestguard_action" value="save_storage">
            <input type="hidden" name="requestguard_main_tabs_active_tab" value="storage">
            <table class="adm-detail-content-table edit-table">
                <?php foreach (Settings::STORAGE_DEFAULTS as $field => $_) : ?>
                    <tr data-storage-field="<?= htmlspecialcharsbx($field) ?>">
                        <td width="40%"><label for="<?= htmlspecialcharsbx($field) ?>"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_FIELD_' . strtoupper($field))) ?></label></td>
                        <td>
                            <?php if ($field === 'storage_driver') : ?>
                                <select id="storage_driver" name="storage_driver">
                                    <?php foreach (Settings::STORAGE_DRIVERS as $driver) : ?>
                                        <option value="<?= htmlspecialcharsbx($driver) ?>" data-description="<?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_DESCRIPTION_' . strtoupper($driver))) ?>"<?= $storage[$field] === $driver ? ' selected' : '' ?>><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_DRIVER_' . strtoupper($driver))) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="storage_driver_description"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_DESCRIPTION_' . strtoupper($storage[$field]))) ?></div>
                            <?php elseif ($field === 'redis_password') : ?>
                                <input type="password" id="redis_password" name="redis_password" value="" autocomplete="new-password" class="adm-input">
                                <label><input type="checkbox" id="clear_redis_password" name="clear_redis_password" value="Y"> <?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_CLEAR_PASSWORD')) ?></label>
                                <?php if (!empty($bitrixRedisConfig['redis_password'])) : ?>
                                    <label><input type="checkbox" id="use_bitrix_redis_password" name="use_bitrix_redis_password" value="Y"> <?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_USE_BITRIX_PASSWORD')) ?></label>
                                <?php endif; ?>
                            <?php else : ?>
                                <input type="text" id="<?= htmlspecialcharsbx($field) ?>" name="<?= htmlspecialcharsbx($field) ?>" value="<?= htmlspecialcharsbx((string) $storage[$field]) ?>" class="adm-input">
                            <?php endif; ?>
                            <?php if ($field === 'storage_directory') : ?>
                                <div class="adm-input-help">
                                    <?= htmlspecialcharsbx(Loc::getMessage(
                                        'OLEG4CY_REQUESTGUARD_STORAGE_DIRECTORY_HINT',
                                        ['#DIRECTORY#' => StorageFactory::getDefaultDirectory()]
                                    )) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <div id="bitrix_redis_config_autofill"<?= $storage['storage_driver'] === 'redis' ? '' : ' hidden' ?>>
                <button type="button" id="use_bitrix_redis_config" class="adm-btn"<?= $bitrixRedisConfig === null ? ' disabled' : '' ?><?php if ($bitrixRedisConfig !== null) : ?> data-redis_host="<?= htmlspecialcharsbx($bitrixRedisConfig['redis_host']) ?>" data-redis_port="<?= htmlspecialcharsbx($bitrixRedisConfig['redis_port']) ?>" data-redis_database="<?= htmlspecialcharsbx($bitrixRedisConfig['redis_database']) ?>"<?php endif; ?>><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_USE_BITRIX_CONFIG')) ?></button>
                <?php if ($bitrixRedisConfig === null) : ?>
                    <div class="requestguard-redis-config-warning">
                        <?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_STORAGE_BITRIX_REDIS_NOT_FOUND')) ?>
                    </div>
                <?php endif; ?>
            </div>
            <input type="submit" class="adm-btn-save" value="<?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_SAVE')) ?>">
        </form>
    </td>
</tr>
