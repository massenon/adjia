/**
 * Page « Nos réalisations » : filtre par catégorie sans rechargement.
 * Les boutons exposent aria-pressed ; le nombre d'éléments affichés est annoncé dans une zone role="status".
 * Sans JavaScript, tout reste affiché (les affiches de vidéos ne se chargent alors pas).
 * Le chargement différé des affiches sert aussi la section « Nos réalisations » des fiches produit (sans barre de filtres).
 */
(function () {
    "use strict";

    // Affiches des vidéos : chargées seulement à l'approche du viewport (poster différé).
    var videos = Array.prototype.slice.call(document.querySelectorAll("video[data-poster]"));
    function loadPoster(video) { video.setAttribute("poster", video.getAttribute("data-poster")); video.removeAttribute("data-poster"); }
    if ("IntersectionObserver" in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) { loadPoster(entry.target); observer.unobserve(entry.target); }
            });
        }, { rootMargin: "300px 0px" });
        videos.forEach(function (video) { observer.observe(video); });
    } else {
        videos.forEach(loadPoster);
    }

    var bar = document.getElementById("real-filters");
    var status = document.getElementById("real-status");
    if (!bar) { return; }

    var buttons = Array.prototype.slice.call(bar.querySelectorAll("[data-filter]"));
    var items = Array.prototype.slice.call(document.querySelectorAll("[data-real-section] [data-categorie]"));
    var sections = Array.prototype.slice.call(document.querySelectorAll("[data-real-section]"));

    function apply(filter) {
        var shown = 0;
        items.forEach(function (item) {
            var visible = filter === "all" || item.getAttribute("data-categorie") === filter;
            item.hidden = !visible;
            if (visible) { shown += 1; }
        });
        sections.forEach(function (section) {
            section.hidden = !section.querySelector("[data-categorie]:not([hidden])");
        });
        buttons.forEach(function (button) {
            var active = button.getAttribute("data-filter") === filter;
            button.classList.toggle("is-active", active);
            button.setAttribute("aria-pressed", active ? "true" : "false");
        });
        if (status) {
            status.textContent = status.getAttribute("data-template").replace(":n", shown);
        }
    }

    bar.addEventListener("click", function (event) {
        var button = event.target.closest("[data-filter]");
        if (button) { apply(button.getAttribute("data-filter")); }
    });
}());
