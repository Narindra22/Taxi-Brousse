(() => {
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
    let lastSubmitter = null;
    let errorMessage = null;
    let retryButton = null;

    const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

    const setBusy = (busy) => {
        form.dataset.submitting = busy ? 'true' : 'false';
        form.setAttribute('aria-busy', busy ? 'true' : 'false');
        buttons.forEach((button) => {
            if (busy) {
                if (!button.hasAttribute('data-original-label')) {
                    button.dataset.originalLabel = button.tagName.toLowerCase() === 'input'
                        ? button.value
                        : button.textContent;
                }
                button.disabled = true;
                if (button.tagName.toLowerCase() === 'input') {
                    button.value = 'En cours…';
                } else {
                    button.textContent = 'En cours…';
                }
                return;
            }

            button.disabled = false;
            if (button.hasAttribute('data-original-label')) {
                if (button.tagName.toLowerCase() === 'input') {
                    button.value = button.dataset.originalLabel;
                } else {
                    button.textContent = button.dataset.originalLabel;
                }
                delete button.dataset.originalLabel;
            }
        });
    };

    const showError = (message, canRetry) => {
        if (!errorMessage) {
            const notice = document.createElement('div');
            notice.className = 'form-network-error';
            errorMessage = document.createElement('p');
            errorMessage.setAttribute('role', 'alert');
            retryButton = document.createElement('button');
            retryButton.type = 'button';
            retryButton.textContent = 'Réessayer';
            retryButton.addEventListener('click', () => {
                if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                    return;
                }
                sendForm(form, lastSubmitter);
            });
            notice.append(errorMessage, retryButton);
            form.append(notice);
        }

        errorMessage.textContent = message;
        retryButton.hidden = !canRetry;
        form.dataset.failed = 'true';
    };

    const newSubmissionKey = () => {
        const keyField = form.querySelector('input[name="submission_key"]');
        if (!keyField || !window.crypto || !window.crypto.getRandomValues) {
            return false;
        }

        const bytes = new Uint8Array(32);
        window.crypto.getRandomValues(bytes);
        keyField.value = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
        return true;
    };

    const sendForm = async (targetForm, submitter) => {
        if (targetForm.dataset.submitting === 'true') {
            return;
        }
        lastSubmitter = submitter || null;
        const submitterValue = submitter && submitter.name ? submitter.value : null;
        delete targetForm.dataset.failureType;
        if (errorMessage) {
            errorMessage.textContent = 'Nouvel envoi en cours…';
            retryButton.hidden = true;
        }
        setBusy(true);

        const controller = new AbortController();
        const timeoutId = window.setTimeout(() => controller.abort(), 15000);
        try {
            const body = new FormData(targetForm);
            if (submitter && submitter.name) {
                body.append(submitter.name, submitterValue);
            }

            const response = await fetch(targetForm.action, {
                method: targetForm.method || 'POST',
                body,
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
                signal: controller.signal,
            });
            window.clearTimeout(timeoutId);

            const contentType = response.headers.get('content-type') || '';
            if (response.redirected) {
                const destination = new URL(response.url, window.location.href);
                if (destination.origin === window.location.origin && response.ok && contentType.includes('text/html')) {
                    const html = await response.text();
                    window.history.pushState(null, '', destination.href);
                    document.open();
                    document.write(html);
                    document.close();
                    return;
                }
                if (destination.origin === window.location.origin) {
                    window.location.assign(destination.href);
                    return;
                }
            }

            if (response.ok && contentType.includes('text/html')) {
                const html = await response.text();
                const destination = new URL(targetForm.action, window.location.href);
                if (destination.origin === window.location.origin && destination.href !== window.location.href) {
                    window.history.pushState(null, '', destination.href);
                }
                document.open();
                document.write(html);
                document.close();
                return;
            }

            if (response.status === 409) {
                const keyReady = newSubmissionKey();
                showError(
                    keyReady
                        ? 'Une demande précédente a été reçue avec d’autres données. Vérifiez d’abord si elle a abouti; un nouvel identifiant est prêt pour cette saisie.'
                        : 'Une demande précédente a été reçue avec d’autres données. Vérifiez d’abord si elle a abouti, puis rechargez le formulaire avant un nouvel envoi.',
                    false
                );
            } else if (response.status >= 500 || response.status === 408 || response.status === 429) {
                showError(
                    `Le serveur n’a pas pu terminer l’envoi (erreur ${response.status}). Vos données sont conservées; vous pouvez réessayer.`,
                    true
                );
            } else {
                showError(
                    `L’envoi a été refusé (erreur ${response.status}). Vos données restent dans le formulaire; vérifiez le message ou rechargez la page.`,
                    false
                );
            }
        } catch (error) {
            window.clearTimeout(timeoutId);
            const offline = !navigator.onLine;
            showError(
                offline
                    ? 'La connexion semble coupée. Vos données sont conservées; reconnectez-vous puis réessayez.'
                    : 'Le serveur n’a pas répondu. Vos données sont conservées; vérifiez la connexion puis réessayez.',
                true
            );
            form.dataset.failureType = 'network';
        } finally {
            setBusy(false);
        }
    };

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

        event.preventDefault();
        sendForm(form, event.submitter);
    });
});

const connectionStatus = document.getElementById('connection-status');
const updateConnectionStatus = (reconnected = false) => {
    if (!connectionStatus) {
        return;
    }

    if (!navigator.onLine) {
        connectionStatus.textContent = 'Hors ligne — l’envoi ne peut pas aboutir. Votre saisie reste conservée.';
        connectionStatus.classList.add('is-offline');
        return;
    }

    connectionStatus.textContent = reconnected
        ? 'Connexion rétablie. Vous pouvez réessayer les envois en attente.'
        : 'Connexion active.';
    connectionStatus.classList.remove('is-offline');

    document.querySelectorAll('form[data-failure-type="network"]').forEach((form) => {
        if (form.dataset.submitting === 'true') {
            return;
        }
        const message = form.querySelector('.form-network-error [role="alert"]');
        if (message) {
            message.textContent = 'Connexion rétablie. Vos données sont conservées; cliquez sur « Réessayer ».';
        }
    });
};

if (window.__taxiNetworkEvents) {
    window.removeEventListener('online', window.__taxiNetworkEvents.online);
    window.removeEventListener('offline', window.__taxiNetworkEvents.offline);
}
window.__taxiNetworkEvents = {
    online: () => updateConnectionStatus(true),
    offline: () => updateConnectionStatus(),
};
window.addEventListener('online', window.__taxiNetworkEvents.online);
window.addEventListener('offline', window.__taxiNetworkEvents.offline);
updateConnectionStatus();
})();
