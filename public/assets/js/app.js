document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const confirmation = form.dataset.confirm;
        if (confirmation && !window.confirm(confirmation)) {
            event.preventDefault();
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = 'En cours…';
        }
        form.setAttribute('aria-busy', 'true');
    });
});
