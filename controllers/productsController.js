(() => {
    const formBackdrop = document.querySelector('[data-form-backdrop]');
    if (!formBackdrop) return;

    const form = formBackdrop.querySelector('[data-catalog-form]');
    const formTitle = formBackdrop.querySelector('[data-form-title]');
    const confirmBackdrop = document.querySelector('[data-confirm-backdrop]');
    const confirmMessage = confirmBackdrop.querySelector('[data-confirm-message]');
    const confirmCancel = confirmBackdrop.querySelector('[data-confirm-cancel]');
    const confirmOk = confirmBackdrop.querySelector('[data-confirm-ok]');
    const noticeBackdrop = document.querySelector('[data-notice-backdrop]');
    const noticeModal = noticeBackdrop.querySelector('[data-notice-modal]');
    const noticeIcon = noticeBackdrop.querySelector('[data-notice-icon]');
    const noticeMessage = noticeBackdrop.querySelector('[data-notice-message]');
    const noticeClose = noticeBackdrop.querySelector('[data-notice-close]');
    const categorySelect = form.querySelector('[name="ID_loaiSP"]');
    const styleSelect = form.querySelector('[name="ID_kieuDang"]');
    let pendingAction = null;

    function showNotice(message, type) {
        noticeModal.className = `alert-modal alert-${type}`;
        noticeIcon.textContent = type === 'warning' ? 'warning' : 'info';
        noticeMessage.textContent = message;
        noticeBackdrop.hidden = false;
        noticeClose.focus();
    }

    function filterStyles(selectedValue) {
        if (!categorySelect || !styleSelect) return;

        const categoryId = categorySelect.value;
        Array.from(styleSelect.options).forEach(option => {
            const matches = !option.value || (
                categoryId && option.dataset.categoryId === categoryId
            );
            option.hidden = !matches;
            option.disabled = !matches;
        });

        const selectedOption = styleSelect.selectedOptions[0];
        if (selectedValue && selectedOption && !selectedOption.disabled) {
            styleSelect.value = selectedValue;
        } else if (selectedOption && selectedOption.disabled) {
            styleSelect.value = '';
        }
    }

    function openForm(mode, row) {
        form.reset();
        formTitle.textContent = mode === 'edit'
            ? formBackdrop.dataset.editTitle
            : formBackdrop.dataset.addTitle;

        if (row) {
            form.querySelectorAll('[data-edit-field]').forEach(field => {
                field.value = row.dataset[field.dataset.editField] || '';
            });
        }

        filterStyles(styleSelect.value);
        formBackdrop.hidden = false;
        form.querySelector('input:not([type="file"]), select, textarea')?.focus();
    }

    function openConfirmation(action, row) {
        const entity = formBackdrop.dataset.entityLabel;
        const isLocked = row.dataset.locked === '1';

        if (action === 'delete' && row.dataset.canDelete !== '1') {
            showNotice(`Không thể xóa ${entity} này.`, 'warning');
            return;
        }

        confirmMessage.textContent = action === 'delete'
            ? `Bạn có chắc muốn xóa ${entity} này?`
            : `Bạn có chắc muốn ${isLocked ? 'mở khóa' : 'khóa'} ${entity} này?`;
        pendingAction = { action, entity, isLocked };
        confirmBackdrop.hidden = false;
        confirmOk.focus();
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-catalog-action]');
        if (!button) return;

        const action = button.dataset.catalogAction;
        if (action === 'add') {
            openForm('add');
            return;
        }

        const row = button.closest('tr');
        if (!row) return;

        if (action === 'edit') openForm('edit', row);
        else openConfirmation(action, row);
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        showNotice('Biểu mẫu chưa được kết nối thao tác lưu dữ liệu.', 'warning');
    });

    formBackdrop.querySelector('[data-form-cancel]').addEventListener('click', () => {
        formBackdrop.hidden = true;
    });
    formBackdrop.addEventListener('click', event => {
        if (event.target === formBackdrop) formBackdrop.hidden = true;
    });
    categorySelect.addEventListener('change', () => filterStyles(''));

    confirmCancel.addEventListener('click', () => {
        confirmBackdrop.hidden = true;
        pendingAction = null;
    });
    confirmBackdrop.addEventListener('click', event => {
        if (event.target === confirmBackdrop) {
            confirmBackdrop.hidden = true;
            pendingAction = null;
        }
    });
    confirmOk.addEventListener('click', () => {
        if (!pendingAction) return;
        const { action, entity, isLocked } = pendingAction;
        pendingAction = null;
        confirmBackdrop.hidden = true;
        const actionLabel = action === 'delete' ? 'xóa' : (isLocked ? 'mở khóa' : 'khóa');
        showNotice(`Đã xác nhận thao tác ${actionLabel} ${entity}, nhưng chưa kết nối cập nhật dữ liệu.`, 'info');
    });

    noticeClose.addEventListener('click', () => {
        noticeBackdrop.hidden = true;
    });
    noticeBackdrop.addEventListener('click', event => {
        if (event.target === noticeBackdrop) noticeBackdrop.hidden = true;
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (!noticeBackdrop.hidden) noticeBackdrop.hidden = true;
        else if (!confirmBackdrop.hidden) {
            confirmBackdrop.hidden = true;
            pendingAction = null;
        } else if (!formBackdrop.hidden) {
            formBackdrop.hidden = true;
        }
    });
})();
