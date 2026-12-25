<tr>
    <td colspan="2">
<?php

use Bitrix\Main\Localization\Loc;
use Oleg4cy\RequestGuard\Log\Repository;

$before = filter_var($_GET['log_before'] ?? null, FILTER_VALIDATE_INT);
$beforeId = $before !== false && $before > 0 ? $before : null;
try {
    if (!Repository::tableExists()) {
        echo '<div class="adm-info-message">' . htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_TABLE_MISSING')) . '</div>';
    } else {
        $records = (new Repository())->getPage($beforeId, 51);
        if ($records === []) {
            echo '<div class="adm-info-message">' . htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_EMPTY')) . '</div>';
        } else {
            $hasOlder = count($records) > 50;
            $records = array_slice($records, 0, 50);
            $labels = [
                'rate_limit_exceeded' => 'OLEG4CY_REQUESTGUARD_EVENT_RATE_EXCEEDED',
                'concurrency_limit_exceeded' => 'OLEG4CY_REQUESTGUARD_EVENT_CONCURRENCY_EXCEEDED',
                'complexity_limit_exceeded' => 'OLEG4CY_REQUESTGUARD_EVENT_COMPLEXITY_EXCEEDED',
                'configuration_error' => 'OLEG4CY_REQUESTGUARD_EVENT_ERROR',
                'storage_error' => 'OLEG4CY_REQUESTGUARD_EVENT_ERROR',
                'error' => 'OLEG4CY_REQUESTGUARD_EVENT_ERROR',
            ];
            ?>
            <table class="adm-list-table">
                <thead><tr>
                    <th><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_DATE')) ?></th>
                    <th><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_PROFILE')) ?></th>
                    <th><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_EVENT')) ?></th>
                    <th><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_MODE')) ?></th>
                    <th><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_IP')) ?></th>
                    <th><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_URI')) ?></th>
                    <th><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_DETAILS')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($records as $record): ?>
                    <?php
                    $details = json_decode((string) $record['DETAILS'], true);
                    $mode = is_array($details) ? (string) ($details['mode'] ?? $details['limiter'] ?? '') : '';
                    $json = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
                    $event = (string) $record['EVENT'];
                    $date = (new DateTimeImmutable('@' . (int) $record['CREATED_AT']))
                        ->setTimezone(new DateTimeZone('Europe/Moscow'))->format('Y-m-d H:i:s');
                    ?>
                    <tr>
                        <td><?= htmlspecialcharsbx($date) ?> (<?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_MOSCOW')) ?>)</td>
                        <td><?= htmlspecialcharsbx((string) $record['PROFILE_NAME']) ?> (<?= htmlspecialcharsbx((string) $record['PROFILE_ID']) ?>)</td>
                        <td><?= htmlspecialcharsbx(Loc::getMessage($labels[$event] ?? '') ?: $event) ?> <small><?= htmlspecialcharsbx($event) ?></small></td>
                        <td><?= htmlspecialcharsbx($mode) ?></td>
                        <td><?= htmlspecialcharsbx((string) $record['IP']) ?></td>
                        <td class="requestguard-log-uri"><?= htmlspecialcharsbx((string) $record['URI']) ?></td>
                        <td><pre class="requestguard-log-details"><?= htmlspecialcharsbx(is_string($json) ? $json : '{}') ?></pre></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="adm-list-bottom">
                <?php if ($beforeId !== null): ?>
                    <a class="adm-btn" href="<?= htmlspecialcharsbx($baseUrl . '&requestguard_main_tabs_active_tab=logs') ?>"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_FIRST')) ?></a>
                <?php endif; ?>
                <?php if ($hasOlder): ?>
                    <?php $nextBefore = (int) end($records)['ID']; ?>
                    <a class="adm-btn" href="<?= htmlspecialcharsbx($baseUrl . '&requestguard_main_tabs_active_tab=logs&log_before=' . $nextBefore) ?>"><?= htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_OLDER')) ?></a>
                <?php endif; ?>
            </div>
            <?php
        }
    }
} catch (Throwable) {
    echo '<div class="adm-info-message">' . htmlspecialcharsbx(Loc::getMessage('OLEG4CY_REQUESTGUARD_LOGS_READ_ERROR')) . '</div>';
}
?>
    </td>
</tr>
