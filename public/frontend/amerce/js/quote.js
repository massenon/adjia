/**
 * Adjia — modale « Demander un devis gratuit » (#quoteModal, composant x-front.quote-modal).
 * Ouverture : tout élément [data-quote-open] (data-quote-service = identifiant du service, data-quote-product = produit demandé).
 * Soumission AJAX vers /devis (JSON 200 / 422). Bootstrap gère le piège de focus, Échap et aria-modal.
 */
(function () {
    "use strict";

    var modalEl = document.getElementById("quoteModal");
    if (!modalEl || !window.bootstrap) { return; }

    var form = document.getElementById("quote-form");
    var formView = document.getElementById("quote-form-view");
    var successView = document.getElementById("quote-success-view");
    var summary = document.getElementById("quote-summary");
    var submit = document.getElementById("quote-submit");
    var service = document.getElementById("quote-service");
    var product = document.getElementById("quote-produit");
    var productLine = document.getElementById("quote-product");
    var productName = document.getElementById("quote-product-name");
    var fileInput = document.getElementById("quote-fichier");
    var fields = ["nom", "telephone", "email", "service", "dimensions", "message", "fichier", "consentement"];
    var MAX_BYTES = 5 * 1024 * 1024;
    var opener = null;
    var done = false;

    function modal() { return bootstrap.Modal.getOrCreateInstance(modalEl); }

    // Liens historiques « Demander un devis » (sans attribut) qui pointent vers la page contact : ils ouvrent aussi la modale.
    function isQuoteTrigger(a) {
        if (a.hasAttribute("data-quote-open")) { return true; }
        var href = a.getAttribute("href") || "";
        return /devis/i.test(a.textContent) && /\/contact\/?(\?|#|$)/.test(href.replace(/^https?:\/\/[^/]+/, ""));
    }

    function field(name) { return document.getElementById("quote-" + name); }
    function errorBox(name) { return document.getElementById("quote-err-" + name); }

    function showError(name, message) {
        var box = errorBox(name), input = field(name);
        if (!box) { return; }
        box.textContent = message;
        box.hidden = false;
        if (input) { input.setAttribute("aria-invalid", "true"); }
    }

    function clearErrors() {
        fields.forEach(function (name) {
            var box = errorBox(name), input = field(name);
            if (box) { box.hidden = true; box.textContent = ""; }
            if (input) { input.removeAttribute("aria-invalid"); }
        });
        summary.hidden = true;
        summary.textContent = "";
    }

    function focusFirstError() {
        for (var i = 0; i < fields.length; i++) {
            var input = field(fields[i]);
            if (input && input.getAttribute("aria-invalid") === "true") { input.focus(); return; }
        }
    }

    function reset() {
        form.reset();
        clearErrors();
        formView.hidden = false;
        successView.hidden = true;
        submit.disabled = false;
        done = false;
    }

    function open(trigger) {
        if (done) { reset(); }
        opener = trigger;
        var wanted = (trigger && trigger.getAttribute("data-quote-service")) || modalEl.getAttribute("data-default-service") || "";
        service.value = wanted;
        if (service.value !== wanted) { service.value = ""; }
        var name = (trigger && trigger.getAttribute("data-quote-product")) || "";
        product.value = name;
        productName.textContent = name;
        productLine.hidden = name === "";
        modal().show();
    }

    document.addEventListener("click", function (event) {
        var a = event.target.closest("a, button");
        if (!a || (a.tagName === "A" ? !isQuoteTrigger(a) : !a.hasAttribute("data-quote-open"))) { return; }
        event.preventDefault();
        open(a);
    });

    modalEl.addEventListener("shown.bs.modal", function () {
        if (!done) { (field("nom") || form.elements[0]).focus(); }
    });
    modalEl.addEventListener("hidden.bs.modal", function () {
        if (opener && document.contains(opener) && typeof opener.focus === "function") { opener.focus(); }
    });

    function validateLocally() {
        clearErrors();
        var ok = true;
        if (!field("nom").value.trim()) { showError("nom", "Indiquez votre nom."); ok = false; }
        if (!/^\+?[0-9().\s-]{8,}$/.test(field("telephone").value.trim())) { showError("telephone", "Indiquez un numéro valide (chiffres, espaces et + uniquement)."); ok = false; }
        if (!service.value) { showError("service", "Choisissez un service dans la liste."); ok = false; }
        if (!field("consentement").checked) { showError("consentement", "Merci d’accepter l’utilisation de vos informations pour répondre à votre demande."); ok = false; }
        var file = fileInput.files[0];
        if (file && file.size > MAX_BYTES) { showError("fichier", "Le fichier dépasse 5 Mo."); ok = false; }
        if (!ok) {
            summary.textContent = "Le formulaire contient des erreurs : corrigez les champs signalés.";
            summary.hidden = false;
            focusFirstError();
        }
        return ok;
    }

    function toast(type, text) {
        if (typeof window.AdjiaToast === "function") { window.AdjiaToast(type, text); }
    }

    function succeed(data) {
        done = true;
        document.getElementById("quote-success-text").textContent = data.message || "";
        var wa = document.getElementById("quote-whatsapp");
        wa.hidden = !data.whatsapp_url;
        if (data.whatsapp_url) { wa.href = data.whatsapp_url; }
        formView.hidden = true;
        successView.hidden = false;
        document.getElementById("quote-success-title").focus();
        toast("success", data.message || "Demande envoyée");
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        if (!validateLocally()) { return; }
        submit.disabled = true;
        var csrf = document.querySelector('meta[name="csrf-token"]');
        fetch(modalEl.getAttribute("data-action"), {
            method: "POST",
            body: new FormData(form),
            headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest", "X-CSRF-TOKEN": csrf ? csrf.getAttribute("content") : "" },
            credentials: "same-origin"
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) { return { status: response.status, data: data }; });
        }).then(function (result) {
            if (result.status === 200) { succeed(result.data); return; }
            submit.disabled = false;
            if (result.status === 422 && result.data.errors) {
                clearErrors();
                Object.keys(result.data.errors).forEach(function (name) { showError(name, result.data.errors[name][0]); });
                summary.textContent = "Le formulaire contient des erreurs : corrigez les champs signalés.";
                summary.hidden = false;
                focusFirstError();
                return;
            }
            var text = result.status === 429 ? "Trop de demandes envoyées. Réessayez dans une minute." : "L’envoi a échoué. Réessayez ou contactez-nous sur WhatsApp.";
            summary.textContent = text;
            summary.hidden = false;
            toast("error", text);
        }).catch(function () {
            submit.disabled = false;
            summary.textContent = "Connexion impossible. Vérifiez votre réseau puis réessayez.";
            summary.hidden = false;
            toast("error", "Connexion impossible.");
        });
    });
}());
