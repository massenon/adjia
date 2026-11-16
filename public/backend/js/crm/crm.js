/* CRM : utilitaires communs (toasts SweetAlert2, formulaires AJAX, suppression, sélecteur de client). */
(function () {
    'use strict';

    var CRM = window.CRM = window.CRM || {};
    var CLE_TOAST = 'crm_toast';

    CRM.toast = function (message, icone) {
        if (!window.Swal) { return; }
        Swal.fire({
            toast: true, position: 'top-end', icon: icone || 'success', title: message,
            showConfirmButton: false, timer: 3500, timerProgressBar: true
        });
    };

    /** Mémorise un message à afficher après le rechargement de la page. */
    CRM.recharger = function (message) {
        try { sessionStorage.setItem(CLE_TOAST, message); } catch (e) { /* stockage indisponible */ }
        window.location.reload();
    };

    CRM.requete = function (url, options) {
        options = options || {};
        options.headers = Object.assign({
            'X-CSRF-TOKEN': CRM.csrf,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }, options.headers || {});
        options.credentials = 'same-origin';
        return fetch(url, options).then(function (reponse) {
            return reponse.json().catch(function () { return {}; }).then(function (donnees) {
                return { ok: reponse.ok, statut: reponse.status, donnees: donnees };
            });
        });
    };

    function messageErreur(res) {
        if (res.statut === 403) { return 'Action non autorisée.'; }
        if (res.statut === 419) { return 'Session expirée : rechargez la page.'; }
        return (res.donnees && res.donnees.message) || 'Une erreur est survenue.';
    }

    CRM.effacerErreurs = function (form) {
        form.querySelectorAll('[data-crm-erreur]').forEach(function (n) { n.remove(); });
        Array.prototype.forEach.call(form.elements, function (c) { c.classList && c.classList.remove('is-invalid'); });
    };

    /** Affiche les erreurs 422 sous chaque champ (le champ « a.0 » est rattaché à « a »). */
    CRM.afficherErreurs = function (form, erreurs) {
        Object.keys(erreurs || {}).forEach(function (nom) {
            var champ = form.elements[nom.replace(/\.\d+$/, '')];
            if (champ && champ.length !== undefined && !champ.tagName) { champ = champ[champ.length - 1]; }
            if (!champ) { return; }
            champ.classList.add('is-invalid');
            var div = document.createElement('div');
            div.className = 'invalid-feedback d-block';
            div.setAttribute('data-crm-erreur', '');
            div.textContent = erreurs[nom][0];
            var cible = champ.closest('.form-check') || champ;
            cible.insertAdjacentElement('afterend', div);
        });
    };

    /** Formulaires [data-crm-form] envoyés en AJAX ; data-apres : recharger | detail | rapport. */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('[data-crm-form]')) { return; }
        e.preventDefault();

        var boutons = document.querySelectorAll('button[type=submit][form="' + form.id + '"], #' + form.id + ' button[type=submit]');
        CRM.effacerErreurs(form);
        boutons.forEach(function (b) { b.disabled = true; });

        CRM.requete(form.action, { method: 'POST', body: new FormData(form) }).then(function (res) {
            if (res.statut === 422) {
                CRM.afficherErreurs(form, res.donnees.errors);
                CRM.toast('Veuillez corriger les champs signalés.', 'error');
            } else if (!res.ok) {
                CRM.toast(messageErreur(res), 'error');
            } else {
                var apres = form.getAttribute('data-apres');
                if (apres === 'recharger') {
                    CRM.recharger(res.donnees.message);
                    return;
                }
                CRM.toast(res.donnees.message);
                CRM.sale = true;
                form.dispatchEvent(new CustomEvent('crm:succes', { bubbles: true, detail: res.donnees }));
            }
        }).catch(function () {
            CRM.toast('Erreur réseau, réessayez.', 'error');
        }).then(function () {
            boutons.forEach(function (b) { b.disabled = false; });
        });
    });

    /** Boutons [data-crm-url] : requête AJAX (méthode data-methode) avec confirmation SweetAlert2 optionnelle. */
    document.addEventListener('click', function (e) {
        var bouton = e.target.closest('[data-crm-url]');
        if (!bouton) { return; }
        e.preventDefault();

        var executer = function () {
            var corps = new FormData();
            corps.append('_method', bouton.getAttribute('data-methode') || 'POST');
            CRM.requete(bouton.getAttribute('data-crm-url'), { method: 'POST', body: corps }).then(function (res) {
                if (res.ok) { CRM.recharger(res.donnees.message); } else { CRM.toast(messageErreur(res), 'error'); }
            });
        };

        var question = bouton.getAttribute('data-confirmation');
        if (!question) { executer(); return; }
        Swal.fire({
            title: 'Confirmer', text: question, icon: 'warning', showCancelButton: true,
            confirmButtonColor: '#dc3545', confirmButtonText: 'Oui, continuer', cancelButtonText: 'Annuler'
        }).then(function (r) { if (r.isConfirmed) { executer(); } });
    });

    /** Sélecteur de client (select2 + recherche serveur) pour les modales. */
    CRM.initSelectClient = function (select, modale) {
        if (!window.jQuery || !jQuery.fn.select2) { return; }
        jQuery(select).select2({
            theme: 'bootstrap', width: '100%', dropdownParent: jQuery(modale), placeholder: 'Rechercher un client…',
            minimumInputLength: 0, language: { noResults: function () { return 'Aucun résultat'; }, searching: function () { return 'Recherche…'; } },
            ajax: { url: select.getAttribute('data-url'), dataType: 'json', delay: 250, data: function (p) { return { q: p.term || '' }; } }
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Les modales sont rattachées au body : sinon la barre latérale du thème passe au-dessus d'elles.
        document.querySelectorAll('.page-content .modal').forEach(function (m) { document.body.appendChild(m); });
        try {
            var message = sessionStorage.getItem(CLE_TOAST);
            if (message) { sessionStorage.removeItem(CLE_TOAST); CRM.toast(message); }
        } catch (e) { /* stockage indisponible */ }
    });
}());
