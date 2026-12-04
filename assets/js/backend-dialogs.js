(function () {
    var notificationQueue = [];
    var notificationOpen = false;

    function showNextNotification() {
        if (notificationOpen || notificationQueue.length === 0) return;

        notificationOpen = true;
        var notification = notificationQueue.shift();
        var backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop backend-notification-backdrop';
        var modal = document.createElement('section');
        modal.className = 'modal backend-notification-modal';
        modal.dataset.type = notification.type;
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'backend-notification-message');

        var icon = document.createElement('span');
        icon.className = 'material-symbols-outlined backend-notification-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = notification.type === 'error'
            ? 'error'
            : notification.type === 'info' ? 'info' : 'check_circle';

        var message = document.createElement('p');
        message.className = 'backend-notification-message';
        message.id = 'backend-notification-message';
        message.textContent = notification.message;

        var closeButton = document.createElement('button');
        closeButton.className = 'backend-notification-close';
        closeButton.type = 'button';
        closeButton.textContent = 'Đóng';

        modal.append(icon, message, closeButton);
        backdrop.appendChild(modal);
        document.body.appendChild(backdrop);

        function closeNotification() {
            document.removeEventListener('keydown', onKeyDown);
            backdrop.remove();
            notificationOpen = false;
            window.setTimeout(showNextNotification, 0);
        }

        function onKeyDown(event) {
            if (event.key === 'Escape') closeNotification();
        }

        closeButton.addEventListener('click', closeNotification);
        document.addEventListener('keydown', onKeyDown);
        closeButton.focus();
    }

    window.showBackendNotification = function (message, type) {
        var text = String(message || '').trim();
        if (!text) return;

        notificationQueue.push({
            message: text,
            type: type === 'error' || type === 'info' ? type : 'success',
        });
        showNextNotification();
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.backend-modal-backdrop, .order-create-backdrop').forEach(function (backdrop) {
            var closeLink = backdrop.querySelector('.backend-modal-close, .staff-modal-close, .account-modal-close, #close-order-create');
            if (!closeLink) return;

            var startedOnBackdrop = false;
            backdrop.addEventListener('pointerdown', function (event) {
                startedOnBackdrop = event.target === backdrop && event.button === 0;
            });
            backdrop.addEventListener('click', function (event) {
                var shouldClose = startedOnBackdrop && event.target === backdrop;
                startedOnBackdrop = false;
                if (shouldClose) closeLink.click();
            });
        });

        document.querySelectorAll('.backend-notice:not([hidden])').forEach(function (notice) {
            window.showBackendNotification(
                notice.textContent,
                notice.classList.contains('backend-error') ? 'error' : 'success'
            );
            notice.remove();
        });
    });

    var openConfirmation = function (message) {
        return new Promise(function (resolve) {
            var backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop backend-confirm-backdrop';
            backdrop.innerHTML = [
                '<section class="modal backend-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="backend-confirm-title">',
                '<span class="material-symbols-outlined backend-confirm-icon" aria-hidden="true">help</span>',
                '<h2 id="backend-confirm-title">Xác nhận thao tác</h2>',
                '<p class="backend-confirm-message"></p>',
                '<div class="backend-form-actions">',
                '<button class="btn alt" type="button" data-confirm-cancel>Hủy</button>',
                '<button class="btn" type="button" data-confirm-accept>Đồng ý</button>',
                '</div></section>'
            ].join('');
            backdrop.querySelector('.backend-confirm-message').textContent = message;
            document.body.appendChild(backdrop);

            var finish = function (accepted) {
                document.removeEventListener('keydown', onKeyDown);
                backdrop.remove();
                resolve(accepted);
            };
            var onKeyDown = function (event) {
                if (event.key === 'Escape') finish(false);
            };
            backdrop.querySelector('[data-confirm-cancel]').addEventListener('click', function () {
                finish(false);
            });
            backdrop.querySelector('[data-confirm-accept]').addEventListener('click', function () {
                finish(true);
            });
            backdrop.addEventListener('click', function (event) {
                if (event.target === backdrop) finish(false);
            });
            document.addEventListener('keydown', onKeyDown);
            backdrop.querySelector('[data-confirm-accept]').focus();
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                openConfirmation(form.dataset.confirm).then(function (accepted) {
                    if (!accepted) return;
                    form.dataset.confirmed = 'true';
                    form.requestSubmit();
                });
            });
        });
    });
})();
