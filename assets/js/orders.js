(function () {
    var filterForm = document.getElementById('orders-filter-form');
    if (!filterForm) return;

    var clearAdvanced = document.getElementById('clear-order-advanced');
    if (clearAdvanced) {
        clearAdvanced.addEventListener('click', function () {
            [
                'order-customer-search',
                'order-employee-search',
                'order-date-from',
                'order-date-to',
                'order-amount-min',
                'order-amount-max'
            ].forEach(function (id) {
                var input = document.getElementById(id);
                if (input) input.value = '';
            });
            var promotion = document.getElementById('order-promotion-filter');
            if (promotion) promotion.value = '';
            filterForm.requestSubmit();
        });
    }

    const scrollStorageKey = 'orders-list-scroll';
    const orderListSelector = '.orders-layout .master-table-wrap';
    try {
        const savedScroll = JSON.parse(window.sessionStorage.getItem(scrollStorageKey));
        window.sessionStorage.removeItem(scrollStorageKey);
        if (savedScroll?.url === window.location.href) {
            document.querySelector(orderListSelector).scrollTop = savedScroll.top;
        }
    } catch {
        // Storage may be unavailable in the browser.
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey
            || event.shiftKey || event.altKey || !event.target.closest('#orders-body')) return;

        const link = event.target.closest('.order-select-link');
        if (link) {
            if (link.href === window.location.href) return;
            const list = link.closest(orderListSelector);
            try {
                window.sessionStorage.setItem(scrollStorageKey, JSON.stringify({ url: link.href, top: list.scrollTop }));
            } catch {
                // The link can still open when storage is unavailable.
            }
        } else if (!event.target.closest('a, button, form')) {
            event.target.closest('tr')?.querySelector('.order-select-link')?.click();
        }
    });

    const createForm = document.getElementById('order-create-form');
    if (!createForm) return;

    const items = document.getElementById('order-create-items');
    const template = document.getElementById('order-item-template');
    const promotion = document.getElementById('order-create-promotion');
    const promotionMessage = document.getElementById('order-create-promotion-message');
    const subtotalText = document.getElementById('order-create-subtotal');
    const discountText = document.getElementById('order-create-discount');
    const totalText = document.getElementById('order-create-total');
    const formatMoney = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 2 });
    const formatPercent = new Intl.NumberFormat('vi-VN', { style: 'percent', maximumFractionDigits: 2 });

    function updateTotals() {
        const rows = Array.from(items.querySelectorAll('[data-order-item]'));
        const quantities = new Map();
        let subtotalCents = 0;
        rows.forEach(row => {
            const product = row.querySelector('select').selectedOptions[0];
            const quantity = row.querySelector('input').valueAsNumber || 0;
            const price = Number(product.dataset.price) || 0;
            quantities.set(product.value, (quantities.get(product.value) || 0) + quantity);
            subtotalCents += Math.round(price * 100) * quantity;
            const percent = Number(product.dataset.discount);
            const discountLabel = percent > 0 ? ` (−${formatPercent.format(percent / 100)})` : '';
            row.querySelector('[data-unit-price]').textContent = product.value ? formatMoney.format(price) + discountLabel : '—';
            row.querySelector('[data-remove-item]').disabled = rows.length === 1;
        });
        rows.forEach(row => {
            const product = row.querySelector('select').selectedOptions[0];
            const quantity = row.querySelector('input');
            quantity.setCustomValidity(quantities.get(product.value) > Number(product.dataset.stock)
                ? 'Tổng số lượng đã chọn vượt quá tồn kho.' : '');
        });
        const subtotal = subtotalCents / 100;
        const rules = JSON.parse(promotion.selectedOptions[0].dataset.rules || '[]');
        const rule = rules.find(([minimum]) => subtotal >= minimum);
        const promotionError = rules.length && !rule ? 'Tổng hóa đơn chưa đạt mức tối thiểu để áp dụng khuyến mãi.' : '';
        promotion.setCustomValidity(promotionError);
        promotionMessage.textContent = promotionError || (rule ? `Giảm ${rule[1]}%` : '');
        const discount = rule ? Math.round(subtotal * rule[1] / 100) : 0;
        subtotalText.textContent = formatMoney.format(subtotal);
        discountText.textContent = formatMoney.format(discount);
        totalText.textContent = formatMoney.format(Math.max(0, subtotal - discount));
    }

    document.getElementById('add-order-item').addEventListener('click', () => {
        items.append(template.content.cloneNode(true));
        items.lastElementChild.querySelector('select').focus();
        updateTotals();
    });
    items.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-item]');
        if (!remove) return;
        remove.closest('[data-order-item]').remove();
        updateTotals();
    });
    createForm.addEventListener('input', updateTotals);
    createForm.addEventListener('change', updateTotals);
    createForm.addEventListener('submit', () => {
        createForm.querySelector('button[type="submit"]').disabled = true;
    });
    createForm.addEventListener('keydown', event => {
        if (event.key === 'Escape') document.getElementById('close-order-create').click();
    });
    updateTotals();
})();
