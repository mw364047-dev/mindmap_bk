function initObservationForms() {
    document.querySelectorAll('[data-observation-list]').forEach((list) => {
        const template = document.getElementById('observation-row-template');
        const addButton = document.querySelector('[data-add-observation-row]');

        if (!template || !addButton || list.dataset.initialized === 'true') return;
        list.dataset.initialized = 'true';

        const updateNumbers = () => {
            const rows = [...list.querySelectorAll('[data-observation-row]')];
            rows.forEach((row, index) => {
                const number = row.querySelector('[data-row-number]');
                if (number) number.textContent = String(index + 1);
                const removeButton = row.querySelector('[data-remove-observation-row]');
                if (removeButton) removeButton.disabled = rows.length === 1;
            });
        };

        addButton.addEventListener('click', () => {
            const nextIndex = Number.parseInt(list.dataset.nextIndex || '0', 10);
            const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const newRow = wrapper.firstElementChild;
            if (!newRow) return;
            list.appendChild(newRow);
            list.dataset.nextIndex = String(nextIndex + 1);
            updateNumbers();
            newRow.querySelector('input')?.focus();
        });

        list.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-remove-observation-row]');
            if (!removeButton || removeButton.disabled) return;
            removeButton.closest('[data-observation-row]')?.remove();
            updateNumbers();
        });

        updateNumbers();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initObservationForms, { once: true });
} else {
    initObservationForms();
}
