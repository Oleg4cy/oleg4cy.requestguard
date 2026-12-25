(function () {
    'use strict';

    var message = 'Слишком много фильтров. Уменьшите количество выбранных параметров.';
    var notified = typeof WeakSet === 'function' ? new WeakSet() : null;

    function showNotification() {
        if (!window.BX || !BX.UI || !BX.UI.Notification || !BX.UI.Notification.Center) {
            return;
        }

        var content = document.createElement('span');
        content.textContent = message;
        BX.UI.Notification.Center.notify({
            id: 'oleg4cy-requestguard-complexity-limit',
            content: content,
            autoHide: true,
            position: 'top-right'
        });
    }

    function isRequestGuardError(xhr) {
        if (!xhr || xhr.status !== 400 || typeof xhr.getResponseHeader !== 'function') {
            return false;
        }
        return xhr.getResponseHeader('X-RequestGuard-Error') === 'complexity_limit_exceeded';
    }

    function notifyOnce(xhr) {
        if (!isRequestGuardError(xhr) || (notified && notified.has(xhr))) {
            return;
        }
        if (notified) {
            notified.add(xhr);
        }
        showNotification();
    }

    if (window.BX && typeof BX.addCustomEvent === 'function') {
        BX.addCustomEvent('onAjaxFailure', function (failureType, status, config) {
            // Installed Bitrix core calls this with (failureType, xhr.status, config).
            notifyOnce(config && config.xhr);
        });
    }

    if (window.jQuery && typeof window.jQuery === 'function') {
        window.jQuery(document).on('ajaxError.oleg4cyRequestGuard', function (event, jqXHR) {
            // jQuery's ajaxError arguments are (event, jqXHR, settings, thrownError).
            notifyOnce(jqXHR);
        });
    }

    function notifyRenderedError() {
        if (document.querySelector('[data-requestguard-complexity-error]')) {
            showNotification();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', notifyRenderedError, { once: true });
    } else {
        notifyRenderedError();
    }
})();
