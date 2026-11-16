/**
 * Adjia — page de commande : validation en ligne accessible, taxes et livraison en AJAX,
 * état de chargement du bouton, mémorisation du panier (rappel consenti) et zones propres à chaque mode de paiement.
 */
(function ($) {
    "use strict";

    var cfgEl = document.getElementById("checkout-config");
    var form = document.getElementById("paymentForm");
    if (!cfgEl || !form) { return; }
    var cfg = {
        taxUrl: cfgEl.getAttribute("data-tax-url"),
        captureUrl: cfgEl.getAttribute("data-capture-url"),
        msgPayment: cfgEl.getAttribute("data-msg-payment"),
        msgSummary: cfgEl.getAttribute("data-msg-summary")
    };
    var csrf = $('meta[name="csrf-token"]').attr("content");
    var $button = $("#payButton");

    /* ---------- Taxes et livraison (le total reste visible, y compris sur mobile) ---------- */
    function refreshTotals(country) {
        $.ajax({
            url: cfg.taxUrl,
            method: "POST",
            data: { country: country, _token: csrf },
            success: function (data) {
                $("#tax-show-curr").text(data.tax_show);
                $("#delivery-charge-curr").text(data.delivery_charge_curr);
                $("#total-cost-curr, #total-cost-mobile").text(data.total_cost_curr);
            }
        });
    }
    if ($("#billing_country").val()) { refreshTotals($("#billing_country").val()); }
    $("#billing_country").on("change", function () { refreshTotals($(this).val()); });

    /* ---------- Validation en ligne ---------- */
    function errorBox(field) {
        var id = "err-" + field.name;
        var $box = $("#" + id);
        if (!$box.length) {
            $box = $('<p class="field-error" role="alert"></p>').attr("id", id);
            var $anchor = $(field).closest(".checkbox-wrap").length ? $(field).closest(".checkbox-wrap") : $(field);
            $anchor.after($box);
        }
        return $box;
    }

    function message(field) {
        var v = field.value.trim();
        if (field.type === "checkbox") {
            return field.required && !field.checked ? field.getAttribute("data-msg-required") : "";
        }
        if (field.required && v === "") { return field.getAttribute("data-msg-required"); }
        if (v !== "" && field.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { return field.getAttribute("data-msg-pattern"); }
        if (v !== "" && field.pattern && !new RegExp("^(?:" + field.pattern + ")$").test(v)) { return field.getAttribute("data-msg-pattern"); }
        return "";
    }

    function check(field) {
        var msg = message(field);
        var $box = errorBox(field);
        $(field).attr("aria-invalid", msg ? "true" : "false");
        if (msg) {
            $(field).attr("aria-describedby", $box.attr("id"));
            $box.text(msg);
        } else {
            $(field).removeAttr("aria-describedby");
            $box.text("");
        }
        return msg === "";
    }

    $(form).find("input[required], select[required], input[type=email], input[pattern]").on("blur change", function () {
        if (this.type === "checkbox" || this.value !== "" || $(this).attr("aria-invalid") === "true") { check(this); }
    });

    /* ---------- Zones propres au mode de paiement ---------- */
    function onPaymentChange() {
        $(".pay-extra").addClass("d-none");
        $('input[name="payment"]:checked').closest(".payment_accordion").find(".pay-extra").removeClass("d-none");
        $("#payment-error").text("");
    }
    $('input[name="payment"]').on("change", onPaymentChange);
    onPaymentChange();

    /* ---------- Envoi : validation, focus sur la première erreur, état de chargement ---------- */
    function setLoading(on) {
        var $labels = $("#payButton .btn-label");
        $("#payButton, [data-submit-mirror]").prop("disabled", on).attr("aria-busy", on ? "true" : "false");
        $labels.text(on ? $button.data("loading") : $button.data("label"));
    }

    form.addEventListener("submit", function (e) {
        var invalid = [];
        $(form).find("input[required], select[required]").each(function () {
            if (!check(this)) { invalid.push(this); }
        });
        $(form).find("input[type=email], input[pattern]").each(function () {
            if (!check(this) && invalid.indexOf(this) === -1) { invalid.push(this); }
        });
        if (!$('input[name="payment"]:checked').length) {
            $("#payment-error").text(cfg.msgPayment);
            if (!invalid.length) { document.getElementById("payment-method-box").scrollIntoView({ behavior: "smooth", block: "center" }); }
            invalid.push(null);
        }
        if (invalid.length) {
            e.preventDefault();
            if (invalid[0]) { invalid[0].focus(); }
            return;
        }
        setLoading(true);
    });

    // Retour arrière du navigateur : le bouton ne doit pas rester bloqué.
    window.addEventListener("pageshow", function () { setLoading(false); });

    var summary = document.getElementById("checkout-summary");
    if (summary) {
        summary.focus();
        var firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid) { firstInvalid.focus(); }
    }

    /* ---------- Rappel de panier (uniquement si la case est cochée) ---------- */
    var captureTimer = null;
    function captureCart() {
        if (!$("#reminder_consent").is(":checked")) { return; }
        var email = $("#billing_email").val().trim();
        var phone = $("#billing_phone").val().trim();
        if (!email && !phone) { return; }
        $.ajax({
            url: cfg.captureUrl,
            method: "POST",
            data: {
                _token: csrf,
                reminder_consent: 1,
                billing_name: $("#billing_name").val(),
                billing_email: email,
                billing_phone: phone
            }
        });
    }
    $("#reminder_consent, #billing_name, #billing_email, #billing_phone").on("change", function () {
        clearTimeout(captureTimer);
        captureTimer = setTimeout(captureCart, 600);
    });
})(jQuery);
