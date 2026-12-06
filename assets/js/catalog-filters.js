(() => {
    const searchInput = document.querySelector('[data-catalog-search]');
    const searchField = document.querySelector('[data-search-field]');
    const statusFilter = document.querySelector('[data-status-filter]');
    const rows = Array.from(document.querySelectorAll('tbody tr[data-record-id]'));
    const emptyRow = document.querySelector('[data-filter-empty]');

    if (!searchInput || !searchField || !statusFilter) return;

    const page = new URLSearchParams(window.location.search).get('page') || 'products';
    const storageKey = `catalog-filters:${page}`;
    const savedSearch = window.sessionStorage.getItem(`${storageKey}:search`);
    const savedField = window.sessionStorage.getItem(`${storageKey}:field`);
    const savedStatus = window.sessionStorage.getItem(`${storageKey}:status`);

    if (savedSearch !== null) searchInput.value = savedSearch;
    if (Array.from(searchField.options).some(option => option.value === savedField)) {
        searchField.value = savedField;
    }
    if (Array.from(statusFilter.options).some(option => option.value === savedStatus)) {
        statusFilter.value = savedStatus;
    }

    function saveFilters() {
        window.sessionStorage.setItem(`${storageKey}:search`, searchInput.value);
        window.sessionStorage.setItem(`${storageKey}:field`, searchField.value);
        window.sessionStorage.setItem(`${storageKey}:status`, statusFilter.value);
    }

    function applyFilters() {
        const query = searchInput.value.trim().toLocaleLowerCase('vi');
        const field = searchField.value;
        const status = statusFilter.value;
        let visibleCount = 0;

        rows.forEach(row => {
            const fieldValue = (row.dataset[`search${field[0].toUpperCase()}${field.slice(1)}`] || '')
                .toLocaleLowerCase('vi');
            const matchesSearch = !query || fieldValue.includes(query);
            const matchesStatus = status === '' || row.dataset.locked === (status === '0' ? '1' : '0');
            const isVisible = matchesSearch && matchesStatus;

            row.hidden = !isVisible;
            if (isVisible) visibleCount += 1;
        });

        if (emptyRow && rows.length) emptyRow.hidden = visibleCount !== 0;
    }

    searchInput.addEventListener('input', () => {
        applyFilters();
        saveFilters();
    });
    searchField.addEventListener('change', () => {
        applyFilters();
        saveFilters();
    });
    statusFilter.addEventListener('change', () => {
        applyFilters();
        saveFilters();
    });
    applyFilters();
})();
