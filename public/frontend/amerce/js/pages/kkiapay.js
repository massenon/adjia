/**
 * Adjia — widget KKiaPay. Le montant affiché est celui de la commande enregistrée côté serveur ;
 * la validation se fait uniquement après relecture de la transaction par le serveur.
 */
(function () {
    "use strict";

    var cfgEl = document.getElementById("kkiapay-config");
    if (!cfgEl || typeof openKkiapayWidget !== "function") { return; }
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute("content");
    var errorEl = document.getElementById("kkiapay-error");

    function open() {
        errorEl.textContent = "";
        openKkiapayWidget({
            amount: parseInt(cfgEl.getAttribute("data-amount"), 10),
            api_key: cfgEl.getAttribute("data-key"),
            sandbox: cfgEl.getAttribute("data-sandbox") === "true",
            data: cfgEl.getAttribute("data-reference"),
            theme: "#2F3BA2"
        });
    }

    addSuccessListener(function (response) {
        fetch(cfgEl.getAttribute("data-verify-url"), {
            method: "POST",
            headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": csrf },
            credentials: "same-origin",
            body: JSON.stringify({ transactionId: response.transactionId })
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                errorEl.textContent = cfgEl.getAttribute("data-msg-unconfirmed");
            }
        }).catch(function () {
            errorEl.textContent = cfgEl.getAttribute("data-msg-unconfirmed");
        });
    });
    addFailedListener(function () {
        errorEl.textContent = cfgEl.getAttribute("data-msg-failed");
    });

    document.getElementById("kkiapay-open").addEventListener("click", open);
    open();
})();
