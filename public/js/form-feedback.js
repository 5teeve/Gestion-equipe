const connectionNotice = document.createElement('div');
connectionNotice.className = 'connection-notice';
connectionNotice.setAttribute('role', 'status');
connectionNotice.setAttribute('aria-live', 'polite');
connectionNotice.hidden = true;
document.body.prepend(connectionNotice);

const updateConnectionNotice = () => {
    const online = navigator.onLine;
    connectionNotice.hidden = online;
    connectionNotice.textContent = online
        ? ''
        : 'Vous êtes hors ligne. Vérifiez votre connexion avant d’envoyer un formulaire.';
};

window.addEventListener('online', updateConnectionNotice);
window.addEventListener('offline', updateConnectionNotice);
updateConnectionNotice();

const showNetworkError = (form, message) => {
    let notice = form.querySelector('[data-network-error]');
    if (!notice) {
        notice = document.createElement('p');
        notice.className = 'form-alert';
        notice.setAttribute('role', 'alert');
        notice.dataset.networkError = 'true';
        form.prepend(notice);
    }
    notice.textContent = message;
};

document.querySelectorAll('form.order-form[data-network-safe]').forEach((form) => {
    const draftKey = 'pending-order-draft:' + new URL(form.action, window.location.href).pathname;
    let requestInFlight = false;
    let retryButton = null;
    const saveDraft = () => {
        const entries = Array.from(new FormData(form).entries())
            .filter(([name]) => name !== 'csrf_token' && name !== 'submission_key');
        try {
            sessionStorage.setItem(draftKey, JSON.stringify(entries));
        } catch (error) {
            // The live form still keeps the values if browser storage is unavailable.
        }
    };
    try {
        const savedDraft = sessionStorage.getItem(draftKey);
        if (savedDraft) {
            const entries = JSON.parse(savedDraft);
            if (Array.isArray(entries)) {
                entries.forEach(([name, value]) => {
                    if (typeof name !== 'string' || typeof value !== 'string') return;
                    const control = form.elements.namedItem(name);
                    if (control && 'value' in control) control.value = value;
                });
            }
        }
    } catch (error) {
        // Invalid or disabled session storage must not prevent order entry.
    }
    form.addEventListener('input', saveDraft);
    form.addEventListener('change', saveDraft);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (requestInFlight) return;
        requestInFlight = true;
        saveDraft();
        const button = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"]');
        const originalLabel = button instanceof HTMLButtonElement ? button.textContent || '' : '';
        if (button instanceof HTMLButtonElement) {
            button.disabled = true;
            button.textContent = button.dataset.loadingLabel || 'Enregistrement…';
        }
        form.setAttribute('aria-busy', 'true');
        if (retryButton) retryButton.hidden = true;
        try {
            const body = new FormData(form);
            if (event.submitter instanceof HTMLButtonElement && event.submitter.name) {
                body.append(event.submitter.name, event.submitter.value);
            }
            const response = await fetch(form.action, {
                method: form.method || 'POST',
                body,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' },
            });
            const html = await response.text();
            if (!response.ok || !response.redirected) {
                document.open();
                document.write(html);
                document.close();
                return;
            }
            sessionStorage.removeItem(draftKey);
            window.location.assign(response.url);
        } catch (error) {
            showNetworkError(form, 'Envoi impossible : la connexion a échoué. Vos saisies sont conservées. Vérifiez le réseau puis réessayez.');
            form.removeAttribute('aria-busy');
            if (button instanceof HTMLButtonElement) {
                button.disabled = false;
                button.textContent = originalLabel;
            }
            if (!retryButton) {
                retryButton = document.createElement('button');
                retryButton.type = 'button';
                retryButton.className = 'action-button';
                retryButton.textContent = 'Réessayer l’envoi';
                retryButton.addEventListener('click', () => form.requestSubmit());
                form.append(retryButton);
            }
            retryButton.hidden = false;
        } finally {
            requestInFlight = false;
        }
    });
});

document.querySelectorAll('form[data-loading-form]:not(.order-form[data-network-safe])').forEach((form) => {
    let submitting = false;
    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }

        const button = event.submitter || form.querySelector('button[type="submit"]');
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        submitting = true;
        form.setAttribute('aria-busy', 'true');
        button.disabled = true;
        button.dataset.originalLabel = button.textContent || '';
        button.textContent = button.dataset.loadingLabel || 'En cours…';

        window.setTimeout(() => {
            submitting = false;
            form.removeAttribute('aria-busy');
            button.disabled = false;
            button.textContent = button.dataset.originalLabel || '';
        }, 12000);
    });
});

document.querySelectorAll('[data-toast]').forEach((toast) => {
    const dismiss = () => {
        toast.classList.add('toast-leaving');
        window.setTimeout(() => toast.remove(), 250);
    };

    const closeButton = toast.querySelector('[data-toast-dismiss]');
    if (closeButton) {
        closeButton.addEventListener('click', dismiss);
    }

    window.setTimeout(dismiss, 7000);
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm || 'Confirmer cette action ?')) event.preventDefault();
});
