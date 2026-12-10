/*
 * Imports the uploaded dump, then lets the user pick tables.
 *
 * Table names come from the uploaded file, so they are only ever assigned as
 * text and values, never parsed as HTML.
 */
(() => {
    const container = document.getElementById('processing');
    const status = document.getElementById('status');
    const form = document.getElementById('tables-form');
    const list = document.getElementById('tables');
    const generate = document.getElementById('generate');

    const checkboxes = () => [...list.querySelectorAll('input[type="checkbox"]')];

    const updateGenerateButton = () => {
        generate.disabled = !checkboxes().some((checkbox) => checkbox.checked);
    };

    const addTable = (name, index) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'form-check';

        const input = document.createElement('input');
        input.className = 'form-check-input';
        input.type = 'checkbox';
        input.name = 'tables[]';
        input.value = name;
        input.id = `table-${index}`;

        const label = document.createElement('label');
        label.className = 'form-check-label';
        label.htmlFor = input.id;
        label.textContent = name;

        wrapper.append(input, label);
        list.append(wrapper);
    };

    const showError = (message) => {
        status.className = 'alert alert-danger text-break';
        status.textContent = message;

        const hint = document.createElement('p');
        hint.className = 'mt-2 mb-0';
        hint.textContent = 'Make sure you uploaded a valid MySQL dump without CREATE DATABASE, '
            + 'DROP DATABASE or USE statements, or database-qualified table names.';
        status.append(hint);
    };

    list.addEventListener('change', updateGenerateButton);

    document.getElementById('toggle').addEventListener('click', () => {
        checkboxes().forEach((checkbox) => {
            checkbox.checked = !checkbox.checked;
        });
        updateGenerateButton();
    });

    const process = async () => {
        const response = await fetch(container.dataset.url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });

        const body = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(body.message || 'Unable to process the dump file.');
        }

        if (body.tables.length === 0) {
            throw new Error('No tables were found in this dump.');
        }

        body.tables.forEach(addTable);
        status.hidden = true;
        form.hidden = false;
    };

    process().catch((error) => showError(error.message));
})();
