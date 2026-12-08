document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('customer-search') || document.getElementById('list-search');
    if (!input || !input.form) return;

    var timer;
    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            var page = input.form.querySelector('input[name="page"]');
            if (page) page.remove();
            input.form.requestSubmit();
        }, 350);
    });
});
