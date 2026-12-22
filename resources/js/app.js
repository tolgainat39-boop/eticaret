import Alpine from 'alpinejs';

Alpine.start();

document.querySelectorAll('[data-variant-form]').forEach((form) => {
    const rows = form.querySelector('[data-variant-rows]');
    const add = form.querySelector('[data-add-variant]');
    const template = form.querySelector('[data-variant-template]');

    function updateRows() {
        const count = rows.children.length;
        add.disabled = count >= 100;
        [...rows.children].forEach((row, index) => {
            row.querySelectorAll('input').forEach((input) => {
                input.name = input.name.replace(/variants\[[^\]]+\]/, `variants[${index}]`);
                if (input.id) {
                    const label = input.closest('label');
                    input.id = input.name;
                    label.htmlFor = input.name;
                }
            });
            const remove = row.querySelector('[data-remove-variant]');
            if (remove) remove.disabled = count === 1;
        });
    }

    add.hidden = false;
    add.addEventListener('click', () => {
        const row = template.content.firstElementChild.cloneNode(true);
        rows.append(row);
        updateRows();
        row.querySelector('input').focus();
    });
    rows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-variant]');
        if (button && rows.children.length > 1) {
            button.closest('fieldset').remove();
            updateRows();
            add.focus();
        }
    });
    updateRows();
});
