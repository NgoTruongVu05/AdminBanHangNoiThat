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

    const createForm = document.getElementById('order-create-form');
    if (!createForm) return;

    const items = document.getElementById('order-create-items');
    const template = document.getElementById('order-item-template');
    const promotionList = document.getElementById('order-create-promotion-options');
    const noPromotion = document.getElementById('order-create-no-promotion');
    const promotionChoices = Array.from(promotionList.querySelectorAll('[data-promotion-choice]'));
    const promotionEmptyMessage = document.getElementById('order-create-promotion-empty');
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
        const hasProducts = rows.some(row => {
            const product = row.querySelector('select').value;
            const quantity = row.querySelector('input').valueAsNumber;
            return product !== '' && quantity >= 1;
        });
        const subtotal = subtotalCents / 100;
        const promotionOptions = promotionChoices.map((choice, index) => {
            const rules = JSON.parse(choice.dataset.rules || '[]');
            const rule = rules[0];
            const minimum = rule ? Number(rule[0]) : 0;
            const percent = rule ? Number(rule[1]) : 0;
            const isInvoicePromotion = choice.dataset.promotionType === 'invoice';
            const thresholdReached = hasProducts && Boolean(rule) && subtotal >= minimum;

            return {
                choice,
                index,
                rules,
                minimum,
                percent,
                isInvoicePromotion,
                thresholdReached,
                ruleId: Number(choice.dataset.promotionRule) || 0,
                programId: choice.dataset.promotionProgram
            };
        });
        const bestInvoiceOption = new Map();
        promotionOptions.forEach(option => {
            if (!option.isInvoicePromotion || !option.thresholdReached) return;
            const currentBest = bestInvoiceOption.get(option.programId);
            if (!currentBest || option.minimum > currentBest.minimum
                || (option.minimum === currentBest.minimum && option.ruleId < currentBest.ruleId)) {
                bestInvoiceOption.set(option.programId, option);
            }
        });
        promotionOptions.forEach(option => {
            option.eligible = option.thresholdReached
                && (!option.isInvoicePromotion || bestInvoiceOption.get(option.programId) === option);
            option.superseded = option.thresholdReached && option.isInvoicePromotion && !option.eligible;
        });
        const selectedOption = promotionOptions.find(option => option.choice.checked);
        if (selectedOption && !selectedOption.eligible) {
            const replacement = selectedOption.isInvoicePromotion
                ? bestInvoiceOption.get(selectedOption.programId)
                : null;
            selectedOption.choice.checked = false;
            if (replacement) {
                replacement.choice.checked = true;
            } else {
                noPromotion.checked = true;
            }
        }

        const sortedPromotions = promotionOptions.map(option => {
            const {
                choice,
                index,
                rules,
                minimum,
                percent,
                isInvoicePromotion,
                thresholdReached,
                eligible,
                superseded
            } = option;
            const savings = hasProducts ? Math.round(Math.max(subtotal, minimum) * percent / 100) : 0;
            const card = choice.closest('[data-promotion-card]');

            choice.disabled = !eligible;
            card.classList.toggle('is-unavailable', !eligible);
            card.querySelector('[data-promotion-minimum]').textContent = minimum > 0
                ? `Đơn tối thiểu ${formatMoney.format(minimum)}`
                : 'Không yêu cầu giá trị tối thiểu';
            const tierList = card.querySelector('[data-promotion-tiers]');
            tierList.replaceChildren();
            let unmetInvoiceTiers = 0;
            if (isInvoicePromotion) {
                rules.forEach(([ruleMinimum, rulePercent]) => {
                    const tier = document.createElement('span');
                    const reached = hasProducts && subtotal >= Number(ruleMinimum);
                    if (!reached) unmetInvoiceTiers += 1;
                    tier.className = reached ? 'order-promotion-tier' : 'order-promotion-tier is-unavailable';
                    tier.textContent = `${Number(ruleMinimum) > 0 ? `Đơn từ ${formatMoney.format(Number(ruleMinimum))}` : 'Không yêu cầu mức tối thiểu'} · Giảm ${formatPercent.format(Number(rulePercent) / 100)}${reached ? '' : ' · Chưa đạt'}`;
                    tierList.appendChild(tier);
                });
            }
            card.querySelector('[data-promotion-saving]').textContent = !hasProducts
                ? `Giảm ${formatPercent.format(percent / 100)} · Chọn sản phẩm để tính mức giảm`
                : eligible
                    ? `Giảm ${formatPercent.format(percent / 100)} · Tiết kiệm ${formatMoney.format(savings)}`
                    : `Giảm ${formatPercent.format(percent / 100)} · Ước tính ${formatMoney.format(savings)}`;
            card.querySelector('[data-promotion-status]').textContent = !hasProducts
                ? `Chọn sản phẩm để xem ${isInvoicePromotion ? 'khuyến mãi hóa đơn' : 'voucher'}.`
                : eligible
                    ? 'Có thể áp dụng'
                    : superseded
                        ? 'Đã đạt mức này; mức cao hơn sẽ được áp dụng.'
                    : `Chưa đủ điều kiện · Cần đơn từ ${formatMoney.format(minimum)}`;

            return { card, eligible, savings, thresholdReached, unmetInvoiceTiers, index };
        });
        const eligiblePromotions = sortedPromotions.filter(option => option.eligible && option.savings > 0);
        const hasEligiblePromotion = sortedPromotions.some(option => option.eligible);
        const hasUnmetInvoiceTier = sortedPromotions.some(option => option.unmetInvoiceTiers > 0);
        const hasUnavailablePromotion = sortedPromotions.some(option => !option.eligible);
        promotionEmptyMessage.textContent = !hasProducts
            ? 'Chọn sản phẩm để xem các khuyến mãi phù hợp.'
            : hasEligiblePromotion
                ? hasUnavailablePromotion || hasUnmetInvoiceTier
                    ? 'Các khuyến mãi chưa đạt điều kiện nằm bên dưới; các mức KMTHEOHD chưa đạt được ghi trong thẻ.'
                    : ''
                : hasUnavailablePromotion
                    ? 'Chưa có khuyến mãi đủ điều kiện; các mức KMTHEOHD chưa đạt vẫn hiển thị bên dưới.'
                    : 'Không có khuyến mãi đang áp dụng.';
        const bestPromotion = eligiblePromotions.reduce((best, option) => (
            !best || option.savings > best.savings ? option : best
        ), null);
        sortedPromotions.forEach(option => {
            const isBest = bestPromotion === option;
            option.card.classList.toggle('is-best', isBest);
            option.card.querySelector('[data-promotion-best]').hidden = !isBest;
        });
        sortedPromotions.sort((first, second) => {
            return Number(second.eligible) - Number(first.eligible)
                || Number(second.thresholdReached) - Number(first.thresholdReached)
                || second.savings - first.savings
                || first.index - second.index;
        }).forEach((option, index) => {
            const currentCard = promotionList.children[index];
            if (currentCard !== option.card) promotionList.insertBefore(option.card, currentCard || null);
        });

        const selectedPromotion = promotionChoices.find(choice => choice.checked);
        const selectedRules = selectedPromotion ? JSON.parse(selectedPromotion.dataset.rules || '[]') : [];
        const selectedRule = selectedRules.find(([minimum]) => subtotal >= Number(minimum));
        const discount = selectedRule ? Math.round(subtotal * Number(selectedRule[1]) / 100) : 0;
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
