<?php

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(dirname(__DIR__) . '/lib/Guard.php');
$title = (string) (Loc::getMessage('OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS_TITLE') ?: 'Слишком много запросов');
$description = (string) (Loc::getMessage('OLEG4CY_REQUESTGUARD_TOO_MANY_REQUESTS_DESCRIPTION') ?: 'Пожалуйста, попробуйте немного позже.');
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$embedded = !empty($GLOBALS['OLEG4CY_REQUESTGUARD_RENDERING_TEMPLATE']);
?>
<?php if (!$embedded): ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?></title>
<?php endif; ?>
<style>
    .requestguard-too-many-requests {
        width: min(100% - 48px, 560px);
        margin: 48px auto;
        text-align: center;
    }
    .requestguard-too-many-requests--standalone {
        min-height: 100vh;
        display: grid;
        align-content: center;
        margin-top: 0;
        margin-bottom: 0;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }
    .requestguard-too-many-requests .requestguard-too-many-requests__code {
        margin: 0 0 16px;
        color: #666;
        font-size: clamp(3rem, 12vw, 5rem);
        font-weight: 650;
        line-height: 1;
    }
    .requestguard-too-many-requests .requestguard-too-many-requests__title {
        margin: 0 0 12px;
        font-size: clamp(1.5rem, 5vw, 2rem);
        font-weight: 600;
    }
    .requestguard-too-many-requests .requestguard-too-many-requests__description {
        margin: 0;
        color: #555;
        font-size: 1rem;
        line-height: 1.6;
    }
</style>
<?php if (!$embedded): ?>
</head>
<body>
<?php endif; ?>
<main class="requestguard-too-many-requests<?= $embedded ? '' : ' requestguard-too-many-requests--standalone' ?>">
    <p class="requestguard-too-many-requests__code">429</p>
    <h1 class="requestguard-too-many-requests__title"><?= $escape($title) ?></h1>
    <p class="requestguard-too-many-requests__description"><?= $escape($description) ?></p>
</main>
<?php if (!$embedded): ?>
</body>
</html>
<?php endif; ?>
