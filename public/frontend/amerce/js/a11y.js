/**
 * Adjia — accessibilité clavier (WCAG 2.1.1 / 4.1.2) :
 * - les éléments role="button" non natifs deviennent focalisables et activables à Entrée / Espace ;
 * - les rubriques repliables du pied de page (mobile) exposent aria-expanded.
 * Les modales et tiroirs Bootstrap gèrent déjà le piège de focus, la restitution du focus et la touche Échap.
 */
(function () {
    "use strict";

    var SELECTOR = '[role="button"]:not(button):not(a):not([data-bs-toggle="dropdown"])';

    function prepare(root) {
        root.querySelectorAll(SELECTOR).forEach(function (el) {
            if (!el.hasAttribute("tabindex")) { el.setAttribute("tabindex", "0"); }
        });
    }

    document.addEventListener("keydown", function (e) {
        if (e.key !== "Enter" && e.key !== " ") { return; }
        var el = e.target.closest && e.target.closest(SELECTOR);
        if (el && el === e.target) {
            e.preventDefault();
            el.click();
        }
    });

    var footerHeads = document.querySelectorAll(".footer-heading-mobile");
    var mobile = window.matchMedia("(max-width: 575px)");

    function syncFooter() {
        footerHeads.forEach(function (h) {
            if (mobile.matches) {
                h.setAttribute("role", "button");
                h.setAttribute("tabindex", "0");
                h.setAttribute("aria-expanded", String(h.parentElement.classList.contains("open")));
            } else {
                h.removeAttribute("role");
                h.removeAttribute("tabindex");
                h.removeAttribute("aria-expanded");
            }
        });
    }
    footerHeads.forEach(function (h) {
        h.addEventListener("click", function () {
            // main.js bascule la classe « open » dans son propre gestionnaire (exécuté avant celui-ci).
            if (mobile.matches) { h.setAttribute("aria-expanded", String(h.parentElement.classList.contains("open"))); }
        });
    });

    function init() { prepare(document); syncFooter(); }
    if (document.readyState === "loading") { document.addEventListener("DOMContentLoaded", init); } else { init(); }
    mobile.addEventListener("change", syncFooter);
})();
