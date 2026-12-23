(function () {
    'use strict';

    function initStorageSettings() {
        const driver = document.getElementById('storage_driver');
        const description = document.getElementById('storage_driver_description');
        const bitrixConfigButton = document.getElementById('use_bitrix_redis_config');
        const bitrixConfigAutofill = document.getElementById('bitrix_redis_config_autofill');

        if (!driver || !description) {
            return;
        }

        function updateStorageFields() {
            const selectedOption = driver.options[driver.selectedIndex];
            const selectedDriver = driver.value;
            const rows = document.querySelectorAll('[data-storage-field]');

            description.textContent = selectedOption ? selectedOption.getAttribute('data-description') : '';

            rows.forEach(function (row) {
                const field = row.getAttribute('data-storage-field');
                const visible = field === 'storage_driver'
                    || (selectedDriver === 'filesystem' && field === 'storage_directory')
                    || (selectedDriver === 'redis' && field.indexOf('redis_') === 0);

                row.hidden = !visible;
            });
            if (bitrixConfigAutofill) {
                bitrixConfigAutofill.hidden = selectedDriver !== 'redis';
            }
        }

        if (bitrixConfigButton && !bitrixConfigButton.disabled) {
            bitrixConfigButton.addEventListener('click', function () {
                ['redis_host', 'redis_port', 'redis_database'].forEach(function (field) {
                    const input = document.getElementById(field);
                    if (input) {
                        input.value = bitrixConfigButton.getAttribute('data-' + field);
                    }
                });
            });
        }

        driver.addEventListener('change', updateStorageFields);
        updateStorageFields();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initStorageSettings);
    } else {
        initStorageSettings();
    }
}());
