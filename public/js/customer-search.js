document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('customer-search') || document.getElementById('list-search');
    var timer;
    var card = document.querySelector('.list-card');
    var loading = card && card.querySelector('[data-list-loading]');
    var showLoading = function () {
        if (loading) loading.hidden = false;
        if (card) card.setAttribute('aria-busy', 'true');
    };

    if (card) {
        card.querySelectorAll('form.filters').forEach(function (form) {
            form.addEventListener('submit', function () {
                window.clearTimeout(timer);
                showLoading();
            });
        });
        card.querySelectorAll('a.page-button, th a').forEach(function (link) {
            link.addEventListener('click', showLoading);
        });
    }

    if (input && input.form) {
        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                var page = input.form.querySelector('input[name="page"]');
                if (page) page.remove();
                input.form.requestSubmit();
            }, 350);
        });
    }
});
