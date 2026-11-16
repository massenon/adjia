/* Fiche document (Facturation) : confirmations SweetAlert2, copie du lien client, impression, modales. */
(function () {
    'use strict';

    /* ---- Confirmation avant les actions sensibles (data-confirmer) ---- */
    document.querySelectorAll('form[data-confirmer]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirme === '1') { return; }
            e.preventDefault();
            if (!window.Swal) { if (window.confirm(form.dataset.confirmer)) { form.dataset.confirme = '1'; form.submit(); } return; }
            var danger = form.hasAttribute('data-danger');
            Swal.fire({
                icon: danger ? 'warning' : 'question',
                title: form.dataset.confirmerTitre || 'Confirmer',
                text: form.dataset.confirmer,
                showCancelButton: true,
                confirmButtonText: form.dataset.confirmerBouton || 'Confirmer',
                cancelButtonText: 'Annuler',
                confirmButtonColor: danger ? '#C62828' : '#2F3BA2',
                focusCancel: danger
            }).then(function (r) {
                if (r.isConfirmed) { form.dataset.confirme = '1'; form.submit(); }
            });
        });
    });

    /* ---- Copier le lien client ---- */
    document.querySelectorAll('[data-copier]').forEach(function (b) {
        b.addEventListener('click', function () {
            var champ = document.querySelector(b.dataset.copier);
            if (!champ) { return; }
            champ.select();
            var ok = function () { b.textContent = 'Copié'; setTimeout(function () { b.textContent = 'Copier'; }, 2000); };
            if (navigator.clipboard) { navigator.clipboard.writeText(champ.value).then(ok); } else { document.execCommand('copy'); ok(); }
        });
    });

    document.querySelectorAll('[data-imprimer]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

    /* ---- Paiement : « solder » remplit le reste à payer ---- */
    document.querySelectorAll('[data-montant-solde]').forEach(function (b) {
        b.addEventListener('click', function () { var m = document.getElementById('p-montant'); m.value = b.dataset.montantSolde; m.focus(); });
    });

    /* ---- Avoir : les quantités ne s'affichent que pour un avoir partiel ---- */
    var zone = document.getElementById('av-zone-lignes');
    function majAvoir() {
        var partiel = document.querySelector('[data-type-avoir]:checked');
        if (zone && partiel) { zone.hidden = partiel.value !== 'partiel'; }
    }
    document.querySelectorAll('[data-type-avoir]').forEach(function (r) { r.addEventListener('change', majAvoir); });
    majAvoir();

    /* ---- Réouvre la modale concernée quand le serveur a refusé la saisie ---- */
    var modale = document.querySelector('[data-ouvrir-erreur]');
    if (modale && window.bootstrap) { new bootstrap.Modal(modale).show(); }
}());
