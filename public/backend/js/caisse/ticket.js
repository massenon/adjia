/* Ticket thermique provisoire (hors ligne) et QR code. Même gabarit que la page serveur (css/caisse-ticket.css).
   Le ticket provisoire porte « HORS LIGNE — n° provisoire LOC-xxxx » : les vrais numéros de ticket et de facture sont attribués à la
   synchronisation et se réimpriment depuis l'historique. Jamais de mention fiscale inventée : « non fiscal ». */
(function (root, factory) {
    var api = factory();
    if (typeof module === 'object' && module.exports) { module.exports = api; } else { root.CaisseTicket = api.Ticket; root.TicketQr = api.TicketQr; }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    function esc(v) {
        return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }

    function f(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); }

    /**
     * vente : { numero_provisoire, vendu_le, caissier, client?, lignes:[{designation, quantite, prix_unitaire, remise, total_ht}],
     *           totaux:{ sousTotal, remiseTotale, totalHt, totalTva, totalTtc }, paiements:[{libelle, montant, reference?}], rendu, recu }
     * ctx : { societe:{nom, adresse, telephone, ifu, rccm}, tva:{active, mention}, ticket:{format, entete, remerciement, pied}, provisoire: bool, ticketNumero?, factureNumero? }
     */
    function html(vente, ctx) {
        var s = ctx.societe || {};
        var t = ctx.ticket || {};
        var format = t.format === '58' ? '58' : '80';
        var tot = vente.totaux;
        var l = [];
        l.push('<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Ticket ' + esc(vente.numero_provisoire) + '</title>');
        l.push('<link rel="stylesheet" href="/backend/css/caisse-ticket.css"><style>@page{size:' + format + 'mm auto;margin:0}</style></head><body class="tk-page"><div class="tk tk--' + format + '">');
        l.push('<div class="tk-c"><div class="tk-nom">' + esc(s.nom) + '</div>');
        if (s.adresse) { l.push('<div>' + esc(s.adresse) + '</div>'); }
        if (s.telephone) { l.push('<div>Tél. ' + esc(s.telephone) + '</div>'); }
        if (s.ifu) { l.push('<div>IFU : ' + esc(s.ifu) + '</div>'); }
        if (s.rccm) { l.push('<div>RCCM : ' + esc(s.rccm) + '</div>'); }
        if (t.entete) { l.push('<div class="tk-pre">' + esc(t.entete) + '</div>'); }
        l.push('</div>');
        if (ctx.provisoire) { l.push('<div class="tk-prov">HORS LIGNE<br>n° provisoire ' + esc(vente.numero_provisoire) + '</div>'); }
        if (ctx.duplicata) { l.push('<div class="tk-duplicata">DUPLICATA</div>'); }
        l.push('<div class="tk-mention">Ticket de caisse — non fiscal</div>');
        if (ctx.ticketNumero) { l.push('<div class="tk-row"><span>Ticket</span><span>' + esc(ctx.ticketNumero) + '</span></div>'); }
        if (ctx.factureNumero) { l.push('<div class="tk-row"><span>Pro forma</span><span>' + esc(ctx.factureNumero) + '</span></div>'); }
        l.push('<div class="tk-row"><span>Date</span><span>' + esc(new Date(vente.vendu_le).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' })) + '</span></div>');
        l.push('<div class="tk-row"><span>Caissier</span><span>' + esc(vente.caissier) + '</span></div>');
        if (vente.client) { l.push('<div class="tk-row"><span>Client</span><span>' + esc(vente.client) + '</span></div>'); }
        l.push('<hr class="tk-sep">');
        vente.lignes.forEach(function (x) {
            l.push('<div class="tk-ligne"><div class="tk-des">' + esc(x.designation) + '</div><div class="tk-det"><span>' + esc(x.quantite) + ' x ' + f(x.prix_unitaire) + (x.remise && x.remise !== '0' ? ' (-' + esc(x.remise) + ' %)' : '') + '</span><span>' + f(x.total_ht) + '</span></div></div>');
        });
        if (tot.remiseGlobale > 0) { l.push('<div class="tk-ligne"><div class="tk-des">Remise globale</div><div class="tk-det"><span></span><span>-' + f(tot.remiseGlobale) + '</span></div></div>'); }
        l.push('<hr class="tk-sep">');
        if (tot.remiseTotale > 0) {
            l.push('<div class="tk-row"><span>Sous-total</span><span>' + f(tot.sousTotal) + ' FCFA</span></div><div class="tk-row"><span>Remises</span><span>-' + f(tot.remiseTotale) + ' FCFA</span></div>');
        }
        if (ctx.tva && ctx.tva.active) {
            l.push('<div class="tk-row"><span>Total HT</span><span>' + f(tot.totalHt) + ' FCFA</span></div><div class="tk-row"><span>TVA</span><span>' + f(tot.totalTva) + ' FCFA</span></div>');
        }
        l.push('<div class="tk-row tk-total"><span>TOTAL</span><span>' + f(tot.totalTtc) + ' FCFA</span></div>');
        if (ctx.tva && !ctx.tva.active) { l.push('<div class="tk-c">' + esc(ctx.tva.mention || 'TVA non applicable') + '</div>'); }
        l.push('<hr class="tk-sep">');
        vente.paiements.forEach(function (p) {
            l.push('<div class="tk-row"><span>' + esc(p.libelle) + '</span><span>' + f(p.montant) + ' FCFA</span></div>');
            if (p.reference) { l.push('<div>&nbsp;&nbsp;Réf. ' + esc(p.reference) + '</div>'); }
        });
        if (vente.rendu > 0) {
            l.push('<div class="tk-row"><span>Espèces reçues</span><span>' + f(vente.recu) + ' FCFA</span></div><div class="tk-row"><span>Rendu</span><span>' + f(vente.rendu) + ' FCFA</span></div>');
        }
        l.push('<hr class="tk-sep"><div class="tk-pied">' + (t.remerciement ? esc(t.remerciement) + '<br>' : '') + (t.pied ? '<span class="tk-pre">' + esc(t.pied) + '</span>' : '') +
            (ctx.provisoire ? '<br>Le ticket définitif se réimprime depuis l’historique.' : '') + '</div></div></body></html>');
        return l.join('');
    }

    var Ticket = { html: html, esc: esc };

    /** Dessine le QR code (SVG) d'un élément portant data-qr. Nécessite vendor/qrcode.js. */
    var TicketQr = {
        render: function (el) {
            if (typeof qrcode !== 'function') { return; }
            try {
                var qr = qrcode(0, 'L');
                qr.addData(el.getAttribute('data-qr'));
                qr.make();
                el.innerHTML = qr.createSvgTag({ cellSize: 3, margin: 0, scalable: true });
            } catch (e) { el.textContent = ''; }
        }
    };

    return { Ticket: Ticket, TicketQr: TicketQr };
}));
