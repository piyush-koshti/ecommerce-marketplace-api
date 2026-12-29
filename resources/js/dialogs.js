for (const dialog of document.querySelectorAll('dialog')) {
    let dirty = false;
    let startedOutside = false;
    const outside = event => {
        const rect = dialog.getBoundingClientRect();
        return event.target === dialog && (event.clientX < rect.left || event.clientX > rect.right ||
            event.clientY < rect.top || event.clientY > rect.bottom);
    };
    dialog.addEventListener('input', () => dirty = true);
    dialog.addEventListener('pointerdown', event => startedOutside = outside(event));
    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-close]') || (startedOutside && outside(event))) dialog.requestClose();
        startedOutside = false;
    });
    dialog.addEventListener('cancel', event => {
        if (dialog.querySelector('[aria-busy=true]') || (dirty && !confirm('Discard unsaved changes?'))) {
            event.preventDefault();
        }
    });
    dialog.addEventListener('close', () => {
        if (dirty) dialog.querySelectorAll('form').forEach(form => form.reset());
        dirty = false;
    });
}
for (const opener of document.querySelectorAll('[data-dialog]')) {
    opener.addEventListener('click', () => document.getElementById(opener.dataset.dialog).showModal());
}
