document.addEventListener('DOMContentLoaded', function () {
    var filter = document.querySelector('.staff-filter');
    if (!filter) return;

    var search = filter.querySelector('input[name="search"]');
    var timer;

    if (search) {
        search.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                filter.requestSubmit();
            }, 450);
        });
    }

    filter.querySelectorAll('select').forEach(function (select) {
        select.addEventListener('change', function () {
            window.clearTimeout(timer);
            filter.requestSubmit();
        });
    });

    filter.addEventListener('submit', function () {
        window.clearTimeout(timer);
    });
});
