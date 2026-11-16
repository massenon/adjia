/* Module Comptabilité : filtre instantané des tableaux, cases à cocher, totaux de sélection (lettrage, pointage), listes de recherche. */
(function () {
    'use strict';

    var nf = new Intl.NumberFormat('fr-FR');
    function sansAccents(t) { return String(t).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); }

    /* ---- Filtre instantané d'un tableau (le plan comptable d'une classe) ---- */
    document.querySelectorAll('[data-filtre-table]').forEach(function (champ) {
        var lignes = document.querySelectorAll(champ.dataset.filtreTable + ' tbody tr');
        var compte = document.getElementById(champ.dataset.filtreCompte || '');
        champ.addEventListener('input', function () {
            var motif = sansAccents(champ.value.trim()), n = 0;
            lignes.forEach(function (tr) {
                var visible = motif === '' || sansAccents(tr.textContent).indexOf(motif) !== -1;
                tr.hidden = !visible;
                if (visible) { n++; }
            });
            if (compte) { compte.textContent = n + ' compte(s) affiché(s)'; }
        });
    });

    /* ---- Tout cocher ---- */
    document.querySelectorAll('[data-tout-cocher]').forEach(function (maitre) {
        maitre.addEventListener('change', function () {
            document.querySelectorAll(maitre.dataset.toutCocher).forEach(function (c) { if (!c.disabled) { c.checked = maitre.checked; } });
            maitre.dispatchEvent(new CustomEvent('selection', { bubbles: true }));
        });
    });

    /* ---- Totaux d'une sélection de lignes (lettrage : débits = crédits ; pointage : somme) ---- */
    document.querySelectorAll('[data-selection]').forEach(function (zone) {
        var cases = document.querySelectorAll(zone.dataset.selection);
        var sortieD = zone.querySelector('[data-somme-debit]'), sortieC = zone.querySelector('[data-somme-credit]'), sortieE = zone.querySelector('[data-somme-ecart]'), sortieN = zone.querySelector('[data-somme-nombre]');
        var bouton = zone.querySelector('[data-bouton-equilibre]');
        function maj() {
            var d = 0, c = 0, n = 0;
            cases.forEach(function (x) { if (x.checked) { d += parseInt(x.dataset.debit || '0', 10); c += parseInt(x.dataset.credit || '0', 10); n++; } });
            if (sortieD) { sortieD.textContent = nf.format(d); }
            if (sortieC) { sortieC.textContent = nf.format(c); }
            if (sortieE) { sortieE.textContent = nf.format(d - c); }
            if (sortieN) { sortieN.textContent = n; }
            var ok = n >= 2 && d === c && d > 0;
            zone.dataset.etat = ok ? 'ok' : 'ko';
            if (bouton) { bouton.disabled = zone.dataset.mode === 'equilibre' ? !ok : n < 1; }
        }
        cases.forEach(function (x) { x.addEventListener('change', maj); });
        document.addEventListener('selection', maj);
        maj();
    });

    /* ---- Liste de recherche (comptes, clients, fournisseurs) : alimente un <datalist> au fil de la frappe (délégation : les lignes ajoutées après coup fonctionnent aussi) ---- */
    var minuteur;
    document.addEventListener('input', function (e) {
        var champ = e.target;
        if (!champ.matches || !champ.matches('input[data-recherche]') || !champ.dataset.recherche) { return; }
        var liste = document.getElementById(champ.getAttribute('list'));
        var q = champ.value.trim();
        if (!liste || q.length < 1) { return; }
        clearTimeout(minuteur);
        minuteur = setTimeout(function () {
            var url = champ.dataset.recherche + (champ.dataset.recherche.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(q);
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : { results: [] }; })
                .then(function (d) {
                    liste.innerHTML = '';
                    d.results.forEach(function (x) {
                        var o = document.createElement('option');
                        o.value = x.id ? x.text + ' [' + x.id + ']' : x.text;
                        liste.appendChild(o);
                    });
                }).catch(function () { /* la saisie libre reste possible */ });
        }, 200);
    });
}());
