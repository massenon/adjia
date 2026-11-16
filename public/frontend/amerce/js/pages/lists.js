/** Adjia - suppression d'un element des favoris / de la comparaison. */
(function ($) {
    "use strict";
    $(document).on("click", ".js-list-remove", function () {
        var $b = $(this);
        if ($b.data("busy")) { return; }
        $b.data("busy", true);
        $.get($b.data("url"), { id: $b.data("id") })
            .done(function () { window.location.reload(); })
            .fail(function () {
                $b.data("busy", false);
                if (window.AdjiaToast) { AdjiaToast("error", "Suppression impossible, réessayez."); }
            });
    });
})(jQuery);
