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

document.querySelectorAll('form[data-loading-form]').forEach((form) => {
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
