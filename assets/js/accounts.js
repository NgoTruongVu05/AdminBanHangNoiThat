document.addEventListener('DOMContentLoaded', function () {
    var filter = document.getElementById('accounts-filter');
    if (filter) {
        var accountType = filter.querySelector('select[name="account_type"]');
        var status = filter.querySelector('select[name="status"]');
        var search = filter.querySelector('input[name="search"]');

        if (accountType) {
            accountType.addEventListener('change', function () {
                filter.requestSubmit();
            });
        }

        if (status) {
            status.addEventListener('change', function () {
                filter.requestSubmit();
            });
        }

        if (search) {
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    filter.requestSubmit();
                }
            });
        }
    }

    var modal = document.getElementById('account-edit-modal');
    var form = document.getElementById('account-edit-form');
    if (!modal || !form) return;

    function updateFieldError(input) {
        var value = input.value.trim();
        var message = '';

        if (input.name === 'tenDangNhap') {
            if (!value) message = 'Vui lòng nhập tên đăng nhập.';
            else if (value.length > 100) message = 'Tên đăng nhập không được vượt quá 100 ký tự.';
        } else if (input.name === 'matKhau' && input.value !== '') {
            var minimumLength = Number(input.dataset.minLength);
            if (input.value.length < minimumLength) {
                message = 'Mật khẩu mới phải có ít nhất ' + minimumLength + ' ký tự.';
            } else if (input.value.length > 255) {
                message = 'Mật khẩu mới không được vượt quá 255 ký tự.';
            }
        }

        var error = document.getElementById(input.dataset.errorId);
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }

    form.addEventListener('focusout', function (event) {
        var input = event.target;
        if (!input.matches('[data-error-id]')) return;

        input.dataset.touched = 'true';
        updateFieldError(input);
    });

    form.addEventListener('input', function (event) {
        var input = event.target;
        if (input.dataset.touched === 'true') updateFieldError(input);
    });

    form.addEventListener('submit', function (event) {
        var inputs = Array.prototype.slice.call(form.querySelectorAll('[data-error-id]'));
        var firstInvalid = null;

        inputs.forEach(function (input) {
            input.dataset.touched = 'true';
            updateFieldError(input);
            if (!firstInvalid && input.getAttribute('aria-invalid') === 'true') {
                firstInvalid = input;
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
        }
    });

    function clearForm() {
        form.reset();
        form.querySelectorAll('input').forEach(function (input) {
            if (input.name !== 'csrf_token' && input.name !== 'operation') {
                input.value = '';
            }
        });
        form.querySelectorAll('select').forEach(function (select) {
            select.selectedIndex = 0;
        });
        form.querySelectorAll('[data-error-id]').forEach(function (input) {
            delete input.dataset.touched;
            input.setAttribute('aria-invalid', 'false');
            var error = document.getElementById(input.dataset.errorId);
            if (error) {
                error.textContent = '';
                error.hidden = true;
            }
        });
    }

    var editTrigger = null;
    document.querySelectorAll('[data-account-edit]').forEach(function (button) {
        button.addEventListener('click', function () {
            clearForm();
            form.querySelector('[name="oldUsername"]').value = button.dataset.username || '';
            form.querySelector('[name="loaiTaiKhoan"]').value = button.dataset.accountType || '';
            form.querySelector('[name="tenDangNhap"]').value = button.dataset.username || '';
            var minimumPasswordLength = button.dataset.accountType === 'KHACHHANG' ? 8 : 6;
            var passwordInput = form.querySelector('[name="matKhau"]');
            passwordInput.minLength = minimumPasswordLength;
            passwordInput.dataset.minLength = String(minimumPasswordLength);
            document.getElementById('account-password-help').textContent =
                'Mật khẩu mới phải có ít nhất ' + minimumPasswordLength + ' ký tự.';
            editTrigger = button;
            modal.hidden = false;
            form.querySelector('[name="tenDangNhap"]').focus();
        });
    });

    function closeModal() {
        modal.hidden = true;
        clearForm();
        if (editTrigger) editTrigger.focus();
    }

    modal.querySelectorAll('.account-modal-close').forEach(function (button) {
        button.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) closeModal();
    });
});
