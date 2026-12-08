document.querySelectorAll('form.order-form').forEach((form) => {
    const container = form.querySelector('[data-line-container]');
    const template = document.querySelector('#order-line-template');
    const addButton = form.querySelector('[data-add-line]');

    if (!(container instanceof HTMLElement) || !(template instanceof HTMLTemplateElement)
        || !(addButton instanceof HTMLButtonElement)) {
        return;
    }

    const refresh = () => {
        const rows = Array.from(container.querySelectorAll('[data-line-row]'));
        rows.forEach((row, index) => {
            const product = row.querySelector('select');
            const quantity = row.querySelector('input[type="number"]');
            const productLabel = row.querySelector('[data-product-label]') || row.querySelector('label[for^="line-product-"]');
            const quantityLabel = row.querySelector('[data-quantity-label]') || row.querySelector('label[for^="line-quantity-"]');

            if (product instanceof HTMLSelectElement) {
                product.name = `lines[${index}][product_id]`;
                product.id = `line-product-${index}`;
                productLabel?.setAttribute('for', product.id);
            }
            if (quantity instanceof HTMLInputElement) {
                quantity.name = `lines[${index}][quantity]`;
                quantity.id = `line-quantity-${index}`;
                quantityLabel?.setAttribute('for', quantity.id);
            }

            const removeButton = row.querySelector('[data-remove-line]');
            if (removeButton instanceof HTMLButtonElement) {
                removeButton.disabled = rows.length === 1;
            }
        });

        addButton.disabled = rows.length >= 30;
    };

    addButton.addEventListener('click', () => {
        if (container.querySelectorAll('[data-line-row]').length >= 30) {
            return;
        }
        container.appendChild(template.content.cloneNode(true));
        refresh();
        const lastProduct = container.querySelector('[data-line-row]:last-child select');
        if (lastProduct instanceof HTMLSelectElement) {
            lastProduct.focus();
        }
    });

    container.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const removeButton = target.closest('[data-remove-line]');
        if (!removeButton || container.querySelectorAll('[data-line-row]').length <= 1) {
            return;
        }
        removeButton.closest('[data-line-row]')?.remove();
        refresh();
    });

    refresh();
});
