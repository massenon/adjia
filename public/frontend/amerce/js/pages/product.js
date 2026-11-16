/**
 * Fiche produit.
 * - transmet la couleur et la taille choisies aux boutons .js-add-to-cart (lus par adjia.js) ;
 * - charge zoom.js (galerie Swiper, zoom Drift, PhotoSwipe) une fois la page complètement chargée,
 *   car il mesure les images à l'initialisation.
 */
(function ($) {
    "use strict";

    var $buttons = $(".js-add-to-cart");
    if (!$buttons.length) { return; }

    function select(key, id) {
        $buttons.data(key, id || "");
    }

    $(document).on("click", ".tf-product-variant .color-btn", function () {
        var $b = $(this);
        $b.addClass("active").siblings().removeClass("active");
        $(".value-currentColor").text($b.data("color"));
        select("color", $b.data("color-id"));
    });
    $(document).on("click", ".tf-product-variant .size-btn", function () {
        var $b = $(this);
        $b.addClass("active").siblings().removeClass("active");
        $(".value-currentSize").text($b.data("size"));
        select("size", $b.data("size-id"));
    });

    // Valeurs par défaut : première couleur / première taille (déjà actives dans le HTML).
    select("color", $(".tf-product-variant .color-btn.active").data("color-id"));
    select("size", $(".tf-product-variant .size-btn.active").data("size-id"));

    var zoomSrc = document.currentScript && document.currentScript.getAttribute("data-zoom");
    if (zoomSrc) {
        $(window).on("load", function () { $.getScript(zoomSrc); });
    }
})(jQuery);
