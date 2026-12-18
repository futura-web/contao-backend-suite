(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var links = document.querySelectorAll('a.bs-day-row-link');

        links.forEach(function (link) {
            var row = link.closest('tr');

            if (!row) {
                return;
            }

            var href = link.getAttribute('href');
            row.style.cursor = 'pointer';

            row.addEventListener('click', function (event) {
                var clickedLink = event.target.closest('a');

                // Ein anderer echter Link in der Zeile (z. B. "Löschen")
                // soll sich normal verhalten, nicht in die Seiten-Ansicht
                // springen.
                if (clickedLink && clickedLink !== link) {
                    return;
                }

                window.location.href = href;
            });
        });
    });
})();
