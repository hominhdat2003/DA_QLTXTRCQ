document.addEventListener('DOMContentLoaded', () => {
    const lines = document.querySelector('[data-invoice-lines]');
    const template = document.querySelector('#invoice-line-template');

    if (!lines || !template) return;

    const reindex = () => {
        [...lines.querySelectorAll('.invoice-line')].forEach((line, index) => {
            line.querySelectorAll('input, select').forEach((field) => {
                const match = field.name.match(/\[([^\]]+)\]$/);
                const name = field.dataset.field || match?.[1];
                if (name) field.name = `items[${index}][${name}]`;
            });
        });
    };

    const updateTotal = () => {
        const total = [...lines.querySelectorAll('.invoice-line')].reduce((sum, line) => {
            const quantity = Number(line.querySelector('[name$="[quantity]"]')?.value || 0);
            const price = Number(line.querySelector('[name$="[unit_price]"]')?.value || 0);
            return sum + quantity * price;
        }, 0);
        const output = document.querySelector('[data-invoice-total]');
        if (output) output.textContent = `${new Intl.NumberFormat('vi-VN').format(total)} đ`;
    };

    document.querySelector('[data-add-line]')?.addEventListener('click', () => {
        lines.append(template.content.cloneNode(true));
        reindex();
        updateTotal();
        lines.lastElementChild?.querySelector('select')?.focus();
    });

    lines.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-line]');
        if (!button) return;
        if (lines.querySelectorAll('.invoice-line').length === 1) {
            button.closest('.invoice-line').querySelectorAll('input').forEach((input) => { input.value = ''; });
            button.closest('.invoice-line').querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
        } else {
            button.closest('.invoice-line').remove();
        }
        reindex();
        updateTotal();
    });

    lines.addEventListener('input', updateTotal);
    lines.addEventListener('change', updateTotal);
    updateTotal();
});
