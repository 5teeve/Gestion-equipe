document.addEventListener('DOMContentLoaded', function () {
    var card = document.querySelector('.list-card');
    var timer;
    var request;

    if (!card) return;

    function setLoading(isLoading) {
        var loading = card && card.querySelector('[data-list-loading]');
        if (loading) loading.hidden = !isLoading;
        if (card) card.setAttribute('aria-busy', isLoading ? 'true' : 'false');
    }

    function load(url, updateHistory) {
        if (request) request.abort();
        request = new AbortController();
        setLoading(true);

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: request.signal
        }).then(function (response) {
            if (!response.ok) throw new Error('La liste n’a pas pu être chargée.');
            return response.text();
        }).then(function (html) {
            var documentFromResponse = new DOMParser().parseFromString(html, 'text/html');
            var nextCard = documentFromResponse.querySelector('.list-card');
            if (!nextCard) throw new Error('Réponse de liste invalide.');
            card.replaceWith(nextCard);
            card = nextCard;
            if (updateHistory) window.history.pushState({}, '', url);
            setLoading(false);
        }).catch(function (error) {
            if (error.name === 'AbortError') return;
            window.location.assign(url);
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form.filters');
        if (!form || !card.contains(form)) return;
        event.preventDefault();
        window.clearTimeout(timer);
        var data = new FormData(form);
        data.delete('page');
        var url = new URL(form.action, window.location.href);
        url.search = new URLSearchParams(data).toString();
        load(url.toString(), true);
    });

    document.addEventListener('input', function (event) {
        var input = event.target;
        if (!input.matches('form.filters input[type="search"]') || !card.contains(input)) return;
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            input.form.requestSubmit();
        }, 350);
    });

    document.addEventListener('change', function (event) {
        var control = event.target;
        if (!control.matches('form.filters select, form.filters input[type="date"]') || !card.contains(control)) return;
        control.form.requestSubmit();
    });

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a.page-button, th a');
        if (!link || !card.contains(link) || link.getAttribute('aria-disabled') === 'true') return;
        event.preventDefault();
        load(link.href, true);
    });

    window.addEventListener('popstate', function () {
        load(window.location.href, false);
    });
});
