document.addEventListener('DOMContentLoaded', function () {
    var filter = document.querySelector('.staff-filter');

    if (filter) {
        var search = filter.querySelector('input[name="search"]');
        var timer;
        var cursorKey = 'staff-search-cursor';
        var savedCursor = window.sessionStorage.getItem(cursorKey);

        if (savedCursor !== null && search) {
            window.sessionStorage.removeItem(cursorKey);
            search.focus();
            var cursorPosition = Math.min(Number(savedCursor) || 0, search.value.length);
            search.setSelectionRange(cursorPosition, cursorPosition);
        }

        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    window.sessionStorage.setItem(cursorKey, String(search.selectionStart));
                    filter.requestSubmit();
                }, 450);
            });
        }

        filter.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () {
                window.clearTimeout(timer);
                window.sessionStorage.removeItem(cursorKey);
                filter.requestSubmit();
            });
        });

        filter.addEventListener('submit', function () {
            window.clearTimeout(timer);
        });
    }

    var addButton = document.getElementById('add-btn');
    var addModal = document.getElementById('staff-add-modal');
    var addForm = document.getElementById('staff-add-form');
    var editModal = document.getElementById('staff-edit-modal');
    var editForm = document.getElementById('staff-edit-form');
    if (!addButton || !addModal) return;

    function updateFieldError(input) {
        var value = input.value.trim();
        var message = '';

        if (input.name === 'tenDangNhap') {
            if (!value) message = 'Vui lòng nhập tên đăng nhập.';
            else if (value.length > 100) message = 'Tên đăng nhập không được vượt quá 100 ký tự.';
        } else if (input.name === 'matKhau') {
            if (input.value.length < 6) message = 'Mật khẩu phải có ít nhất 6 ký tự.';
            else if (input.value.length > 255) message = 'Mật khẩu không được vượt quá 255 ký tự.';
        } else if (input.name === 'CCCD') {
            if (!/^[0-9]{12}$/.test(value)) message = 'CCCD nhân viên phải gồm đúng 12 chữ số.';
        } else if (input.name === 'hoTen') {
            if (!value) message = 'Vui lòng nhập họ và tên.';
            else if (value.length > 255) message = 'Họ và tên không được vượt quá 255 ký tự.';
        } else if (input.name === 'sdt') {
            if (value && !/^[0-9]{10,11}$/.test(value)) {
                message = 'Số điện thoại phải gồm 10 đến 11 chữ số.';
            }
        } else if (input.name === 'email' && value && input.validity.typeMismatch) {
            message = 'Email không đúng định dạng.';
        }

        var error = document.getElementById(input.dataset.errorId);
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }

    function bindFieldValidation(form) {
        if (!form) return;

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
    }

    function clearForm(form) {
        if (!form) return;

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

    function closeModal(modal, form, trigger) {
        modal.hidden = true;
        clearForm(form);
        if (trigger) trigger.focus();
    }

    bindFieldValidation(addForm);
    bindFieldValidation(editForm);

    addButton.addEventListener('click', function () {
        clearForm(addForm);
        addModal.hidden = false;
        var firstInput = addModal.querySelector('input[name="tenDangNhap"]');
        if (firstInput) firstInput.focus();
    });

    addModal.querySelectorAll('.staff-modal-close').forEach(function (button) {
        button.addEventListener('click', function () {
            closeModal(addModal, addForm, addButton);
        });
    });

    var editTrigger = null;
    document.querySelectorAll('[data-staff-edit]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!editModal || !editForm) return;

            clearForm(editForm);
            editForm.querySelector('[name="CCCD"]').value = button.dataset.cccd || '';
            editForm.querySelector('[name="hoTen"]').value = button.dataset.fullName || '';
            editForm.querySelector('[name="sdt"]').value = button.dataset.phone || '';
            editForm.querySelector('[name="email"]').value = button.dataset.email || '';
            editForm.querySelector('[name="vaiTro"]').value = button.dataset.role === '1' ? '1' : '0';
            editTrigger = button;
            editModal.hidden = false;
            editForm.querySelector('[name="hoTen"]').focus();
        });
    });

    if (editModal) {
        editModal.querySelectorAll('.staff-modal-close').forEach(function (button) {
            button.addEventListener('click', function () {
                closeModal(editModal, editForm, editTrigger);
            });
        });
    }

    function closeOpenModal() {
        if (!addModal.hidden) {
            closeModal(addModal, addForm, addButton);
        } else if (editModal && !editModal.hidden) {
            closeModal(editModal, editForm, editTrigger);
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeOpenModal();
    });
});
