/* Éditeur de document (Facturation) : lignes dynamiques et aperçu des totaux.
 * Le calcul reproduit TotalsCalculator.php avec des BigInt (aucun nombre à virgule flottante) :
 *   total HT ligne = qté × prix × (1 − remise %), arrondi au franc (demi supérieur) ;
 *   TVA = somme des lignes d'un même taux × taux, arrondie une fois par taux.
 * Ce n'est qu'un aperçu : le serveur recalcule et vérifie tout à l'enregistrement. */
(function ($) {
    'use strict';

    var form = document.getElementById('fact-form');
    var zone = document.getElementById('fact-lignes');
    var modele = document.getElementById('fact-ligne-modele');
    var tvaActive = form && form.dataset.tvaActif === '1';
    var compteur = zone ? zone.querySelectorAll('[data-ligne]').length : 0;

    /* ---- Arithmétique exacte ---- */
    function echelle(texte, decimales) {
        var t = String(texte == null ? '' : texte).replace(/\s/g, '').replace(',', '.');
        if (t === '') { return 0n; }
        var m = /^(-?)(\d+)(?:\.(\d+))?$/.exec(t);
        if (!m) { return null; }
        var dec = m[3] || '';
        var n = BigInt(m[2] + (dec + '000').slice(0, decimales).padEnd(decimales, '0'));
        if (dec.length > decimales && Number(dec[decimales]) >= 5) { n += 1n; }
        return m[1] === '-' ? -n : n;
    }
    function diviser(num, den) {
        var neg = num < 0n;
        var q = ((neg ? -num : num) * 2n + den) / (den * 2n);
        return neg ? -q : q;
    }
    var nf = new Intl.NumberFormat('fr-FR');
    function fcfa(n) { return nf.format(Number(n)).replace(/ /g, ' ') + ' FCFA'; }
    function nombre(n) { return nf.format(Number(n)); }

    /* ---- Calcul ---- */
    function recalculer() {
        var bases = {}, brut = 0n, ht = 0n;
        zone.querySelectorAll('[data-ligne]').forEach(function (ligne) {
            var v = function (k) { return ligne.querySelector('[data-calc="' + k + '"]').value; };
            var q = echelle(v('quantite'), 3), p = echelle(v('prix'), 0), r = echelle(v('remise'), 2);
            var t = tvaActive ? echelle(v('tva'), 2) : 0n;
            var cible = ligne.querySelector('[data-total-ligne]');
            if (q === null || p === null || r === null || t === null || r > 10000n || r < 0n) { cible.textContent = '—'; return; }
            var net = diviser(q * p * (10000n - r), 10000000n);
            brut += diviser(q * p, 1000n);
            ht += net;
            bases[t.toString()] = (bases[t.toString()] || 0n) + net;
            cible.textContent = nombre(net);
        });

        var tvaTotal = 0n, html = '';
        Object.keys(bases).map(BigInt).sort(function (a, b) { return a < b ? -1 : a > b ? 1 : 0; }).forEach(function (taux) {
            var m = diviser(bases[taux.toString()] * taux, 10000n);
            tvaTotal += m;
            if (tvaActive) {
                var libelle = (Number(taux) / 100).toString().replace('.', ',');
                html += '<div class="fact-ligne-total"><dt>TVA ' + libelle + ' %</dt><dd>' + fcfa(m) + '</dd></div>';
            }
        });
        var sortie = document.getElementById('fact-totaux');
        sortie.querySelector('[data-t="ht"]').textContent = fcfa(ht);
        sortie.querySelector('[data-t="tva"]').innerHTML = html;
        sortie.querySelector('[data-t="ttc"]').textContent = fcfa(ht + tvaTotal);
        var remise = sortie.querySelector('[data-bloc-remise]');
        remise.hidden = brut === ht;
        sortie.querySelector('[data-t="remise"]').textContent = '- ' + fcfa(brut - ht);
    }

    /* ---- Lignes ---- */
    function ajouterLigne(valeurs) {
        var html = modele.innerHTML.replace(/__I__/g, String(compteur++));
        var tmp = document.createElement('div');
        tmp.innerHTML = html;
        var ligne = tmp.firstElementChild;
        zone.appendChild(ligne);
        if (valeurs) {
            Object.keys(valeurs).forEach(function (cle) {
                var champ = ligne.querySelector('[name$="[' + cle + ']"]');
                if (champ && valeurs[cle] != null) { champ.value = valeurs[cle]; }
            });
        }
        recalculer();

        return ligne;
    }

    if (form && zone && modele && window.BigInt) {
        document.querySelector('[data-ajouter-ligne]').addEventListener('click', function () {
            ajouterLigne().querySelector('input[name$="[designation]"]').focus();
        });
        zone.addEventListener('input', recalculer);
        zone.addEventListener('click', function (e) {
            var bouton = e.target.closest('[data-supprimer-ligne]');
            if (!bouton) { return; }
            if (zone.querySelectorAll('[data-ligne]').length === 1) {
                if (window.Swal) { Swal.fire({ icon: 'info', title: 'Une ligne au minimum', text: 'Un document doit contenir au moins une ligne.', confirmButtonText: 'Compris' }); }
                return;
            }
            bouton.closest('[data-ligne]').remove();
            recalculer();
            document.querySelector('[data-ajouter-ligne]').focus();
        });
        form.addEventListener('submit', function (e) {
            var bouton = form.querySelector('[data-enregistrer]');
            if (bouton.disabled) { e.preventDefault(); return; }
            bouton.disabled = true;
            bouton.textContent = 'Enregistrement…';
        });
        recalculer();
    }

    /* ---- Recherche client (CRM) et produit (catalogue) ---- */
    function ajax(url) {
        return {
            url: url, dataType: 'json', delay: 250, cache: true,
            data: function (p) { return { q: p.term || '' }; },
            processResults: function (d) { return { results: d.results }; }
        };
    }

    if ($ && $.fn.select2 && form) {
        var clientSelect = $('#client_id');
        clientSelect.select2({ width: '100%', allowClear: true, placeholder: 'Rechercher un client du CRM', minimumInputLength: 1, ajax: ajax(form.dataset.rechercheClients), language: { inputTooShort: function () { return 'Saisissez au moins un caractère'; }, noResults: function () { return 'Aucun client trouvé'; }, searching: function () { return 'Recherche…'; } } });
        clientSelect.on('select2:select', function (e) {
            var c = e.params.data;
            [['client_nom', c.nom], ['client_entreprise', c.entreprise], ['client_adresse', c.adresse], ['client_email', c.email], ['client_telephone', c.telephone]].forEach(function (p) {
                var champ = document.getElementById(p[0]);
                if (champ) { champ.value = p[1] || ''; }
            });
        });

        $('[data-ajout-produit]').select2({ width: '280px', placeholder: 'Ajouter un produit du catalogue', minimumInputLength: 1, ajax: ajax(form.dataset.rechercheProduits), language: { inputTooShort: function () { return 'Saisissez au moins un caractère'; }, noResults: function () { return 'Aucun produit trouvé'; }, searching: function () { return 'Recherche…'; } } })
            .on('select2:select', function (e) {
                var l = e.params.data.ligne;
                var vide = zone.querySelectorAll('[data-ligne]');
                var derniere = vide[vide.length - 1];
                var ligne = (vide.length === 1 && derniere.querySelector('input[name$="[designation]"]').value === '' && derniere.querySelector('input[name$="[prix_unitaire]"]').value === '') ? derniere : ajouterLigne();
                Object.keys(l).forEach(function (cle) {
                    var champ = ligne.querySelector('[name$="[' + cle + ']"]');
                    if (champ && l[cle] != null && cle !== 'tva_taux') { champ.value = l[cle]; }
                });
                recalculer();
                $(this).val(null).trigger('change');
            });
    }

    /* ---- Écran de création : sources de pré-remplissage ---- */
    document.querySelectorAll('[data-source-select]').forEach(function (select) {
        var f = select.closest('form');
        if (select.dataset.recherche && $ && $.fn.select2) {
            $(select).select2({ width: '100%', placeholder: 'Rechercher un produit', minimumInputLength: 1, ajax: { url: select.dataset.recherche, dataType: 'json', delay: 250, data: function (p) { return { q: p.term || '' }; }, processResults: function (d) { return { results: d.results }; } }, language: { inputTooShort: function () { return 'Saisissez au moins un caractère'; }, noResults: function () { return 'Aucun produit trouvé'; } } });
        }
        f.addEventListener('submit', function (e) {
            if (!select.value) { e.preventDefault(); select.focus(); return; }
            f.action = f.dataset.actionModele.replace('__ID__', encodeURIComponent(select.value));
        });
    });
}(window.jQuery));
