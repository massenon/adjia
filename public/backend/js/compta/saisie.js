/* Saisie d'une écriture : lignes dynamiques, équilibre en direct (entiers FCFA), liste de comptes, tiers des comptes clients/fournisseurs. */
(function () {
    'use strict';

    var zone = document.getElementById('cpt-lignes');
    var modele = document.getElementById('cpt-ligne-modele');
    if (!zone || !modele) { return; }

    var nf = new Intl.NumberFormat('fr-FR');
    var indice = zone.querySelectorAll('.cpt-ligne').length;
    var bilan = document.getElementById('cpt-equilibre');
    var boutonValider = document.querySelector('[data-valider]');

    function entier(champ) {
        var v = String(champ.value || '').replace(/\s+/g, '');
        return /^\d+$/.test(v) ? parseInt(v, 10) : 0;
    }

    function typeTiers(texte) {
        var code = (String(texte).match(/^\s*(\d+)/) || [])[1] || '';
        return code.indexOf('411') === 0 ? 'client' : (code.indexOf('401') === 0 ? 'fournisseur' : '');
    }

    function majTiers(ligne) {
        var type = typeTiers(ligne.querySelector('.cpt-compte').value);
        var bloc = ligne.querySelector('.cpt-col-tiers'), champ = ligne.querySelector('.cpt-tiers');
        bloc.hidden = type === '';
        champ.dataset.recherche = zone.dataset.urlTiers + '?type=' + type;
        champ.setAttribute('list', 'cpt-liste-' + (type || 'client'));
        if (type === '') { champ.value = ''; ligne.querySelector('.cpt-tiers-id').value = ''; }
    }

    function recalculer() {
        var d = 0, c = 0;
        zone.querySelectorAll('.cpt-ligne').forEach(function (l) {
            d += entier(l.querySelector('.cpt-debit'));
            c += entier(l.querySelector('.cpt-credit'));
        });
        var ecart = d - c, ok = d > 0 && d === c;
        document.getElementById('cpt-total-debit').textContent = nf.format(d);
        document.getElementById('cpt-total-credit').textContent = nf.format(c);
        document.getElementById('cpt-ecart').textContent = nf.format(ecart);
        document.getElementById('cpt-etat-texte').textContent = ok ? 'Écriture équilibrée' : (d === 0 && c === 0 ? 'Saisissez les montants' : 'Écriture déséquilibrée : ' + nf.format(Math.abs(ecart)) + ' FCFA ' + (ecart > 0 ? 'à créditer' : 'à débiter'));
        bilan.dataset.etat = ok ? 'ok' : 'ko';
        if (boutonValider) { boutonValider.disabled = !ok; }
    }

    function lier(ligne) {
        var debit = ligne.querySelector('.cpt-debit'), credit = ligne.querySelector('.cpt-credit');
        // Un montant au débit efface le crédit de la même ligne (et inversement) : une ligne n'a qu'un sens.
        debit.addEventListener('input', function () { if (entier(debit) > 0) { credit.value = ''; } recalculer(); });
        credit.addEventListener('input', function () { if (entier(credit) > 0) { debit.value = ''; } recalculer(); });
        ligne.querySelector('.cpt-compte').addEventListener('input', function () { majTiers(ligne); });
        ligne.querySelector('.cpt-compte').addEventListener('change', function () { majTiers(ligne); });
        ligne.querySelector('.cpt-tiers').addEventListener('change', function (e) {
            var m = String(e.target.value).match(/\[(\d+)\]\s*$/);
            ligne.querySelector('.cpt-tiers-id').value = m ? m[1] : '';
        });
        ligne.querySelector('.cpt-supprimer').addEventListener('click', function () {
            if (zone.querySelectorAll('.cpt-ligne').length > 2) { ligne.remove(); recalculer(); }
        });
        majTiers(ligne);
    }

    function ajouter() {
        var html = modele.innerHTML.replace(/__I__/g, String(indice++));
        var gabarit = document.createElement('div');
        gabarit.innerHTML = html.trim();
        var ligne = gabarit.firstElementChild;
        zone.appendChild(ligne);
        lier(ligne);
        return ligne;
    }

    zone.querySelectorAll('.cpt-ligne').forEach(lier);
    document.getElementById('cpt-ajouter').addEventListener('click', function () { ajouter().querySelector('.cpt-compte').focus(); });

    /* « Reporter l'écart » : place la différence sur la première ligne sans montant, du côté qui rééquilibre. */
    var equilibrer = document.getElementById('cpt-reporter');
    if (equilibrer) {
        equilibrer.addEventListener('click', function () {
            var d = 0, c = 0;
            zone.querySelectorAll('.cpt-ligne').forEach(function (l) { d += entier(l.querySelector('.cpt-debit')); c += entier(l.querySelector('.cpt-credit')); });
            var ecart = d - c;
            if (ecart === 0) { return; }
            var cible = Array.prototype.find.call(zone.querySelectorAll('.cpt-ligne'), function (l) { return entier(l.querySelector('.cpt-debit')) === 0 && entier(l.querySelector('.cpt-credit')) === 0; }) || ajouter();
            cible.querySelector(ecart > 0 ? '.cpt-credit' : '.cpt-debit').value = String(Math.abs(ecart));
            recalculer();
        });
    }

    // Le choix « Enregistrer et valider » n'est possible que si l'écriture est équilibrée (le serveur revérifie).
    recalculer();
}());
