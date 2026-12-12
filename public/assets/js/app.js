document.querySelectorAll('form[data-debounce-search]').forEach((form) => {
    const searchField = form.querySelector('input[name="q"]');
    if (!searchField) {
        return;
    }

    let timeoutId;
    searchField.addEventListener('input', () => {
        window.clearTimeout(timeoutId);
        timeoutId = window.setTimeout(() => {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }, 350);
    });
});

document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const confirmation = form.dataset.confirm;
        if (confirmation && !window.confirm(confirmation)) {
            event.preventDefault();
            return;
        }

        const submitter = event.submitter;
        if (submitter instanceof HTMLButtonElement && submitter.name) {
            const submittedValue = document.createElement('input');
            submittedValue.type = 'hidden';
            submittedValue.name = submitter.name;
            submittedValue.value = submitter.value;
            form.append(submittedValue);
        }

        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = 'En cours…';
        }
        form.setAttribute('aria-busy', 'true');
    });
});
