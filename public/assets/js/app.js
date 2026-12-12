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
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        const confirmation = form.dataset.confirm;
        if (confirmation && !window.confirm(confirmation)) {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';

        const submitter = event.submitter;
        if (submitter && submitter.name) {
            const submittedValue = document.createElement('input');
            submittedValue.type = 'hidden';
            submittedValue.name = submitter.name;
            submittedValue.value = submitter.value;
            form.append(submittedValue);
        }

        event.preventDefault();
        const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        submitButtons.forEach((button) => {
            button.disabled = true;
            if (button.tagName.toLowerCase() === 'input') {
                button.value = 'En cours…';
            } else {
                button.textContent = 'En cours…';
            }
        });
        form.setAttribute('aria-busy', 'true');

        // Let the browser paint the loading state before navigating away.
        window.setTimeout(() => form.submit(), 500);
    });
});
