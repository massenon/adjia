/**
 * Galerie « Nos réalisations » : PhotoSwipe n'est chargé qu'au premier clic sur une image
 * (aucun coût au chargement de la page). Sans JavaScript, le lien ouvre l'image en grand.
 * Attributs de la balise <script> : data-css, data-lightbox, data-pswp (URL des ressources PhotoSwipe).
 */
(function () {
    "use strict";

    var script = document.currentScript;
    var galleries = document.querySelectorAll(".js-lightbox");
    if (!script || !galleries.length) { return; }

    // Les éléments masqués par un filtre (attribut hidden sur le <li>) sortent du diaporama.
    var ITEMS = "li:not([hidden]) > a";
    var instance = null;
    var loading = null;

    function load(tag, attrs) {
        return new Promise(function (resolve, reject) {
            var el = document.createElement(tag);
            Object.keys(attrs).forEach(function (k) { el[k] = attrs[k]; });
            el.onload = resolve;
            el.onerror = reject;
            document.head.appendChild(el);
        });
    }

    function ready() {
        if (!loading) {
            loading = Promise.all([
                load("link", { rel: "stylesheet", href: script.getAttribute("data-css") }),
                load("script", { src: script.getAttribute("data-lightbox") }),
                load("script", { src: script.getAttribute("data-pswp") })
            ]);
        }
        return loading;
    }

    function init(gallery) {
        instance = new PhotoSwipeLightbox({
            gallery: gallery,
            children: ITEMS,
            pswpModule: PhotoSwipe,
            bgOpacity: 1,
            secondaryZoomLevel: 2,
            maxZoomLevel: 3
        });
        instance.init();
        return instance;
    }

    Array.prototype.forEach.call(galleries, function (gallery) {
        gallery.addEventListener("click", function (event) {
            var link = event.target.closest("a");
            if (!link || !gallery.contains(link)) { return; }
            event.preventDefault();
            var items = Array.prototype.slice.call(gallery.querySelectorAll(ITEMS));
            ready().then(function () {
                if (!gallery.__pswp) { gallery.__pswp = init(gallery); }
                gallery.__pswp.loadAndOpen(items.indexOf(link));
            }).catch(function () { window.location.href = link.href; });
        });
    });
}());
