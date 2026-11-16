/**
 * Adjia — interactions front (panier AJAX, favoris, comparaison, newsletter).
 * Dépend de jQuery + SweetAlert2 ; aucune requête synchrone.
 */
(function ($) {
    "use strict";

    var cfg = document.getElementById("adjia-config");
    if (!cfg) { return; }
    var url = function (k) { return cfg.getAttribute("data-" + k); };
    var csrf = $('meta[name="csrf-token"]').attr("content");

    $.ajaxSetup({ headers: { "X-CSRF-TOKEN": csrf } });

    /* ---------- Toasts (SweetAlert2) ---------- */
    window.AdjiaToast = function (icon, title) {
        if (!window.Swal) { return; }
        Swal.fire({
            toast: true, position: "bottom-end", icon: icon, title: title,
            showConfirmButton: false, timer: 3200, timerProgressBar: true
        });
    };

    /* ---------- Panier ---------- */
    function refreshDrawer(open) {
        return $.get(url("cart-drawer")).done(function (res) {
            $("#cartDrawerBody").html(res.html);
            $(".js-cart-count").text(res.count);
            if (open && window.bootstrap) {
                bootstrap.Offcanvas.getOrCreateInstance(document.getElementById("shoppingCart")).show();
            }
        });
    }
    window.AdjiaCart = { refresh: refreshDrawer };

    $(document).on("click", ".js-add-to-cart", function (e) {
        e.preventDefault();
        var $b = $(this);
        if ($b.data("busy")) { return; }
        var qtySel = $b.data("qty-input");
        var qty = qtySel ? parseInt($(qtySel).val(), 10) || 1 : 1;
        $b.data("busy", true).addClass("disabled");
        $.post(url("cart-add"), {
            product_id: $b.data("id"),
            quantity: qty,
            color_id: $b.data("color") || $("input[name='color_id']:checked").val() || "",
            size_id: $b.data("size") || $("input[name='size_id']:checked").val() || ""
        }).done(function () {
            AdjiaToast("success", "Produit ajouté au panier");
            refreshDrawer(true);
            if ($b.data("redirect")) { window.location.href = $b.data("redirect"); }
        }).fail(function () {
            AdjiaToast("error", "Impossible d'ajouter ce produit.");
        }).always(function () {
            $b.data("busy", false).removeClass("disabled");
        });
    });

    function cartAction(endpoint, params) {
        $.get(url(endpoint), params).done(function () {
            refreshDrawer(false);
            if ($("body").hasClass("page-cart")) { window.location.reload(); }
        }).fail(function () { AdjiaToast("error", "Action impossible, réessayez."); });
    }
    $(document).on("click", ".js-cart-remove", function () { cartAction("cart-delete", { id: $(this).data("row") }); });
    $(document).on("click", ".js-cart-inc", function () { cartAction("cart-increase", { id: $(this).data("row") }); });
    $(document).on("click", ".js-cart-dec", function () {
        cartAction("cart-decrease", { id: $(this).data("row"), quantity: $(this).data("qty") });
    });

    /* ---------- Favoris & comparaison ---------- */
    function toggleList(endpoint, id, label) {
        $.get(url(endpoint), { product_id: id }).done(function (res) {
            AdjiaToast(res.status === 1 ? "success" : "warning", res.message || label);
            if (res.status === 0 && res.message === "Login First") {
                var $m = $("#sign");
                if ($m.length && window.bootstrap) { bootstrap.Modal.getOrCreateInstance($m[0]).show(); }
            }
        }).fail(function () { AdjiaToast("error", "Une erreur est survenue."); });
    }
    $(document).on("click", ".js-wishlist", function (e) { e.preventDefault(); toggleList("wishlist-add", $(this).data("id"), "Ajouté aux favoris"); });
    $(document).on("click", ".js-compare", function (e) { e.preventDefault(); toggleList("compare-add", $(this).data("id"), "Ajouté à la comparaison"); });

    /* ---------- Newsletter ---------- */
    $(document).on("submit", ".js-subscribe", function (e) {
        e.preventDefault();
        var $f = $(this), email = $.trim($f.find("input[type=email]").val());
        if (!email) { return; }
        $.post(url("subscribe"), { subscribe: email }).done(function () {
            AdjiaToast("success", "Merci pour votre inscription !");
            $f[0].reset();
        }).fail(function (xhr) {
            var msg = "Inscription impossible pour le moment.";
            if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                msg = xhr.responseJSON.errors.subscribe[0];
            }
            AdjiaToast("warning", msg);
        });
    });

    /* ---------- Sélecteur de quantité (fiche produit / panier) ---------- */
    $(document).on("click", ".js-qty-plus, .js-qty-minus", function () {
        var $i = $($(this).data("target")), v = parseInt($i.val(), 10) || 1;
        v += $(this).hasClass("js-qty-plus") ? 1 : -1;
        $i.val(Math.max(1, v));
    });

    /* ---------- Suivi des clics (WhatsApp, appel, e-mail, CTA) ---------- */
    function trackType(a) {
        var t = a.getAttribute("data-track");
        if (t) { return t; }
        var h = (a.getAttribute("href") || "").toLowerCase();
        if (h.indexOf("wa.me") > -1 || h.indexOf("whatsapp.com") > -1) { return "whatsapp"; }
        if (h.indexOf("tel:") === 0) { return "call"; }
        if (h.indexOf("mailto:") === 0) { return "email"; }
        return null;
    }
    document.addEventListener("click", function (e) {
        var a = e.target.closest("a[href], [data-track]");
        if (!a) { return; }
        var type = trackType(a);
        if (!type) { return; }
        var fd = new FormData();
        fd.append("_token", csrf);
        fd.append("type", type);
        fd.append("label", (a.getAttribute("data-track-label") || a.getAttribute("aria-label") || a.textContent || "").replace(/\s+/g, " ").trim().slice(0, 150));
        fd.append("target", (a.getAttribute("href") || "").slice(0, 500));
        fd.append("page", location.pathname.slice(0, 255));
        if (a.getAttribute("data-product-id")) { fd.append("product_id", a.getAttribute("data-product-id")); }
        if (navigator.sendBeacon) { navigator.sendBeacon(url("track"), fd); }
        else { $.ajax({ url: url("track"), method: "POST", data: fd, processData: false, contentType: false }); }
    }, true);
})(jQuery);
