<?php

$MESS['OLEG4CY_REQUESTGUARD_FIELD_COMPLEXITY_MODE'] = 'Режим работы';
$MESS['OLEG4CY_REQUESTGUARD_FIELD_CATALOG_PREFIX'] = 'Префикс пути каталога';
$MESS['OLEG4CY_REQUESTGUARD_FIELD_FILTER_SEGMENT'] = 'Сегмент начала фильтра';
$MESS['OLEG4CY_REQUESTGUARD_FIELD_APPLY_SEGMENT'] = 'Завершающий сегмент фильтра';
$MESS['OLEG4CY_REQUESTGUARD_FIELD_MAX_PROPERTIES'] = 'Максимальное число свойств';
$MESS['OLEG4CY_REQUESTGUARD_FIELD_MAX_VALUES'] = 'Максимальное число значений';
$MESS['OLEG4CY_REQUESTGUARD_SESSION_EXPIRED'] = 'Срок действия сессии истёк. Обновите страницу и попробуйте снова.';
$MESS['OLEG4CY_REQUESTGUARD_SAVED'] = 'Настройки сохранены.';
$MESS['OLEG4CY_REQUESTGUARD_TAB'] = 'Защита запросов';
$MESS['OLEG4CY_REQUESTGUARD_TITLE'] = 'Сложность умного фильтра';
$MESS['OLEG4CY_REQUESTGUARD_CONFIGURATION_ERROR'] = 'Ошибка конфигурации модуля «Защита запросов». #ERROR#';
$MESS['OLEG4CY_REQUESTGUARD_SELECT_MODE'] = 'Выберите режим работы';
$MESS['OLEG4CY_REQUESTGUARD_INVALID_MODE'] = 'Выберите допустимый режим работы.';
$MESS['OLEG4CY_REQUESTGUARD_MODE_OFF'] = 'Выключено';
$MESS['OLEG4CY_REQUESTGUARD_MODE_MONITOR'] = 'Мониторинг';
$MESS['OLEG4CY_REQUESTGUARD_MODE_ENFORCE'] = 'Блокировка';
$MESS['OLEG4CY_REQUESTGUARD_SAVE'] = 'Сохранить';
$MESS['OLEG4CY_REQUESTGUARD_REQUIRED_CATALOG_PREFIX'] = 'Укажите допустимое значение поля «Префикс пути каталога».';
$MESS['OLEG4CY_REQUESTGUARD_REQUIRED_FILTER_SEGMENT'] = 'Укажите допустимое значение поля «Сегмент начала фильтра».';
$MESS['OLEG4CY_REQUESTGUARD_REQUIRED_APPLY_SEGMENT'] =
    'Укажите допустимое значение поля «Завершающий сегмент фильтра».';
$MESS['OLEG4CY_REQUESTGUARD_REQUIRED_MAX_PROPERTIES'] =
    'Укажите допустимое значение поля «Максимальное число свойств».';
$MESS['OLEG4CY_REQUESTGUARD_REQUIRED_MAX_VALUES'] = 'Укажите допустимое значение поля «Максимальное число значений».';
$MESS['OLEG4CY_REQUESTGUARD_INVALID_CATALOG_PREFIX'] = 'Префикс пути каталога должен быть абсолютным путём URL.';
$MESS['OLEG4CY_REQUESTGUARD_INVALID_FILTER_SEGMENT'] =
    'Сегмент начала фильтра должен состоять из одного сегмента пути URL.';
$MESS['OLEG4CY_REQUESTGUARD_INVALID_APPLY_SEGMENT'] =
    'Завершающий сегмент фильтра должен состоять из одного сегмента пути URL.';
$MESS['OLEG4CY_REQUESTGUARD_INVALID_MAX_PROPERTIES'] =
    'Максимальное число свойств должно быть положительным целым числом в диапазоне целых чисел PHP.';
$MESS['OLEG4CY_REQUESTGUARD_INVALID_MAX_VALUES'] =
    'Максимальное число значений должно быть положительным целым числом в диапазоне целых чисел PHP.';
