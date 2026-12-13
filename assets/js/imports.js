document.addEventListener('DOMContentLoaded', function () {
    var importsScrollStorageKey = 'imports-selection-scroll';
    try {
        var savedImportsScroll = JSON.parse(window.sessionStorage.getItem(importsScrollStorageKey));
        window.sessionStorage.removeItem(importsScrollStorageKey);
        if (savedImportsScroll && savedImportsScroll.url === window.location.href) {
            window.requestAnimationFrame(function () {
                var list = document.querySelector('.imports-layout .master-table-wrap');
                if (list) list.scrollTop = savedImportsScroll.top;
            });
        }
    } catch (error) {
        // Keep the page usable when browser storage is unavailable.
    }

    function saveImportsScroll(targetUrl) {
        try {
            var list = document.querySelector('.imports-layout .master-table-wrap');
            window.sessionStorage.setItem(importsScrollStorageKey, JSON.stringify({
                url: new URL(targetUrl, window.location.href).href,
                top: list ? list.scrollTop : 0
            }));
        } catch (error) {
            // Row navigation should still work when browser storage is unavailable.
        }
    }

    var excelFileInput = document.querySelector('.imports-excel-upload input[type="file"]');
    if (excelFileInput) {
        var excelFileName = document.querySelector('[data-excel-file-name]');
        excelFileInput.addEventListener('change', function () {
            excelFileName.textContent = excelFileInput.files.length
                ? excelFileInput.files[0].name
                : 'Chọn tệp .xlsx';
        });
    }

    var filter = document.querySelector('.inventory-filter');
    if (filter) {
        var searchInput = filter.querySelector('input[name="search"]');
        var searchTimer = null;
        var cursorStorageKey = 'imports-search-cursor';
        var savedCursor = window.sessionStorage.getItem(cursorStorageKey);

        if (savedCursor !== null && searchInput) {
            window.sessionStorage.removeItem(cursorStorageKey);
            searchInput.focus();
            var cursorPosition = Math.min(parseInt(savedCursor, 10) || 0, searchInput.value.length);
            searchInput.setSelectionRange(cursorPosition, cursorPosition);
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(function () {
                    window.sessionStorage.setItem(cursorStorageKey, String(searchInput.selectionStart));
                    filter.requestSubmit();
                }, 450);
            });
        }

        filter.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () {
                window.clearTimeout(searchTimer);
                filter.requestSubmit();
            });
        });
        filter.addEventListener('submit', function () {
            window.clearTimeout(searchTimer);
        });
    }

    var importsBody = document.getElementById('imports-body');
    if (importsBody) {
        importsBody.addEventListener('click', function (event) {
            var receiptLink = event.target.closest('a.backend-receipt-link');
            if (receiptLink) {
                saveImportsScroll(receiptLink.href);
                return;
            }
            if (event.target.closest('a, button, form')) return;
            var row = event.target.closest('tr[data-import-url]');
            if (row) {
                saveImportsScroll(row.dataset.importUrl);
                window.location.href = row.dataset.importUrl;
            }
        });

        importsBody.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            var row = event.target.closest('tr[data-import-url]');
            if (!row) return;
            event.preventDefault();
            saveImportsScroll(row.dataset.importUrl);
            window.location.href = row.dataset.importUrl;
        });
    }

    var container = document.getElementById('import-items');
    var template = document.getElementById('import-item-template');
    var addButton = document.getElementById('add-import-item');
    if (!container || !template || !addButton) return;

    var supplierSelect = document.querySelector('#import-form select[name="ID_nhaCungCap"]');
    var productOptions = Array.from(template.content.querySelectorAll('option[data-supplier-id]'))
        .map(function (option) { return option.cloneNode(true); });

    function filterProducts(select) {
        var supplierId = supplierSelect ? supplierSelect.value : '';
        var selectedValue = select.value;
        select.disabled = !supplierId;
        var availableOptions = productOptions.filter(function (option) {
            return !option.value || (supplierId && option.dataset.supplierId === supplierId);
        });
        select.replaceChildren(...availableOptions.map(function (option) {
            return option.cloneNode(true);
        }));
        select.value = availableOptions.some(function (option) {
            return option.value === selectedValue;
        }) ? selectedValue : '';
    }

    container.querySelectorAll('select[name="product_id[]"]').forEach(filterProducts);
    if (supplierSelect) {
        supplierSelect.addEventListener('change', function () {
            container.querySelectorAll('select[name="product_id[]"]').forEach(filterProducts);
        });
    }

    addButton.addEventListener('click', function () {
        container.appendChild(template.content.cloneNode(true));
        filterProducts(container.lastElementChild.querySelector('select[name="product_id[]"]'));
    });

    container.addEventListener('click', function (event) {
        var removeButton = event.target.closest('[data-remove-item]');
        if (!removeButton) return;
        var rows = container.querySelectorAll('.backend-import-row');
        if (rows.length <= 1) {
            rows[0].querySelectorAll('input').forEach(function (input) {
                input.value = '';
            });
            rows[0].querySelector('select').value = '';
            return;
        }
        removeButton.closest('.backend-import-row').remove();
    });

});
