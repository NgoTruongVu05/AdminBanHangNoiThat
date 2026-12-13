(() => {
    const formBackdrop = document.querySelector('[data-form-backdrop]');
    if (!formBackdrop) return;

    const form = formBackdrop.querySelector('[data-catalog-form]');
    const formTitle = formBackdrop.querySelector('[data-form-title]');
    const formAction = form.querySelector('[data-form-action]');
    const formId = form.querySelector('[data-form-id]');
    const actionForm = document.querySelector('[data-confirmed-action-form]');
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
    const woodSelect = form.querySelector('[name="ID_maGo"]');
    const supplierSelect = form.querySelector('[name="ID_nhaCungCap"]');
    const allCategoryOptions = Array.from(categorySelect.options).map(option => option.cloneNode(true));
    const allStyleOptions = Array.from(styleSelect.options).map(option => option.cloneNode(true));
    const allWoodOptions = Array.from(woodSelect.options).map(option => option.cloneNode(true));
    const allSupplierOptions = Array.from(supplierSelect.options).map(option => option.cloneNode(true));
    let formMode = 'add';
    let editingCategoryId = '';
    let editingStyleId = '';
    let editingWoodId = '';
    let editingSupplierId = '';
    let pendingAction = null;

    function showNotice(message, type) {
        noticeModal.className = `alert-modal alert-${type}`;
        const icons = { success: 'check_circle', error: 'error', warning: 'warning', info: 'info' };
        noticeIcon.textContent = icons[type] || icons.info;
        noticeMessage.textContent = message;
        noticeBackdrop.hidden = false;
        noticeClose.focus();
    }

    function filterOptions(select, options, selectedValue, keepLockedValue) {
        const availableOptions = options.filter(option =>
            !option.value
            || option.dataset.status !== '0'
            || option.value === keepLockedValue
        );

        select.replaceChildren(...availableOptions.map(option => option.cloneNode(true)));
        select.value = availableOptions.some(option => option.value === selectedValue)
            ? selectedValue
            : '';
    }

    function filterStyles(selectedValue) {
        const categoryId = categorySelect.value;
        const availableOptions = allStyleOptions.filter(option => {
            if (!option.value) return true;
            if (!categoryId || option.dataset.categoryId !== categoryId) return false;

            const isLocked = option.dataset.status === '0';
            const isCurrentEditingStyle = formMode === 'edit'
                && option.value === editingStyleId;
            const category = allCategoryOptions.find(item => item.value === categoryId);
            const categoryIsActive = category?.dataset.status !== '0';
            return (categoryIsActive && !isLocked) || isCurrentEditingStyle;
        });

        styleSelect.replaceChildren(...availableOptions.map(option => option.cloneNode(true)));
        styleSelect.value = availableOptions.some(option => option.value === selectedValue)
            ? selectedValue
            : '';
    }

    function openForm(mode, row) {
        categorySelect.replaceChildren(...allCategoryOptions.map(option => option.cloneNode(true)));
        styleSelect.replaceChildren(...allStyleOptions.map(option => option.cloneNode(true)));
        woodSelect.replaceChildren(...allWoodOptions.map(option => option.cloneNode(true)));
        supplierSelect.replaceChildren(...allSupplierOptions.map(option => option.cloneNode(true)));
        form.reset();
        formMode = mode;
        editingCategoryId = '';
        editingStyleId = '';
        editingWoodId = '';
        editingSupplierId = '';
        formAction.value = mode === 'edit' ? 'update' : 'create';
        formId.value = row?.dataset.recordId || '';
        formTitle.textContent = mode === 'edit'
            ? formBackdrop.dataset.editTitle
            : formBackdrop.dataset.addTitle;

        let selectedStyleId = '';
        if (row) {
            form.querySelectorAll('[data-edit-field]').forEach(field => {
                if (field === styleSelect) {
                    selectedStyleId = row.dataset[field.dataset.editField] || '';
                    return;
                }
                field.value = row.dataset[field.dataset.editField] || '';
            });
        }

        editingCategoryId = mode === 'edit' ? categorySelect.value : '';
        editingStyleId = mode === 'edit' ? selectedStyleId : '';
        editingWoodId = mode === 'edit' ? woodSelect.value : '';
        editingSupplierId = mode === 'edit' ? supplierSelect.value : '';
        filterOptions(
            categorySelect,
            allCategoryOptions,
            categorySelect.value,
            editingCategoryId
        );
        filterOptions(
            woodSelect,
            allWoodOptions,
            woodSelect.value,
            editingWoodId
        );
        filterOptions(
            supplierSelect,
            allSupplierOptions,
            supplierSelect.value,
            editingSupplierId
        );
        filterStyles(selectedStyleId);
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
        pendingAction = { action, entity, isLocked, id: row.dataset.recordId };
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
        const { action, isLocked, id } = pendingAction;
        pendingAction = null;
        confirmBackdrop.hidden = true;
        actionForm.querySelector('[data-action-value]').value = action === 'delete' ? 'delete' : 'toggle';
        actionForm.querySelector('[data-action-id]').value = id;
        actionForm.querySelector('[data-action-status]').value = isLocked ? '1' : '0';
        actionForm.submit();
    });

    noticeClose.addEventListener('click', () => {
        noticeBackdrop.hidden = true;
    });
    noticeBackdrop.addEventListener('click', event => {
        if (event.target === noticeBackdrop) noticeBackdrop.hidden = true;
    });

    const catalogFlash = document.querySelector('[data-catalog-flash]');
    if (catalogFlash) {
        showNotice(catalogFlash.dataset.noticeMessage, catalogFlash.dataset.noticeType);
    }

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
