/**
 * Adjia — page de paiement : taxes/livraison en AJAX, recopie d'adresse,
 * Stripe Elements, Razorpay et affichage des zones propres à chaque passerelle.
 */
(function ($) {
    "use strict";

    var cfgEl = document.getElementById("checkout-config");
    if (!cfgEl) { return; }
    var cfg = {
        taxUrl: cfgEl.getAttribute("data-tax-url"),
        stripeKey: cfgEl.getAttribute("data-stripe-key"),
        userName: cfgEl.getAttribute("data-user-name"),
        userEmail: cfgEl.getAttribute("data-user-email"),
        msgRequired: cfgEl.getAttribute("data-msg-required"),
        msgPayment: cfgEl.getAttribute("data-msg-payment")
    };
    var csrf = $('meta[name="csrf-token"]').attr("content");
    var form = document.getElementById("paymentForm");
    var stripe = null, cardElement = null;

    /* ---------- Taxes & livraison ---------- */
    function refreshTotals(country) {
        $.ajax({
            url: cfg.taxUrl,
            method: "POST",
            data: { country: country, _token: csrf },
            success: function (data) {
                $("#tax-show-curr").text(data.tax_show);
                $("#delivery-charge-curr").text(data.delivery_charge_curr);
                $("#total-cost-curr").text(data.total_cost_curr);
            }
        });
    }
    if ($("#billing_country").val()) { refreshTotals($("#billing_country").val()); }
    $("#billing_country").on("change", function () { refreshTotals($(this).val()); });

    /* ---------- Adresse de livraison identique ---------- */
    var pairs = [
        ["#billing_name", "#shipping_name"], ["#billing_email", "#shipping_email"],
        ["#billing_street_address", "#shipping_street_address"], ["#billing_state", "#shipping_state"],
        ["#billing_zipcode", "#shipping_zipcode"], ["#billing_country", "#shipping_country"]
    ];
    $("#copy_address").on("change", function () {
        var on = this.checked;
        pairs.forEach(function (p) { $(p[1]).val(on ? $(p[0]).val() : ""); });
    });

    /* ---------- Zones propres aux passerelles ---------- */
    function ensureStripe() {
        if (stripe || !window.Stripe || !cfg.stripeKey) { return; }
        stripe = Stripe(cfg.stripeKey);
        cardElement = stripe.elements({ locale: "fr" }).create("card", { hidePostalCode: true });
        cardElement.mount("#cardElement");
    }

    function onPaymentChange() {
        var val = $('input[name="payment"]:checked').val();
        $("#stripe-area, #bank-area").addClass("d-none");
        $("#payButton").removeClass("d-none");
        $("#payButtonN").addClass("d-none");
        $("#payment-error").text("");
        if (val === "creditcard") {
            $("#stripe-area").removeClass("d-none");
            $("#payment_platform").val(2);
            ensureStripe();
        } else {
            $("#payment_platform").val("");
        }
        if (val === "bank") { $("#bank-area").removeClass("d-none"); }
        if (val === "razorpay") {
            $("#payButton").addClass("d-none");
            $("#payButtonN").removeClass("d-none");
        }
    }
    $('input[name="payment"]').on("change", onPaymentChange);
    onPaymentChange();

    /* ---------- Validation avant envoi ---------- */
    function validate() {
        $(form).find("[aria-invalid]").attr("aria-invalid", "false");
        if (!$('input[name="payment"]:checked').length) {
            $("#payment-error").text(cfg.msgPayment);
            document.getElementById("payment-method-box").scrollIntoView({ behavior: "smooth", block: "center" });
            return false;
        }
        if (!form.checkValidity()) {
            $(form).find(":invalid").attr("aria-invalid", "true");
            form.reportValidity();
            return false;
        }
        return true;
    }

    /* ---------- Stripe : création du moyen de paiement ---------- */
    $("#payButton").on("click", function (e) {
        var val = $('input[name="payment"]:checked').val();
        if (!validate()) { e.preventDefault(); return; }
        if (val !== "creditcard") { return; }
        e.preventDefault();
        if (!stripe || !cardElement) { return; }
        stripe.createPaymentMethod("card", cardElement, {
            billing_details: { name: cfg.userName, email: cfg.userEmail }
        }).then(function (res) {
            if (res.error) {
                $("#cardErrors").text(res.error.message);
            } else {
                $("#paymentMethod").val(res.paymentMethod.id);
                form.submit();
            }
        });
    });

    /* ---------- Razorpay ---------- */
    $(document).on("click", ".buy_now", function (e) {
        e.preventDefault();
        if (!window.Razorpay) { return; }
        var amount = $("#pay-to-razorpay").val();
        var rzp = new Razorpay({
            key: $("#razorpay-key").val(),
            amount: amount * 100,
            name: "Adjia Company",
            description: "Paiement",
            handler: function (response) {
                $("#razorpay-payment-id").val(response.razorpay_payment_id);
                $("#agree").prop("required", false);
                if (window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById("show-razor-thanks")).show();
                }
            },
            theme: { color: "#2F3BA2" }
        });
        rzp.open();
    });
})(jQuery);