$MESS['OLEG4CY_REQUESTGUARD_PROFILE_NAME'] = 'Название профиля';
$MESS['OLEG4CY_REQUESTGUARD_PROFILE_TAB'] = 'Параметры профиля';
$MESS['OLEG4CY_REQUESTGUARD_CREATE'] = 'Создать профиль';
$MESS['OLEG4CY_REQUESTGUARD_EDIT'] = 'Изменить';
$MESS['OLEG4CY_REQUESTGUARD_DELETE'] = 'Удалить';
$MESS['OLEG4CY_REQUESTGUARD_PROFILE_NOT_FOUND'] = 'Профиль не найден.';
$MESS['OLEG4CY_REQUESTGUARD_REQUIRED_NAME'] = 'Укажите название профиля.';
$MESS['OLEG4CY_REQUESTGUARD_DUPLICATE_PREFIX'] = 'Профиль с таким префиксом пути уже существует.';
$MESS['OLEG4CY_REQUESTGUARD_PROFILE_TOO_LARGE'] = 'Данные профиля превышают допустимый размер настройки Битрикс.';
$MESS['OLEG4CY_REQUESTGUARD_MAIN_PROFILES_TAB'] = 'Профили защиты';
$MESS['OLEG4CY_REQUESTGUARD_MAIN_STORAGE_TAB'] = 'Хранилище';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_FIELD_STORAGE_DRIVER'] = 'Драйвер хранилища';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_FIELD_STORAGE_DIRECTORY'] = 'Каталог файлового хранилища';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_FIELD_REDIS_HOST'] = 'Адрес Redis';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_FIELD_REDIS_PORT'] = 'Порт Redis';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_FIELD_REDIS_PASSWORD'] = 'Пароль Redis';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_FIELD_REDIS_DATABASE'] = 'Номер базы Redis';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_GENERAL_DESCRIPTION'] = 'Хранилище предназначено для сохранения счётчиков частоты запросов и учёта одновременно выполняемых запросов. Оно обеспечивает согласованную работу ограничителей между PHP-процессами.<br><br>Выбор драйвера определяет способ хранения этих данных, но не изменяет установленные ограничения. Проверка сложности запросов не использует хранилище.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_DESCRIPTION_AUTO'] = 'Хранилище автоматически определяется при сохранении настроек. Приоритет отдаётся Redis, настроенному в Битриксе.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_DESCRIPTION_FILESYSTEM'] = 'Данные ограничителей хранятся в файловой системе. Не требует установки дополнительных сервисов.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_DESCRIPTION_REDIS'] = 'Данные ограничителей хранятся в Redis. Требуется доступный сервер Redis и параметры подключения.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_DIRECTORY_HINT'] = 'Если каталог не указан, используется каталог по умолчанию: #DIRECTORY#.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_DRIVER_AUTO'] = 'Автоматически';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_DRIVER_FILESYSTEM'] = 'Файловое хранилище';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_DRIVER_REDIS'] = 'Redis';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_CLEAR_PASSWORD'] = 'Очистить сохранённый пароль';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_USE_BITRIX_CONFIG'] = 'Использовать настройки Битрикса';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_BITRIX_REDIS_NOT_FOUND'] = 'Настройки Redis в конфигурации Битрикса не обнаружены.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_USE_BITRIX_PASSWORD'] = 'Использовать пароль из настроек Битрикса';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_INVALID_DRIVER'] = 'Выберите допустимый драйвер хранилища.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_INVALID_VALUE'] = 'Проверьте значения настроек хранилища.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_INVALID_PORT'] = 'Порт Redis должен быть целым числом от 1 до 65535.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_INVALID_DATABASE'] = 'Номер базы Redis должен быть неотрицательным целым числом.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_REQUIRED_HOST'] = 'Укажите адрес Redis.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_RESOLVED_DRIVER'] = 'Используемое хранилище: %s';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_UNINITIALIZED'] = 'Хранилище ещё не инициализировано.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_REDIS_FAILURE'] = 'Не удалось подключиться к Redis и инициализировать хранилище.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_FILESYSTEM_FAILURE'] = 'Не удалось инициализировать файловое хранилище.';
$MESS['OLEG4CY_REQUESTGUARD_STORAGE_RESOLUTION_FAILURE'] = 'Не удалось определить и инициализировать хранилище.';
