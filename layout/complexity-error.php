<?php

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(dirname(__DIR__) . '/lib/Guard.php');
$message = (string) Loc::getMessage('OLEG4CY_REQUESTGUARD_COMPLEXITY_LIMIT_EXCEEDED');
?>
<main class="requestguard-complexity-error" role="alert" data-requestguard-complexity-error>
    <p><?= nl2br(htmlspecialcharsbx($message), false) ?></p>
</main>
