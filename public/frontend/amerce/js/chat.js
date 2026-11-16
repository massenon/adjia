/**
 * Adjia — assistant de chat (chargé à la demande par la bulle #adjia-chat-btn ; voir docs/CHAT.md).
 * Tout le contenu venant du serveur est inséré avec textContent / setAttribute : aucun HTML n'est jamais interprété.
 */
(function () {
    "use strict";

    var STORE = "adjia-chat-cid";
    var RAPIDES = ["Demander un devis", "Commander via WhatsApp", "Suivre ma commande", "Voir les produits", "Parler à quelqu’un"];
    var btn, panel, log, form, input, sendBtn, typing, cfg, cid = null, busy = false, reopen = false, confirmTimer = null;
    var lastFocus = null;

    function el(tag, attrs, text) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
        if (text !== undefined) { node.textContent = text; }
        return node;
    }

    function token() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ""; }
    function save(v) { try { v ? localStorage.setItem(STORE, v) : localStorage.removeItem(STORE); } catch (e) { /* stockage indisponible : la conversation reste en mémoire */ } }
    function load() { try { return localStorage.getItem(STORE); } catch (e) { return null; } }

    function post(path, data) {
        return fetch(cfg.url + "/" + path, {
            method: "POST",
            headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": token(), "X-Requested-With": "XMLHttpRequest" },
            body: JSON.stringify(Object.assign({ cid: cid }, data || {})),
            credentials: "same-origin"
        }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, json: j }; }); });
    }

    /* ---------- construction du panneau ---------- */
    function build() {
        panel = el("div", { id: "adjia-chat-panel", "class": "ac-panel", role: "dialog", "aria-modal": "true", "aria-labelledby": "ac-title", "aria-describedby": "ac-privacy", hidden: "" });

        var head = el("div", { "class": "ac-head" });
        head.appendChild(el("h2", { id: "ac-title", "class": "ac-title" }, "Assistant ADJIA"));
        var clear = el("button", { type: "button", "class": "ac-icon ac-clear", "aria-label": "Effacer la conversation" }, "Effacer");
        clear.addEventListener("click", function () { clearConversation(clear); });
        var close = el("button", { type: "button", "class": "ac-icon ac-close", "aria-label": "Fermer l’assistant" }, "✕");
        close.addEventListener("click", function () { closePanel(true); });
        head.appendChild(clear);
        head.appendChild(close);
        panel.appendChild(head);

        var privacy = el("p", { id: "ac-privacy", "class": "ac-privacy" });
        privacy.appendChild(document.createTextNode("Vos messages sont enregistrés pour vous répondre et améliorer l’assistant, " + cfg.retention + " jours au plus. N’y écrivez pas de données sensibles. "));
        var pl = el("a", { href: cfg.privacy }, "Politique de confidentialité");
        privacy.appendChild(pl);
        panel.appendChild(privacy);

        log = el("div", { "class": "ac-log", role: "log", "aria-live": "polite", "aria-relevant": "additions", tabindex: "0", "aria-label": "Conversation" });
        panel.appendChild(log);

        typing = el("div", { "class": "ac-typing", role: "status", hidden: "" });
        typing.appendChild(el("span", { "class": "ac-sr" }, "L’assistant écrit…"));
        typing.appendChild(el("span", { "class": "ac-dots", "aria-hidden": "true" }, "● ● ●"));
        panel.appendChild(typing);

        form = el("form", { "class": "ac-form", novalidate: "" });
        var label = el("label", { "for": "ac-input", "class": "ac-sr" }, "Votre message");
        input = el("input", { id: "ac-input", type: "text", name: "message", maxlength: "500", autocomplete: "off", placeholder: "Écrivez votre question…", enterkeyhint: "send" });
        sendBtn = el("button", { type: "submit", "class": "ac-send" }, "Envoyer");
        form.appendChild(label);
        form.appendChild(input);
        form.appendChild(sendBtn);
        form.addEventListener("submit", function (e) { e.preventDefault(); sendText(input.value); });
        panel.appendChild(form);
        panel.appendChild(el("p", { "class": "ac-hint" }, "Raccourci : Alt + Maj + C"));

        panel.addEventListener("keydown", onKey);
        document.body.appendChild(panel);
    }

    /* ---------- messages ---------- */
    function scrollEnd() { log.scrollTop = log.scrollHeight; }

    function bubble(role, text) {
        var wrap = el("div", { "class": "ac-msg ac-" + role });
        (text || "").split(/\n+/).forEach(function (line) { if (line.trim() !== "") { wrap.appendChild(el("p", {}, line)); } });
        log.appendChild(wrap);
        return wrap;
    }

    function linkButton(b) {
        var a = el("a", { "class": "ac-btn", href: b.url }, b.label);
        if (b.externe) { a.setAttribute("target", "_blank"); a.setAttribute("rel", "noopener noreferrer"); }
        return a;
    }

    function quoteButton(label, service, product) {
        var attrs = { type: "button", "class": "ac-btn", "data-quote-open": "" };
        if (service) { attrs["data-quote-service"] = service; }
        if (product) { attrs["data-quote-product"] = product; }
        var b = el("button", attrs, label);
        b.addEventListener("click", function () { reopen = true; closePanel(false); });
        return b;
    }

    function actionButton(b) {
        var node = el("button", { type: "button", "class": "ac-btn" }, b.label);
        node.addEventListener("click", function () {
            if (b.action === "suivi") { trackingForm(); }
            else if (b.action === "rappel") { callbackForm(); }
            else if (b.action === "transfert") { whatsappHandoff(); }
        });
        return node;
    }

    function actions(host, buttons) {
        if (!buttons || !buttons.length) { return; }
        var row = el("div", { "class": "ac-actions" });
        buttons.forEach(function (b) {
            if (b.type === "devis") { row.appendChild(quoteButton(b.label, b.service)); }
            else if (b.type === "lien" && typeof b.url === "string") { row.appendChild(linkButton(b)); }
            else if (b.type === "action") { row.appendChild(actionButton(b)); }
        });
        host.appendChild(row);
    }

    function cards(host, items) {
        if (!items || !items.length) { return; }
        var list = el("ul", { "class": "ac-cards" });
        items.forEach(function (c) {
            var li = el("li", { "class": "ac-card" });
            if (c.image) {
                var img = el("img", { src: c.image, alt: "", width: "64", height: "64", loading: "lazy", decoding: "async" });
                li.appendChild(img);
            }
            var body = el("div", { "class": "ac-card-body" });
            body.appendChild(el("a", { "class": "ac-card-title", href: c.url }, c.titre));
            if (c.prix) { body.appendChild(el("span", { "class": "ac-price" }, c.prix)); }
            if (c.type === "produit") {
                var row = el("div", { "class": "ac-actions" });
                if (c.whatsapp) { row.appendChild(linkButton({ label: "Commander via WhatsApp", url: c.whatsapp, externe: true })); }
                row.appendChild(quoteButton("Demander un devis", null, c.devis_produit));
                body.appendChild(row);
            }
            li.appendChild(body);
            list.appendChild(li);
        });
        host.appendChild(list);
    }

    function votes(host, id) {
        var row = el("div", { "class": "ac-votes", role: "group", "aria-label": "Cette réponse vous a-t-elle aidé ?" });
        var thanks = el("span", { "class": "ac-thanks", role: "status" });
        [["Utile", 1], ["Pas utile", -1]].forEach(function (v) {
            var b = el("button", { type: "button", "class": "ac-vote", "aria-pressed": "false" }, v[0]);
            b.addEventListener("click", function () {
                post("vote", { message: id, vote: v[1] }).then(function (r) {
                    if (!r.ok) { return; }
                    Array.prototype.forEach.call(row.querySelectorAll("button"), function (o) { o.setAttribute("aria-pressed", "false"); });
                    b.setAttribute("aria-pressed", "true");
                    thanks.textContent = "Merci pour votre avis.";
                });
            });
            row.appendChild(b);
        });
        row.appendChild(thanks);
        host.appendChild(row);
    }

    function render(m) {
        var wrap = bubble(m.role, m.texte);
        if (m.role === "assistant") {
            actions(wrap, m.boutons);
            cards(wrap, m.cartes);
            if (m.id) { votes(wrap, m.id); }
        }
        scrollEnd();
        return wrap;
    }

    function system(text) { var w = bubble("assistant", text); scrollEnd(); return w; }

    function quickReplies() {
        var wrap = el("div", { "class": "ac-quick", role: "group", "aria-label": "Réponses rapides" });
        RAPIDES.forEach(function (t) {
            var b = el("button", { type: "button", "class": "ac-chip" }, t);
            b.addEventListener("click", function () { wrap.remove(); sendText(t); });
            wrap.appendChild(b);
        });
        log.appendChild(wrap);
    }

    function greet() {
        bubble("assistant", cfg.accueil);
        quickReplies();
    }

    /* ---------- échanges ---------- */
    function setBusy(v) { busy = v; typing.hidden = !v; sendBtn.disabled = v; if (v) { scrollEnd(); } }

    function sendText(raw) {
        var text = (raw || "").trim();
        if (!text || busy) { return; }
        input.value = "";
        var quick = log.querySelector(".ac-quick");
        if (quick) { quick.remove(); }
        render({ role: "user", texte: text });
        setBusy(true);
        post("message", { message: text }).then(function (r) {
            setBusy(false);
            if (r.ok) {
                cid = r.json.cid; save(cid);
                render(r.json.message);
            } else if (r.status === 429) {
                system((r.json && r.json.message) || "Merci de patienter un instant avant d’écrire à nouveau.");
            } else if (r.status === 422) {
                system("Votre message est vide ou trop long (500 caractères maximum).");
            } else {
                system((r.json && r.json.message) || "Je ne peux pas répondre pour le moment. Vous pouvez demander un devis ou nous écrire sur WhatsApp.");
            }
            input.focus();
        }).catch(function () {
            setBusy(false);
            system("Connexion impossible. Vérifiez votre réseau puis réessayez.");
        });
    }

    function field(form, id, labelText, attrs, hint) {
        var row = el("div", { "class": "ac-field" });
        row.appendChild(el("label", { "for": id }, labelText));
        row.appendChild(el("input", Object.assign({ id: id, "class": "ac-text" }, attrs)));
        var err = el("p", { "class": "ac-error", id: id + "-err", hidden: "" });
        row.appendChild(err);
        form.appendChild(row);
        return row.querySelector("input");
    }

    function showErrors(box, errors) {
        Array.prototype.forEach.call(box.querySelectorAll(".ac-error"), function (e) { e.hidden = true; e.textContent = ""; });
        Object.keys(errors || {}).forEach(function (name) {
            var input = box.querySelector('[name="' + name + '"]');
            var err = input && box.querySelector("#" + input.id + "-err");
            if (err) { err.textContent = errors[name][0]; err.hidden = false; input.setAttribute("aria-invalid", "true"); input.setAttribute("aria-describedby", err.id); }
        });
        var first = box.querySelector('[aria-invalid="true"]');
        if (first) { first.focus(); }
    }

    function inlineForm(title, build, submit) {
        var wrap = el("div", { "class": "ac-msg ac-assistant ac-formbox" });
        wrap.appendChild(el("p", { "class": "ac-formtitle" }, title));
        var f = el("form", { novalidate: "" });
        build(f);
        var go = el("button", { type: "submit", "class": "ac-btn ac-primary" }, "Envoyer");
        var cancel = el("button", { type: "button", "class": "ac-btn" }, "Annuler");
        cancel.addEventListener("click", function () { wrap.remove(); input.focus(); });
        var row = el("div", { "class": "ac-actions" });
        row.appendChild(go); row.appendChild(cancel);
        f.appendChild(row);
        f.addEventListener("submit", function (e) { e.preventDefault(); go.disabled = true; submit(f, wrap, go); });
        wrap.appendChild(f);
        log.appendChild(wrap);
        scrollEnd();
        var first = f.querySelector("input");
        if (first) { first.focus(); }
    }

    function ensureConversation() {
        return cid ? Promise.resolve() : post("conversation").then(function (r) { if (r.ok) { cid = r.json.cid; save(cid); } });
    }

    function trackingForm() {
        ensureConversation().then(function () {
            inlineForm("Suivre ma commande : indiquez le numéro de commande et le téléphone ou l’e-mail utilisé.", function (f) {
                field(f, "ac-num", "Numéro de commande", { name: "numero", type: "text", maxlength: "40", autocomplete: "off", required: "" });
                field(f, "ac-contact", "Téléphone ou e-mail de la commande", { name: "contact", type: "text", maxlength: "120", autocomplete: "off", required: "" });
            }, function (f, wrap, go) {
                post("suivi", { numero: f.elements.numero.value, contact: f.elements.contact.value }).then(function (r) {
                    go.disabled = false;
                    if (r.ok) { wrap.remove(); render(r.json.message); }
                    else if (r.status === 422) { showErrors(f, r.json.errors); }
                    else { wrap.remove(); system((r.json && r.json.message) || "Suivi indisponible pour le moment."); }
                });
            });
        });
    }

    function callbackForm() {
        ensureConversation().then(function () {
            inlineForm("Laissez vos coordonnées : l’équipe vous recontacte.", function (f) {
                field(f, "ac-nom", "Nom", { name: "nom", type: "text", maxlength: "120", autocomplete: "name", required: "" });
                field(f, "ac-tel", "Téléphone / WhatsApp", { name: "telephone", type: "tel", maxlength: "40", autocomplete: "tel", required: "" });
                field(f, "ac-mail", "E-mail (facultatif)", { name: "email", type: "email", maxlength: "190", autocomplete: "email" });
                var trap = el("div", { "class": "ac-trap", "aria-hidden": "true" });
                trap.appendChild(el("input", { name: "website", type: "text", tabindex: "-1", autocomplete: "off" }));
                f.appendChild(trap);
                var c = el("div", { "class": "ac-consent" });
                var cb = el("input", { type: "checkbox", id: "ac-consent", name: "consentement", value: "1" });
                c.appendChild(cb);
                c.appendChild(el("label", { "for": "ac-consent" }, "J’accepte que ces informations soient utilisées pour me recontacter."));
                c.appendChild(el("p", { "class": "ac-error", id: "ac-consent-err", hidden: "" }));
                f.appendChild(c);
            }, function (f, wrap, go) {
                post("rappel", { nom: f.elements.nom.value, telephone: f.elements.telephone.value, email: f.elements.email.value, website: f.elements.website.value, consentement: f.elements.consentement.checked ? 1 : 0 }).then(function (r) {
                    go.disabled = false;
                    if (r.ok) { wrap.remove(); system(r.json.message); }
                    else if (r.status === 422) { showErrors(f, r.json.errors); var e = f.querySelector("#ac-consent-err"); if (r.json.errors && r.json.errors.consentement) { e.textContent = r.json.errors.consentement[0]; e.hidden = false; } }
                    else { system((r.json && r.json.message) || "Envoi impossible pour le moment."); }
                });
            });
        });
    }

    function whatsappHandoff() {
        ensureConversation().then(function () { return post("whatsapp"); }).then(function (r) {
            var wrap = bubble("assistant", r && r.ok ? "Votre conversation est prête sur WhatsApp, avec un résumé de votre demande." : ((r && r.json && r.json.message) || "WhatsApp n’est pas disponible pour le moment."));
            if (r && r.ok) { actions(wrap, [{ type: "lien", label: "Ouvrir WhatsApp", url: r.json.url, externe: true }]); }
            scrollEnd();
        });
    }

    /* ---------- historique, effacement ---------- */
    function restore() {
        cid = load();
        if (!cid) { greet(); return Promise.resolve(); }
        return post("historique").then(function (r) {
            if (!r.ok) { cid = null; save(null); greet(); return; }
            if (!r.json.messages.length) { greet(); return; }
            r.json.messages.forEach(render);
        }).catch(function () { greet(); });
    }

    function clearConversation(button) {
        if (!button.dataset.confirm) {
            button.dataset.confirm = "1";
            button.textContent = "Confirmer ?";
            button.setAttribute("aria-label", "Confirmer l’effacement de la conversation");
            clearTimeout(confirmTimer);
            confirmTimer = setTimeout(function () { resetClear(button); }, 4000);
            return;
        }
        resetClear(button);
        var done = function () { cid = null; save(null); log.textContent = ""; greet(); input.focus(); };
        cid ? post("effacer").then(done, done) : done();
    }

    function resetClear(button) {
        clearTimeout(confirmTimer);
        delete button.dataset.confirm;
        button.textContent = "Effacer";
        button.setAttribute("aria-label", "Effacer la conversation");
    }

    /* ---------- ouverture, fermeture, focus ---------- */
    function focusables() {
        return Array.prototype.filter.call(panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([tabindex="-1"]), [tabindex="0"]'), function (n) { return n.offsetParent !== null; });
    }

    function onKey(e) {
        if (e.key === "Escape") { e.stopPropagation(); closePanel(true); return; }
        if (e.key !== "Tab") { return; }
        var f = focusables();
        if (!f.length) { return; }
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    function openPanel() {
        if (!panel.hidden) { return; }
        lastFocus = document.activeElement;
        panel.hidden = false;
        btn.setAttribute("aria-expanded", "true");
        document.documentElement.classList.add("ac-open");
        scrollEnd();
        input.focus();
    }

    function closePanel(restoreFocus) {
        if (panel.hidden) { return; }
        panel.hidden = true;
        btn.setAttribute("aria-expanded", "false");
        document.documentElement.classList.remove("ac-open");
        if (restoreFocus) { (btn || lastFocus).focus(); }
    }

    function toggle() { panel.hidden ? openPanel() : closePanel(true); }

    window.AdjiaChat = {
        init: function (button) {
            if (btn) { return; }
            btn = button;
            cfg = { url: btn.dataset.url, privacy: btn.dataset.privacy, retention: btn.dataset.retention, accueil: btn.dataset.accueil };
            build();
            btn.addEventListener("click", toggle);
            document.addEventListener("keydown", function (e) {
                if (e.altKey && e.shiftKey && e.code === "KeyC") { e.preventDefault(); toggle(); }
            });
            // Après la fenêtre de devis, on rouvre l'assistant là où le visiteur l'avait laissé.
            var quote = document.getElementById("quoteModal");
            if (quote) {
                quote.addEventListener("hidden.bs.modal", function () { if (reopen) { reopen = false; openPanel(); } });
            }
            var wantOpen = btn.dataset.open === "1";
            restore().then(function () { if (wantOpen) { openPanel(); } });
        }
    };
})();
