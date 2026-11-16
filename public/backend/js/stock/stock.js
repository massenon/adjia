/* Modules Stock et Achats : listes déroulantes d'articles (Select2 AJAX), formulaire de mouvement, lignes dynamiques
 * (bon de commande, nomenclature) et aperçu du total du bon. Le serveur recalcule et vérifie tout à l'enregistrement.
 * Aucun nombre à virgule flottante : les quantités (3 décimales) et les prix (FCFA entiers) sont manipulés en BigInt. */
(function ($) {
    'use strict';

    /* ---- Arithmétique exacte ---- */
    function echelle(texte, decimales) {
        var t = String(texte == null ? '' : texte).replace(/\s/g, '').replace(',', '.');
        if (t === '') { return 0n; }
        var m = /^(\d+)(?:\.(\d+))?$/.exec(t);
        if (!m) { return null; }
        var dec = m[2] || '';
        var n = BigInt(m[1] + dec.slice(0, decimales).padEnd(decimales, '0'));
        if (dec.length > decimales && Number(dec[decimales]) >= 5) { n += 1n; }
        return n;
    }
    var nf = new Intl.NumberFormat('fr-FR');
    function fcfa(n) { return nf.format(Number(n)).replace(/ /g, ' ') + ' FCFA'; }

    /* ---- Listes déroulantes d'articles ---- */
    function initArticle(select, parent) {
        if (!$ || !$.fn.select2 || select.dataset.initialise) { return; }
        select.dataset.initialise = '1';
        var $s = $(select);
        $s.select2({
            width: '100%',
            dropdownParent: parent ? $(parent) : $(document.body),
            placeholder: select.dataset.placeholder || 'Rechercher un article',
            allowClear: false,
            language: { inputTooShort: function () { return 'Tapez pour rechercher'; }, noResults: function () { return 'Aucun résultat'; }, searching: function () { return 'Recherche…'; } },
            ajax: {
                url: select.dataset.url, dataType: 'json', delay: 250,
                data: function (p) {
                    var source = select.dataset.fournisseur ? document.querySelector(select.dataset.fournisseur) : null;
                    return { q: p.term || '', type: select.dataset.type || '', fournisseur_id: source ? source.value : '' };
                },
                processResults: function (r) { return { results: r.results }; }
            }
        });
    }
    function initArticles(racine, parent) {
        (racine || document).querySelectorAll('select[data-stk-article]').forEach(function (s) {
            if (!s.closest('template')) { initArticle(s, parent || s.closest('.modal')); }
        });
    }

    /* ---- Formulaire de mouvement (modale) ---- */
    var modale = document.getElementById('modal-mouvement');
    if (modale) {
        var op = modale.querySelector('[name="operation"]');
        var type = modale.querySelector('[name="type"]');
        var optionsType = Array.prototype.slice.call(type.options);
        var majOperation = function () {
            var o = op.value;
            modale.querySelectorAll('[data-pour]').forEach(function (bloc) {
                var visible = bloc.dataset.pour.split(' ').indexOf(o) !== -1;
                bloc.hidden = !visible;
                bloc.querySelectorAll('input, select, textarea').forEach(function (c) { c.disabled = !visible; });
            });
            type.innerHTML = '';
            optionsType.forEach(function (opt) { if (opt.value === '' || opt.dataset.op === o) { type.appendChild(opt); } });
            var choisi = type.querySelector('option[selected]');
            type.value = choisi ? choisi.value : (type.options[1] ? type.options[1].value : '');
            var libelleEmpl = modale.querySelector('[data-libelle-emplacement]');
            if (libelleEmpl) { libelleEmpl.textContent = o === 'transfert' ? 'Emplacement de départ *' : 'Emplacement *'; }
            var libelleQte = modale.querySelector('[data-libelle-quantite]');
            if (libelleQte) { libelleQte.textContent = o === 'ajustement' ? 'Quantité comptée *' : 'Quantité *'; }
        };
        op.addEventListener('change', majOperation);
        majOperation();
        document.querySelectorAll('[data-stk-mouvement]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (b.dataset.operation) { op.value = b.dataset.operation; majOperation(); }
                var sel = modale.querySelector('[name="article_id"]');
                if (b.dataset.articleId && sel) {
                    sel.innerHTML = '';
                    sel.appendChild(new Option(b.dataset.articleNom, b.dataset.articleId, true, true));
                    $(sel).trigger('change');
                }
            });
        });
        modale.addEventListener('shown.bs.modal', function () { initArticles(modale, modale); });
        if (modale.hasAttribute('data-ouvrir-erreur')) { initArticles(modale, modale); }
    }

    /* ---- Lignes dynamiques ---- */
    document.querySelectorAll('[data-stk-lignes]').forEach(function (zone) {
        var modele = document.getElementById(zone.dataset.stkLignes);
        var compteur = zone.querySelectorAll('[data-ligne]').length;
        var majTotal = function () {
            var cible = document.querySelector('[data-stk-total]');
            if (!cible) { return; }
            var somme = 0n;
            zone.querySelectorAll('[data-ligne]').forEach(function (ligne) {
                var q = echelle(ligne.querySelector('[data-calc="quantite"]').value, 3);
                var p = echelle(ligne.querySelector('[data-calc="prix"]').value, 0);
                var sortie = ligne.querySelector('[data-total-ligne]');
                if (q === null || p === null) { sortie.textContent = '—'; return; }
                var t = (q * p * 2n + 1000n) / 2000n;
                somme += t;
                sortie.textContent = nf.format(Number(t));
            });
            cible.textContent = fcfa(somme);
        };
        var ajouter = function (valeurs) {
            var tmp = document.createElement('div');
            tmp.innerHTML = modele.innerHTML.replace(/__I__/g, String(compteur++));
            var ligne = tmp.firstElementChild;
            zone.appendChild(ligne);
            var select = ligne.querySelector('select[data-stk-article]');
            if (select) { initArticle(select); }
            majTotal();
            var premier = ligne.querySelector('select, input:not([type="hidden"])');
            if (premier && !valeurs) { premier.focus(); }

            return ligne;
        };
        var bouton = document.querySelector('[data-stk-ajouter="' + zone.dataset.stkLignes + '"]');
        if (bouton) { bouton.addEventListener('click', function () { ajouter(); }); }
        zone.addEventListener('click', function (e) {
            var b = e.target.closest('[data-supprimer-ligne]');
            if (!b) { return; }
            var lignes = zone.querySelectorAll('[data-ligne]');
            if (lignes.length > 1) { b.closest('[data-ligne]').remove(); majTotal(); } else if (window.Swal) { Swal.fire({ icon: 'info', title: 'Au moins une ligne', text: 'Le document doit comporter au moins une ligne.', confirmButtonText: 'Compris' }); }
        });
        zone.addEventListener('input', majTotal);
        // Choix d'un article : pré-remplit l'unité et le prix connu du fournisseur.
        $(zone).on('select2:select', 'select[data-stk-article]', function (e) {
            var d = e.params.data, ligne = this.closest('[data-ligne]');
            var prix = ligne.querySelector('[data-calc="prix"]'), unite = ligne.querySelector('[data-unite]'), min = ligne.querySelector('[data-calc="quantite"]');
            if (unite && d.unite) { unite.textContent = d.unite; }
            if (prix && d.prix != null) { prix.value = d.prix; }
            if (min && d.quantite_minimale && echelle(d.quantite_minimale, 3) > echelle(min.value, 3)) { min.value = d.quantite_minimale; }
            majTotal();
        });
        // Changer de fournisseur ne touche pas aux lignes déjà saisies : seuls les prix proposés pour les nouveaux choix changent.
        zone.querySelectorAll('select[data-stk-article]').forEach(function (s) { initArticle(s); });
        majTotal();
    });

    /* ---- Réapprovisionnement : tout cocher par fournisseur ---- */
    document.querySelectorAll('[data-cocher-groupe]').forEach(function (case_) {
        case_.addEventListener('change', function () {
            document.querySelectorAll('[data-groupe="' + case_.dataset.cocherGroupe + '"]').forEach(function (c) { c.checked = case_.checked; });
        });
    });
}(window.jQuery));
