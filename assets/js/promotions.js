document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('programs-body')?.addEventListener('click', event => {
        if (event.target.closest('a, button, form')) return;
        event.target.closest('tr')?.querySelector('.promo-program-link')?.click();
    });

    const form = document.getElementById('promotion-form');
    form?.addEventListener('submit', () => {
        form.querySelector('button[type="submit"]').disabled = true;
    });

    const rows = document.getElementById('promotion-rule-list');
    const template = document.getElementById('promotion-rule-template');
    if (!rows || !template) return;

    let nextIndex = rows.children.length;
    document.getElementById('add-promotion-rule').addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach(input => {
            input.name = input.name.replace('NEW_RULE', String(nextIndex));
        });
        nextIndex++;
        rows.append(fragment);
        rows.lastElementChild.querySelector('select:not(:disabled), input:not(:disabled)')?.focus();
    });

    rows.addEventListener('change', event => {
        const select = event.target.closest('[data-promo-rule-type]');
        if (!select) return;
        select.closest('[data-promotion-rule]').querySelectorAll('[data-promo-rule-field]').forEach(field => {
            const visible = field.dataset.promoRuleField === select.value;
            field.hidden = !visible;
            field.querySelector('input, select').disabled = !visible;
        });
    });

    rows.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-promo-rule]');
        button?.closest('[data-promotion-rule]').remove();
    });
});
