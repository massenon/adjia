/* Panier et calcul des totaux de la caisse. Entiers uniquement (BigInt), même arrondi que le serveur
   (App\Services\Facturation\TotalsCalculator + Decimals) : au franc, demi supérieur, une seule fois par ligne et par taux de TVA.
   Le résultat affiché à l'écran n'est qu'un aperçu : le serveur recalcule toujours. Module sans dépendance (navigateur et Node). */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) { module.exports = factory(); } else { root.CaisseCart = factory(); }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var QUANTITE_MAX = 1000000;

    /** « 12,5 » ou « 12.5 » donne 12500 pour une échelle de 3. Au-delà de l'échelle : demi supérieur. */
    function scaled(valeur, echelle) {
        var texte = String(valeur === null || valeur === undefined ? '' : valeur).trim().replace(',', '.');
        if (texte === '') { return 0n; }
        var m = /^(-?)(\d+)(?:\.(\d+))?$/.exec(texte);
        if (!m) { throw new Error('Valeur numérique invalide.'); }
        var decimales = m[3] || '';
        var entier = BigInt(m[2] + (decimales.slice(0, echelle)).padEnd(echelle, '0'));
        if (decimales.length > echelle && decimales.charAt(echelle) >= '5') { entier += 1n; }
        return m[1] === '-' ? -entier : entier;
    }

    /** Division arrondie au demi supérieur en valeur absolue (symétrique pour les négatifs). */
    function diviser(numerateur, denominateur) {
        var negatif = numerateur < 0n;
        var n = negatif ? -numerateur : numerateur;
        var q = (n * 2n + denominateur) / (denominateur * 2n);
        return negatif ? -q : q;
    }

    function texte(valeur, echelle) {
        var negatif = valeur < 0n;
        var chiffres = String(negatif ? -valeur : valeur).padStart(echelle + 1, '0');
        var entier = chiffres.slice(0, -echelle);
        var dec = chiffres.slice(-echelle).replace(/0+$/, '');
        return (negatif ? '-' : '') + entier + (dec ? '.' + dec : '');
    }

    function nouveau() {
        return { lignes: [], remiseGlobale: null, client: null, note: '' };
    }

    function id() {
        return 'l' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
    }

    function clone(panier) { return JSON.parse(JSON.stringify(panier)); }

    /** Ajoute un produit du catalogue (même produit sans remise : quantité +1). */
    function ajouterProduit(panier, produit, quantite) {
        var p = clone(panier);
        var q = quantite || '1';
        var existante = p.lignes.find(function (l) { return l.produit_id === produit.id && String(l.remise) === '0'; });
        if (existante) {
            existante.quantite = texte(scaled(existante.quantite, 3) + scaled(q, 3), 3);
        } else {
            p.lignes.push({ cle: id(), produit_id: produit.id, designation: produit.nom, prix_unitaire: produit.prix, quantite: String(q), remise: '0', libre: false, suivi: !!produit.suivi, stock: produit.stock === undefined ? null : produit.stock });
        }
        return p;
    }

    function ajouterLibre(panier, designation, prix, quantite) {
        var p = clone(panier);
        p.lignes.push({ cle: id(), produit_id: null, designation: String(designation).trim(), prix_unitaire: Number(prix), quantite: String(quantite || '1'), remise: '0', libre: true, suivi: false, stock: null });
        return p;
    }

    function modifierLigne(panier, cle, champs) {
        var p = clone(panier);
        var l = p.lignes.find(function (x) { return x.cle === cle; });
        if (l) { Object.keys(champs).forEach(function (k) { l[k] = champs[k]; }); }
        return p;
    }

    function retirerLigne(panier, cle) {
        var p = clone(panier);
        p.lignes = p.lignes.filter(function (l) { return l.cle !== cle; });
        return p;
    }

    /**
     * Totaux du panier. tva = { active: bool, taux: '18' }. Renvoie des entiers (BigInt convertis en Number : les montants FCFA restent très en dessous de 2^53).
     */
    function totaux(panier, tva) {
        var taux = tva && tva.active ? scaled(tva.taux, 2) : 0n;
        var lignes = [];
        var brutTotal = 0n;
        var htLignes = 0n;
        panier.lignes.forEach(function (l) {
            var q = scaled(l.quantite, 3);
            var prix = BigInt(l.prix_unitaire);
            var remise = scaled(l.remise || 0, 2);
            if (q <= 0n || q > BigInt(QUANTITE_MAX) * 1000n || remise < 0n || remise > 10000n) { throw new Error('Ligne invalide : ' + l.designation); }
            var brut = diviser(q * prix, 1000n);
            var net = diviser(q * prix * (10000n - remise), 10000000n);
            lignes.push({ cle: l.cle, brut: Number(brut), total_ht: Number(net) });
            brutTotal += brut;
            htLignes += net;
        });

        var remiseGlobale = 0n;
        var rg = panier.remiseGlobale;
        if (rg && String(rg.valeur) !== '' && String(rg.valeur) !== '0') {
            remiseGlobale = rg.type === 'pct' ? diviser(htLignes * scaled(rg.valeur, 2), 10000n) : BigInt(parseInt(rg.valeur, 10) || 0);
            if (remiseGlobale >= htLignes) { throw new Error('La remise globale doit rester inférieure au total.'); }
        }
        var ht = htLignes - remiseGlobale;
        var tvaMontant = diviser(ht * taux, 10000n);   // une seule base par taux : tous les articles de la caisse partagent le taux par défaut

        return {
            lignes: lignes,
            sousTotal: Number(brutTotal),
            remiseGlobale: Number(remiseGlobale),
            remiseTotale: Number(brutTotal - htLignes + remiseGlobale),
            totalHt: Number(ht),
            totalTva: Number(tvaMontant),
            totalTtc: Number(ht + tvaMontant)
        };
    }

    /**
     * Règlement : les modes sans rendu (Mobile Money, carte…) doivent être exacts ; les espèces complètent et rendent la monnaie.
     * paiements = [{ mode, montant, reference?, operateur? }] (espèces : montant = somme remise par le client).
     */
    function reglement(total, paiements) {
        var horsEspeces = 0;
        var especes = 0;
        paiements.forEach(function (p) { if (p.mode === 'especes') { especes += p.montant; } else { horsEspeces += p.montant; } });
        var restant = total - horsEspeces;
        return {
            horsEspeces: horsEspeces,
            especesRecues: especes,
            restant: Math.max(restant, 0),
            manque: Math.max(restant - especes, 0),
            rendu: especes > 0 && restant >= 0 ? Math.max(especes - restant, 0) : 0,
            depasse: horsEspeces > total,
            complet: horsEspeces <= total && restant - especes <= 0 && !(especes > 0 && restant === 0)
        };
    }

    /** Charge utile envoyée au serveur (prix et montants : le serveur recalcule et contrôle plafonds et permissions). */
    function charge(panier, ctx) {
        return {
            uuid: ctx.uuid,
            point_vente_id: ctx.pointVenteId,
            session_id: ctx.sessionId || null,
            numero_provisoire: ctx.numeroProvisoire || null,
            hors_ligne: !!ctx.horsLigne,
            vendu_le: ctx.venduLe,
            note: panier.note || '',
            remise_globale: panier.remiseGlobale && String(panier.remiseGlobale.valeur) !== '' ? { type: panier.remiseGlobale.type, valeur: String(panier.remiseGlobale.valeur) } : null,
            client: panier.client ? (panier.client.id ? { id: panier.client.id } : { nom: panier.client.nom, telephone: panier.client.telephone }) : null,
            lignes: panier.lignes.map(function (l) {
                return l.libre
                    ? { produit_id: null, designation: l.designation, quantite: l.quantite, prix_unitaire: l.prix_unitaire, remise: l.remise }
                    : { produit_id: l.produit_id, designation: l.designation, quantite: l.quantite, prix_unitaire: l.prix_unitaire, remise: l.remise };
            }),
            paiements: ctx.paiements
        };
    }

    /** UUID v4 généré par l'appareil : clé d'idempotence de la vente. */
    function uuid(cryptoObj) {
        var c = cryptoObj || (typeof crypto !== 'undefined' ? crypto : null);
        if (c && typeof c.randomUUID === 'function') { return c.randomUUID(); }
        var b = new Uint8Array(16);
        if (c && c.getRandomValues) { c.getRandomValues(b); } else { for (var i = 0; i < 16; i++) { b[i] = Math.floor(Math.random() * 256); } }
        b[6] = (b[6] & 0x0f) | 0x40;
        b[8] = (b[8] & 0x3f) | 0x80;
        var h = Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
        return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
    }

    /** « 1 250 000 » avec espaces simples (lisible sur écran et sur ticket). */
    function formater(montant) {
        var negatif = montant < 0;
        var s = String(Math.abs(Math.round(montant))).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (negatif ? '-' : '') + s;
    }

    return { scaled: scaled, diviser: diviser, texte: texte, nouveau: nouveau, ajouterProduit: ajouterProduit, ajouterLibre: ajouterLibre, modifierLigne: modifierLigne, retirerLigne: retirerLigne, totaux: totaux, reglement: reglement, charge: charge, uuid: uuid, formater: formater };
}));
