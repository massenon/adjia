/**
 * Catalogue — filtres, tri, pagination et colonnes en AJAX (sans rechargement).
 * Le serveur renvoie un fragment HTML (#shopResults) construit avec <x-front.product-card>.
 */
(function ($) {
    "use strict";

    var $shop = $("#shop");
    if (!$shop.length) { return; }

    var $form = $("#shopFilters");
    var $wrap = $("#shopResultsWrap");
    var url = $shop.data("url");
    var cols = parseInt($shop.data("cols"), 10) || 3;
    var xhr = null;

    function applyCols() {
        $wrap.find(".wrapper-shop").removeClass("tf-col-2 tf-col-3 tf-col-4").addClass("tf-col-" + cols);
    }

    function hasActiveFilter() {
        var active = $form.find("input[type=checkbox]:checked").length > 0;
        $form.find("input[name=min], input[name=max]").each(function () { if (this.value) { active = true; } });
        return active;
    }

    function load(page, scroll) {
        var data = $form.serialize() + (page > 1 ? "&page=" + page : "");
        if (xhr) { xhr.abort(); }
        $wrap.children("#shopResults").addClass("is-loading");
        xhr = $.get(url, data).done(function (html) {
            $wrap.html(html);
            // Les cartes injectées ne sont pas observées par WOW : on les affiche directement.
            $wrap.find(".wow").removeClass("wow fadeInUp").css("visibility", "visible");
            applyCols();
            $(".js-shop-reset").first().prop("hidden", !hasActiveFilter());
            if (scroll) {
                $("html, body").animate({ scrollTop: Math.max(0, $shop.offset().top - 100) }, 250);
            }
        }).fail(function (req) {
            if (req.statusText === "abort") { return; }
            $wrap.children("#shopResults").removeClass("is-loading");
            window.AdjiaToast && window.AdjiaToast("error", "Impossible de charger les produits.");
        });
    }

    // Cases à cocher (taille, couleur, marque)
    $form.on("change", "input[type=checkbox]", function () { load(1, false); });

    // Fourchette de prix
    $form.on("click", ".js-shop-apply", function () { load(1, false); });
    $form.on("keydown", "input[type=number]", function (e) {
        if (e.key === "Enter") { e.preventDefault(); load(1, false); }
    });

    // Tri
    $(".tf-dropdown-sort").on("click keydown", ".select-item", function (e) {
        if (e.type === "keydown" && e.key !== "Enter") { return; }
        var $item = $(this);
        $item.addClass("active").siblings().removeClass("active");
        $(".text-sort-value").text($item.find(".text-value-item").text());
        $form.find("input[name=sort]").val($item.data("sort-value"));
        load(1, false);
    });

    // Colonnes
    $(".tf-view-layout-switch").on("click", function () {
        cols = parseInt($(this).data("value-layout"), 10);
        $(this).addClass("active").siblings().removeClass("active");
        applyCols();
    });

    // Pagination (liens réels conservés pour le SEO, interceptés ici)
    $wrap.on("click", ".tf-page-pagination a.pag-item", function (e) {
        e.preventDefault();
        load(parseInt($(this).data("page"), 10) || 1, true);
    });

    // Réinitialisation
    $(document).on("click", ".js-shop-reset", function () {
        $form.find("input[type=checkbox]").prop("checked", false);
        $form.find("input[name=min], input[name=max]").val("");
        load(1, false);
    });

    applyCols();
})(jQuery);
