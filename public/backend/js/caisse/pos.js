/* Écran de caisse (PWA). Orchestre les modules testés : cart (calcul), store/queue (file de ventes), catalogue, sync, ticket.
   Aucune règle métier ici : le serveur recalcule tout (totaux, plafonds de remise, stock, numéros) ; l'écran n'est qu'un aperçu et une file d'attente fiable. */
(function () {
    'use strict';

    var Cart = window.CaisseCart;
    var cfgNode = document.getElementById('pos-config');
    if (!cfgNode) { return; }
    var cfg = JSON.parse(cfgNode.textContent);
    var $ = function (id) { return document.getElementById(id); };
    var esc = window.CaisseTicket.esc;

    var S = {
        cfg: cfg, token: cfg.jeton, enLigne: navigator.onLine, panier: Cart.nouveau(), params: null, pv: null, session: null, bloque: false,
        paiements: [], modePaiement: 'especes', derniere: null, lock: false, tokenRafraichi: null
    };
    var store = (window.CaisseStore.indexedDb('caisse-' + cfg.utilisateur.id) || window.CaisseStore.memoire());
    var queue = window.CaisseQueue.creer(store);
    var cat = null;
    var sync = null;

    // ---------- Utilitaires ----------
    function fcfa(n) { return Cart.formater(n) + ' FCFA'; }
    function montant(texte) { var t = String(texte || '').replace(/[\s  ]/g, ''); return /^\d+$/.test(t) ? parseInt(t, 10) : NaN; }
    function show(el, visible) { if (typeof el === 'string') { el = $(el); } if (el) { el.hidden = !visible; } }
    function erreur(id, message) { var el = $(id); if (!el) { return; } el.textContent = message || ''; el.hidden = !message; }

    var toastTimer = null;
    function toast(message, type) {
        var c = $('pos-toasts');
        var t = document.createElement('div');
        t.className = 'pos-toast' + (type ? ' pos-toast--' + type : '');
        t.textContent = message;
        c.appendChild(t);
        setTimeout(function () { t.remove(); }, type === 'erreur' ? 7000 : 3500);
        clearTimeout(toastTimer);
    }

    function ouvrir(id) { var d = $(id); if (d && !d.open) { d.showModal(); } return d; }
    function fermer(id) { var d = $(id); if (d && d.open) { d.close(); } }
    function modalOuverte() { return document.querySelector('dialog[open]') !== null || !$('pos-verrouille').hidden; }

    // ---------- Réseau, CSRF, session ----------
    function signalerReseau(ok) {
        if (S.enLigne !== ok) { S.enLigne = ok; renderEtat(); if (ok) { lancerSync(); } }
    }

    function enTetes(extra) {
        return Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': S.token }, extra || {});
    }

    function rafraichirJeton() {
        if (S.tokenRafraichi) { return S.tokenRafraichi; }
        S.tokenRafraichi = fetch(cfg.urls.jeton, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' }).then(function (r) {
            if (r.status === 401) { var e = new Error('session'); e.status = 401; throw e; }
            if (!r.ok) { throw new Error('jeton'); }
            return r.json();
        }).then(function (j) { S.token = j.jeton; signalerReseau(true); }).then(function () { S.tokenRafraichi = null; }, function (e) { S.tokenRafraichi = null; throw e; });
        return S.tokenRafraichi;
    }

    /** Appel JSON : jeton CSRF, rafraîchi automatiquement sur 419 ; 401 déclenche la ré-authentification sans quitter l'écran. */
    function api(url, options, tentative) {
        var o = Object.assign({ credentials: 'same-origin', headers: enTetes() }, options || {});
        if (o.headers && !(o.body instanceof FormData) && o.body) { o.headers['Content-Type'] = 'application/json'; }
        return fetch(url, o).then(function (r) {
            signalerReseau(true);
            if (r.status === 419 && !tentative) { return rafraichirJeton().then(function () { o.headers['X-CSRF-TOKEN'] = S.token; return api(url, o, true); }); }
            if (r.status === 401 && !tentative) { return demanderReauth().then(function () { o.headers['X-CSRF-TOKEN'] = S.token; return api(url, o, true); }); }
            return r;
        }, function (e) { signalerReseau(false); throw e; });
    }

    function json(url, options) {
        return api(url, options).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok) { var e = new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Erreur ' + r.status)); e.status = r.status; throw e; }
                return j;
            });
        });
    }

    var reauthEnCours = null;
    function demanderReauth() {
        if (reauthEnCours) { return reauthEnCours; }
        reauthEnCours = new Promise(function (resolve, reject) {
            S.reauth = { resolve: resolve, reject: reject };
            ouvrir('d-reauth');
            $('rea-email').focus();
        }).then(function (v) { reauthEnCours = null; return v; }, function (e) { reauthEnCours = null; throw e; });
        return reauthEnCours;
    }

    // ---------- Données locales : session, point de vente ----------
    async function chargerEtatLocal() {
        var local = await store.get('kv', 'etat');
        if (S.enLigne && cfg.pointsVente) {
            local = { pointsVente: cfg.pointsVente, utilisateur: cfg.utilisateur, maj: new Date().toISOString() };
            await store.put('kv', 'etat', local);
        }
        S.etat = local || { pointsVente: cfg.pointsVente || [], utilisateur: cfg.utilisateur };
        var pvId = await store.get('kv', 'pv_id');
        var pvs = S.etat.pointsVente;
        S.pv = pvs.find(function (p) { return p.id === pvId; }) || pvs.find(function (p) { return p.session && p.session.caissier_id === cfg.utilisateur.id; }) || pvs[0] || null;
        majSession();
    }

    function majSession() {
        var s = S.pv && S.pv.session;
        S.session = s && s.caissier_id === cfg.utilisateur.id ? s : null;
        S.autreCaissier = s && s.caissier_id !== cfg.utilisateur.id ? s.caissier : null;
    }

    async function sauverEtat() { await store.put('kv', 'etat', S.etat); await store.put('kv', 'pv_id', S.pv ? S.pv.id : null); }

    // ---------- Rendu ----------
    function renderEtat() {
        var c = $('pos-conn');
        c.className = 'pos-conn ' + (S.enLigne ? 'pos-conn--en-ligne' : 'pos-conn--hors-ligne');
        $('pos-conn-txt').textContent = S.enLigne ? 'EN LIGNE' : 'HORS LIGNE';
        c.querySelector('i').className = 'fas ' + (S.enLigne ? 'fa-wifi' : 'fa-plane-slash');
        $('pos-pv').textContent = S.pv ? S.pv.nom : 'Aucun point de vente';
        $('pos-caissier').textContent = cfg.utilisateur.nom;
        $('pos-session').textContent = S.session ? 'Caisse ouverte depuis ' + new Date(S.session.ouverte_le).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) : (S.autreCaissier ? 'Caisse ouverte par ' + S.autreCaissier : 'Caisse fermée');
        compterFile();
        renderBandeau();
        renderPanier();
    }

    function renderBandeau() {
        var b = $('pos-bandeau');
        var msg = '';
        if (S.bloque) { msg = S.bloque; }
        else if (!S.session) { msg = S.autreCaissier ? 'La caisse de « ' + (S.pv ? S.pv.nom : '') + ' » est ouverte par ' + S.autreCaissier + ' : un seul caissier à la fois.' : 'La caisse est fermée : ouvrez-la pour vendre.'; }
        else if (!S.enLigne) { msg = 'Mode hors ligne : les ventes sont enregistrées sur cet appareil et envoyées dès le retour du réseau.'; }
        b.hidden = msg === '';
        b.innerHTML = msg ? esc(msg) + (!S.session && !S.autreCaissier && !S.bloque ? ' <button type="button" class="pos-btn pos-btn--petit" id="b-ouvrir">Ouvrir la caisse</button>' : '') : '';
        var bo = $('b-ouvrir');
        if (bo) { bo.addEventListener('click', ouvrirOuverture); }
    }

    var compteFile = { en_attente: 0, erreur: 0 };
    async function compterFile() {
        compteFile = await queue.compter();
        var n = compteFile.en_attente + compteFile.erreur;
        $('pos-attente').hidden = n === 0;
        $('pos-attente').textContent = n;
        $('pos-attente').className = 'pos-pastille' + (compteFile.erreur ? ' pos-pastille--erreur' : '');
        $('pos-sync').title = n ? n + ' vente(s) à envoyer (F10)' : 'Aucune vente en attente (F10)';
    }

    var filtreCategorie = '';
    function renderCategories() {
        var c = $('pos-categories');
        var cats = cat.categories();
        c.innerHTML = '';
        if (cats.length === 0) { return; }
        [''].concat(cats).forEach(function (nom) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'pos-chip' + (filtreCategorie === nom ? ' pos-chip--actif' : '');
            b.textContent = nom || 'Tout';
            b.setAttribute('aria-pressed', filtreCategorie === nom ? 'true' : 'false');
            b.addEventListener('click', function () { filtreCategorie = nom; renderCategories(); renderGrille(); });
            c.appendChild(b);
        });
    }

    function renderGrille() {
        var liste = cat.rechercher($('pos-recherche').value, filtreCategorie);
        var g = $('pos-grille');
        var html = [];
        liste.slice(0, 120).forEach(function (p) {
            var stock = p.suivi ? '<span class="pos-produit__stock' + (p.stock <= 0 ? ' pos-produit__stock--bas' : '') + '">Stock : ' + esc(String(p.stock)) + '</span>' : '';
            html.push('<div role="listitem"><button type="button" class="pos-produit" data-id="' + p.id + '">' +
                (p.image ? '<img src="' + esc(p.image) + '" alt="" width="96" height="96" loading="lazy" decoding="async">' : '<span class="pos-produit__vide" aria-hidden="true"><i class="fas fa-image"></i></span>') +
                '<span class="pos-produit__nom">' + esc(p.nom) + '</span>' +
                '<span class="pos-produit__prix">' + (p.prix_depuis ? 'dès ' : '') + esc(Cart.formater(p.prix)) + ' FCFA</span>' + stock + '</button></div>');
        });
        g.innerHTML = html.join('');
        show('pos-vide', liste.length === 0);
    }

    function totauxPanier() {
        try { return Cart.totaux(S.panier, S.params ? S.params.tva : { active: false, taux: '0' }); } catch (e) { return null; }
    }

    function renderPanier() {
        var ul = $('pos-lignes');
        var t = totauxPanier();
        var html = [];
        S.panier.lignes.forEach(function (l, i) {
            var total = t ? t.lignes[i].total_ht : 0;
            html.push('<li class="pos-ligne" data-cle="' + l.cle + '"><div class="pos-ligne__haut"><strong>' + esc(l.designation) + '</strong><button type="button" class="pos-icone" data-act="suppr" aria-label="Retirer ' + esc(l.designation) + '"><i class="fas fa-xmark" aria-hidden="true"></i></button></div>' +
                '<div class="pos-ligne__bas"><span class="pos-qte"><button type="button" class="pos-icone" data-act="moins" aria-label="Diminuer la quantité de ' + esc(l.designation) + '"><i class="fas fa-minus" aria-hidden="true"></i></button>' +
                '<input class="pos-qte__champ" data-act="qte" inputmode="decimal" value="' + esc(l.quantite) + '" aria-label="Quantité de ' + esc(l.designation) + '">' +
                '<button type="button" class="pos-icone" data-act="plus" aria-label="Augmenter la quantité de ' + esc(l.designation) + '"><i class="fas fa-plus" aria-hidden="true"></i></button></span>' +
                '<span class="pos-ligne__pu">× ' + esc(Cart.formater(l.prix_unitaire)) + (l.remise && l.remise !== '0' ? ' <em>(-' + esc(l.remise) + ' %)</em>' : '') + '</span>' +
                '<span class="pos-ligne__total">' + esc(Cart.formater(total)) + '</span></div></li>');
        });
        ul.innerHTML = html.join('');
        show('pos-panier-vide', S.panier.lignes.length === 0);
        var tva = S.params && S.params.tva.active;
        $('t-ttc-v').textContent = fcfa(t ? t.totalTtc : 0);
        show('t-remises', !!t && t.remiseTotale > 0);
        $('t-remises-v').textContent = t ? '-' + fcfa(t.remiseTotale) : '';
        show('t-ht', !!t && tva);
        show('t-tva', !!t && tva);
        if (t) { $('t-ht-v').textContent = fcfa(t.totalHt); $('t-tva-v').textContent = fcfa(t.totalTva); }
        $('pos-payer').disabled = !t || t.totalTtc < 1 || !S.session || !!S.bloque;
        var client = S.panier.client;
        $('pos-client-txt').textContent = client ? client.nom + (client.telephone ? ' · ' + client.telephone : '') : 'Client comptoir';
        sauverPanier();
    }

    var sauvegardePanier = null;
    function sauverPanier() { clearTimeout(sauvegardePanier); sauvegardePanier = setTimeout(function () { store.put('kv', 'panier', S.panier); }, 150); }

    // ---------- Panier ----------
    function ajouterProduit(p) {
        S.panier = Cart.ajouterProduit(S.panier, p);
        if (p.suivi && p.stock !== null && p.stock <= 0) { toast('Stock affiché à 0 pour « ' + p.nom + ' » : la vente reste possible, l’écart sera signalé.', 'avert'); }
        renderPanier();
    }

    function modifierQuantite(cle, delta, valeur) {
        var l = S.panier.lignes.find(function (x) { return x.cle === cle; });
        if (!l) { return; }
        var q;
        try { q = valeur !== undefined ? Cart.scaled(valeur, 3) : Cart.scaled(l.quantite, 3) + BigInt(delta * 1000); } catch (e) { renderPanier(); return; }
        if (q <= 0n) { S.panier = Cart.retirerLigne(S.panier, cle); } else { S.panier = Cart.modifierLigne(S.panier, cle, { quantite: Cart.texte(q, 3) }); }
        renderPanier();
    }

    function viderPanier() { S.panier = Cart.nouveau(); renderPanier(); $('pos-recherche').focus(); }

    // ---------- Paiement ----------
    function ouvrirPaiement() {
        var t = totauxPanier();
        if (!t || t.totalTtc < 1 || !S.session) { return; }
        S.paiements = [];
        S.modePaiement = 'especes';
        $('pay-total').textContent = fcfa(t.totalTtc);
        var modes = S.params.modes;
        $('pay-modes').innerHTML = modes.map(function (m) { return '<label class="pos-radio"><input type="radio" name="pay-mode" value="' + m.code + '"' + (m.code === 'especes' ? ' checked' : '') + '> ' + esc(m.label) + '</label>'; }).join('');
        erreur('pay-erreur', '');
        majPaiement();
        ouvrir('d-paiement');
        $('pay-montant').focus();
    }

    function modeCourant() { return S.params.modes.find(function (m) { return m.code === S.modePaiement; }); }

    function majPaiement() {
        var t = totauxPanier();
        var r = Cart.reglement(t.totalTtc, S.paiements);
        var m = modeCourant();
        var especes = S.modePaiement === 'especes';
        $('pay-montant-l').textContent = especes ? 'Montant remis par le client (FCFA)' : 'Montant payé par ' + m.label.toLowerCase() + ' (FCFA)';
        show('pay-ref-c', !!m.reference);
        show('pay-op-c', S.modePaiement === 'mobile_money');
        var restantAffiche = Math.max(r.restant - r.especesRecues, 0);
        var rapide = [];
        rapide.push('<button type="button" class="pos-btn" data-montant="' + restantAffiche + '">Exact (' + esc(Cart.formater(restantAffiche)) + ')</button>');
        if (especes) { [500, 1000, 2000, 5000, 10000, 20000].forEach(function (v) { rapide.push('<button type="button" class="pos-btn" data-montant="' + v + '">' + esc(Cart.formater(v)) + '</button>'); }); }
        $('pay-rapide').innerHTML = rapide.join('');
        $('pay-liste').innerHTML = S.paiements.map(function (p, i) {
            var lib = S.params.modes.find(function (x) { return x.code === p.mode; }).label + (p.operateur ? ' ' + p.operateur.toUpperCase() : '');
            return '<li><span>' + esc(lib) + (p.reference ? ' · ' + esc(p.reference) : '') + '</span><strong>' + esc(fcfa(p.montant)) + '</strong><button type="button" class="pos-icone" data-retirer="' + i + '" aria-label="Retirer ce paiement"><i class="fas fa-xmark" aria-hidden="true"></i></button></li>';
        }).join('') || '<li class="pos-aide">Aucun paiement saisi.</li>';
        $('pay-reste').textContent = fcfa(r.manque);
        show('pay-rendu-c', r.rendu > 0);
        $('pay-rendu').textContent = fcfa(r.rendu);
        $('pay-valider').disabled = !r.complet || S.paiements.length === 0;
    }

    function ajouterPaiement() {
        erreur('pay-erreur', '');
        var t = totauxPanier();
        var m = modeCourant();
        var v = montant($('pay-montant').value);
        if (!(v > 0)) { return erreur('pay-erreur', 'Saisissez un montant en FCFA.'); }
        var p = { mode: m.code, montant: v };
        var r = Cart.reglement(t.totalTtc, S.paiements);
        if (m.code !== 'especes' && v > Math.max(r.restant - r.especesRecues, 0)) { return erreur('pay-erreur', 'Ce mode n’accepte pas de rendu : le montant dépasse le reste à payer.'); }
        if (m.code === 'especes' && r.restant - r.especesRecues <= 0) { return erreur('pay-erreur', 'Le reste à payer est déjà couvert.'); }
        if (m.reference) {
            p.reference = $('pay-ref').value.trim();
            if (!p.reference) { return erreur('pay-erreur', 'Saisissez la référence de la transaction.'); }
        }
        if (m.code === 'mobile_money') {
            var op = document.querySelector('input[name="pay-op"]:checked');
            if (!op) { return erreur('pay-erreur', 'Choisissez l’opérateur : MTN ou Moov.'); }
            p.operateur = op.value;
        }
        S.paiements.push(p);
        $('pay-montant').value = '';
        $('pay-ref').value = '';
        majPaiement();
        $('pay-montant').focus();
    }

    async function validerVente() {
        var t = totauxPanier();
        var r = Cart.reglement(t.totalTtc, S.paiements);
        if (!r.complet) { return; }
        $('pay-valider').disabled = true;
        var charge = Cart.charge(S.panier, {
            uuid: Cart.uuid(), pointVenteId: S.pv.id, sessionId: S.session.id, horsLigne: !S.enLigne, venduLe: new Date().toISOString(), paiements: S.paiements.map(function (p) { return Object.assign({}, p); })
        });
        var apercu = construireApercu(charge, t, r);
        var entree = await queue.ajouter(charge);                  // 1. durable d'abord : la vente existe sur l'appareil
        S.derniere = { uuid: charge.uuid, apercu: Object.assign(apercu, { numero_provisoire: entree.numero_provisoire }), resultat: null };
        viderPanier();
        S.panier.note = '';
        fermer('d-paiement');
        await compterFile();
        enregistrerBackgroundSync();
        var bilan = await lancerSync();                            // 2. puis envoi immédiat si le réseau le permet
        var e = await queue.lire(charge.uuid);
        S.derniere.resultat = e && e.resultat;
        S.derniere.erreur = e && e.etat === 'erreur' ? e.erreur : null;
        afficherSucces();
        return bilan;
    }

    function construireApercu(charge, t, r) {
        var modes = {};
        S.params.modes.forEach(function (m) { modes[m.code] = m.label; });
        return {
            uuid: charge.uuid, vendu_le: charge.venduLe || charge.vendu_le, caissier: cfg.utilisateur.nom, client: S.panier.client ? S.panier.client.nom : '',
            lignes: S.panier.lignes.map(function (l, i) { return { designation: l.designation, quantite: l.quantite, prix_unitaire: l.prix_unitaire, remise: l.remise, total_ht: t.lignes[i].total_ht }; }),
            totaux: t,
            paiements: charge.paiements.map(function (p) { return { libelle: modes[p.mode] + (p.operateur ? ' ' + p.operateur.toUpperCase() : ''), montant: p.mode === 'especes' ? Math.min(p.montant, Math.max(t.totalTtc - r.horsEspeces, 0)) : p.montant, reference: p.reference || '' }; }),
            rendu: r.rendu, recu: r.especesRecues
        };
    }

    function afficherSucces() {
        var d = S.derniere;
        var res = d.resultat;
        var ap = d.apercu;
        $('suc-resume').innerHTML = res
            ? 'Ticket <strong>' + esc(res.ticket_numero) + '</strong> · facture pro forma <strong>' + esc(res.facture_numero) + '</strong> · ' + esc(fcfa(res.total_ttc))
            : (d.erreur ? '<strong>Vente refusée par le serveur</strong> : ' + esc(d.erreur) + ' Elle reste visible dans « Ventes de cet appareil ».' : 'Vente enregistrée <strong>hors ligne</strong> sur cet appareil (n° provisoire <strong>' + esc(ap.numero_provisoire) + '</strong>) : ' + esc(fcfa(ap.totaux.totalTtc)) + '. Elle sera envoyée dès le retour du réseau.');
        $('suc-rendu').hidden = !(ap.rendu > 0);
        $('suc-rendu').textContent = 'Monnaie à rendre : ' + fcfa(ap.rendu);
        var avert = res && res.avertissements && res.avertissements.length ? res.avertissements.map(libelleAvertissement).join(' ') : '';
        $('suc-avert').hidden = avert === '';
        $('suc-avert').textContent = avert;
        $('suc-wa').disabled = !res;
        $('suc-wa').title = res ? '' : 'Disponible après synchronisation';
        $('suc-tel').value = ap.telephone || '';
        ouvrir('d-succes');
        if (localStorage.getItem('caisse_auto_impression') === '1') { imprimerDerniere(); }
        $('suc-nouvelle').focus();
    }

    function libelleAvertissement(a) {
        if (a.type === 'stock_insuffisant') { return 'Stock insuffisant pour « ' + a.article + ' » (disponible ' + a.disponible + ', vendu ' + a.demande + ') : vérifiez l’inventaire.'; }
        if (a.type === 'prix_different') { return 'Prix modifié depuis la saisie pour « ' + a.article + ' ».'; }
        if (a.type === 'session_rattachee') { return a.detail; }
        return a.detail || 'Avertissement.';
    }

    // ---------- Impression ----------
    function imprimerHtml(html) {
        var f = document.createElement('iframe');
        f.className = 'pos-iframe-impression';
        f.setAttribute('aria-hidden', 'true');
        f.srcdoc = html;
        f.onload = function () { setTimeout(function () { try { f.contentWindow.focus(); f.contentWindow.print(); } finally { setTimeout(function () { f.remove(); }, 60000); } }, 300); };
        document.body.appendChild(f);
    }

    function imprimerUrl(url) {
        var f = document.createElement('iframe');
        f.className = 'pos-iframe-impression';
        f.setAttribute('aria-hidden', 'true');
        f.src = url + (url.indexOf('?') < 0 ? '?' : '&') + 'auto=1';
        document.body.appendChild(f);
        setTimeout(function () { f.remove(); }, 60000);
    }

    function imprimerDerniere() {
        var d = S.derniere;
        if (!d) { return; }
        if (d.resultat && d.resultat.vente_id) { return imprimerUrl(cfg.urls.ticket.replace('__ID__', d.resultat.vente_id)); }
        imprimerHtml(window.CaisseTicket.html(d.apercu, ticketContexte(true)));
    }

    function ticketContexte(provisoire) {
        var p = S.params || {};
        return { societe: p.societe, tva: p.tva, ticket: p.ticket, provisoire: provisoire };
    }

    function postFormulaire(url, champs) {
        var f = document.createElement('form');
        f.method = 'post'; f.action = url; f.target = '_blank'; f.hidden = true;
        Object.keys(Object.assign({ _token: S.token }, champs)).forEach(function (k) {
            var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = Object.assign({ _token: S.token }, champs)[k]; f.appendChild(i);
        });
        document.body.appendChild(f);
        f.submit();
        f.remove();
    }

    // ---------- Synchronisation ----------
    async function lancerSync() {
        var bilan = await sync.run();
        await compterFile();
        if (bilan.etat === 'session_expiree') {
            try { await demanderReauth(); return lancerSync(); } catch (e) { return bilan; }
        }
        if (bilan.etat === 'hors_ligne') { signalerReseau(false); }
        if (bilan.erreurs > 0) { toast(bilan.erreurs + ' vente(s) refusée(s) : voir « Ventes de cet appareil ».', 'erreur'); }
        if (bilan.envoyees + bilan.doublons > 0) { await queue.purgerEnvoyees(100); }
        return bilan;
    }

    function enregistrerBackgroundSync() {
        if ('serviceWorker' in navigator && 'SyncManager' in window) {
            navigator.serviceWorker.ready.then(function (reg) { return reg.sync.register('caisse-ventes'); }).catch(function () { /* facultatif */ });
        }
    }

    // ---------- Ouverture / clôture ----------
    function ouvrirOuverture() {
        var sel = $('ouv-pv');
        sel.innerHTML = S.etat.pointsVente.map(function (p) { return '<option value="' + p.id + '"' + (S.pv && S.pv.id === p.id ? ' selected' : '') + (p.session ? ' disabled' : '') + '>' + esc(p.nom) + (p.session ? ' (déjà ouverte)' : '') + '</option>'; }).join('');
        erreur('ouv-erreur', '');
        $('ouv-etat').textContent = S.enLigne ? '' : 'Hors ligne : connectez l’appareil pour ouvrir la caisse.';
        ouvrir('d-ouverture');
        $('ouv-fond').select();
    }

    async function soumettreOuverture() {
        erreur('ouv-erreur', '');
        var fond = montant($('ouv-fond').value);
        if (isNaN(fond)) { return erreur('ouv-erreur', 'Saisissez le fond de caisse en FCFA (0 si le tiroir est vide).'); }
        try {
            var j = await json(cfg.urls.ouvrir, { method: 'POST', body: JSON.stringify({ point_vente_id: parseInt($('ouv-pv').value, 10), fond_caisse: fond, note: $('ouv-note').value }) });
            var pv = S.etat.pointsVente.find(function (p) { return p.id === j.session.point_vente_id; });
            pv.session = { id: j.session.id, caissier_id: j.session.caissier_id, caissier: cfg.utilisateur.nom, ouverte_le: j.session.ouverte_le, fond_caisse: j.session.fond_caisse };
            S.pv = pv;
            majSession();
            await sauverEtat();
            fermer('d-ouverture');
            renderEtat();
            await rafraichirDonnees();
            toast('Caisse ouverte.', 'ok');
            $('pos-recherche').focus();
        } catch (e) { erreur('ouv-erreur', S.enLigne ? e.message : 'Connexion indisponible : réessayez en ligne.'); }
    }

    async function ouvrirCloture() {
        if (!S.session) { return toast('Aucune caisse ouverte.', 'avert'); }
        await compterFile();
        $('clo-especes').value = '';
        erreur('clo-erreur', '');
        var attente = compteFile.en_attente + compteFile.erreur;
        erreur('clo-bloc', attente > 0 ? attente + ' vente(s) de cet appareil ne sont pas synchronisées : la clôture est bloquée. Synchronisez (F10) ou traitez les ventes en erreur.' : '');
        $('clo-valider').disabled = attente > 0 || !S.enLigne;
        $('clo-resume').innerHTML = '<h3>Résumé de la session</h3><p class="pos-aide">' + (S.enLigne ? 'Chargement…' : 'La clôture demande une connexion Internet.') + '</p>';
        ouvrir('d-cloture');
        if (!S.enLigne) { return; }
        try {
            var etat = await json(cfg.urls.etat);
            var pv = etat.points_vente.find(function (p) { return S.pv && p.id === S.pv.id; });
            var r = pv && pv.session && pv.session.rapport;
            if (r) {
                var lignes = ['<li><span>Fond de caisse</span><strong>' + fcfa(r.fond_caisse) + '</strong></li>', '<li><span>Ventes</span><strong>' + r.ventes + '</strong></li>', '<li><span>Total des ventes</span><strong>' + fcfa(r.total_ttc) + '</strong></li>'];
                Object.keys(r.par_mode).forEach(function (m) { var mode = S.params.modes.find(function (x) { return x.code === m; }); lignes.push('<li><span>' + esc(mode ? mode.label : m) + '</span><strong>' + fcfa(r.par_mode[m]) + '</strong></li>'); });
                if (r.depots + r.retraits + r.depenses + r.retours_especes > 0) { lignes.push('<li><span>Dépôts / retraits / dépenses / retours espèces</span><strong>' + fcfa(r.depots) + ' / ' + fcfa(r.retraits) + ' / ' + fcfa(r.depenses) + ' / ' + fcfa(r.retours_especes) + '</strong></li>'); }
                $('clo-resume').innerHTML = '<h3>Résumé de la session</h3><ul class="pos-liste-pay">' + lignes.join('') + '</ul><p class="pos-aide">Le montant d’espèces attendu n’est pas affiché : comptez d’abord le tiroir.</p>';
            }
        } catch (e) { $('clo-resume').innerHTML = '<h3>Résumé de la session</h3><p class="pos-erreur">' + esc(e.message) + '</p>'; }
    }

    async function soumettreCloture() {
        erreur('clo-erreur', '');
        var v = montant($('clo-especes').value);
        if (isNaN(v)) { return erreur('clo-erreur', 'Saisissez le montant des espèces comptées (en FCFA).'); }
        await compterFile();
        try {
            var j = await json(cfg.urls.cloturer.replace('__ID__', S.session.id), { method: 'POST', body: JSON.stringify({ especes_comptees: v, note: $('clo-note').value, en_attente: compteFile.en_attente + compteFile.erreur }) });
            S.pv.session = null;
            majSession();
            await sauverEtat();
            await store.put('kv', 'panier', null);
            $('clo-resume').innerHTML = '<h3>Caisse clôturée</h3><p>Rapport <strong>' + esc(j.numero_z) + '</strong>. Écart de caisse : <strong>' + esc(fcfa(j.ecart)) + '</strong>' + (j.ecart === 0 ? ' (caisse juste).' : (j.ecart > 0 ? ' (excédent).' : ' (manque).')) + '</p><p><a class="pos-btn" href="' + esc(j.url) + '" target="_blank" rel="noopener">Ouvrir le rapport Z</a></p>';
            $('clo-valider').hidden = true;
            renderEtat();
        } catch (e) { erreur('clo-erreur', e.message); }
    }

    // ---------- Client ----------
    function ouvrirClient() {
        $('cli-q').value = '';
        renderClients();
        ouvrir('d-client');
        $('cli-q').focus();
    }

    function renderClients() {
        var l = cat.rechercherClients($('cli-q').value);
        $('cli-liste').innerHTML = l.map(function (c) { return '<li><button type="button" class="pos-choix" data-id="' + c.id + '"><strong>' + esc(c.nom) + '</strong><span>' + esc(c.telephone || '') + '</span></button></li>'; }).join('') || '<li class="pos-aide">Aucun client trouvé : créez-le à droite.</li>';
    }

    // ---------- Remise ----------
    function ouvrirRemise() {
        var peut = cfg.droits.remise;
        show('rem-interdit', !peut);
        show('rem-champs', peut);
        $('rem-ok').disabled = !peut;
        var sel = $('rem-cible');
        sel.innerHTML = '<option value="global">Tout le ticket</option>' + S.panier.lignes.map(function (l) { return '<option value="' + l.cle + '">' + esc(l.designation) + '</option>'; }).join('');
        $('rem-valeur').value = '';
        erreur('rem-erreur', '');
        majPlafondRemise();
        ouvrir('d-remise');
        if (peut) { $('rem-valeur').focus(); }
    }

    function majPlafondRemise() {
        var global = $('rem-cible').value === 'global';
        $('rem-type').disabled = !global;
        if (!global) { $('rem-type').value = 'pct'; }
        var p = S.params.remises;
        $('rem-plafond').textContent = 'Plafond : ' + Cart.texte(BigInt(global ? p.globale_max : p.ligne_max), 2) + ' %';
    }

    function appliquerRemise() {
        erreur('rem-erreur', '');
        var cible = $('rem-cible').value;
        var valeur = $('rem-valeur').value.trim().replace(',', '.');
        if (valeur === '') {
            if (cible === 'global') { S.panier.remiseGlobale = null; } else { S.panier = Cart.modifierLigne(S.panier, cible, { remise: '0' }); }
            fermer('d-remise'); return renderPanier();
        }
        var type = cible === 'global' ? $('rem-type').value : 'pct';
        try {
            var plafond = BigInt(cible === 'global' ? S.params.remises.globale_max : S.params.remises.ligne_max);
            if (type === 'pct' && (Cart.scaled(valeur, 2) <= 0n || Cart.scaled(valeur, 2) > plafond)) { return erreur('rem-erreur', 'La remise doit être comprise entre 0 et ' + Cart.texte(plafond, 2) + ' %.'); }
            var avant = S.panier;
            if (cible === 'global') { S.panier = Object.assign({}, S.panier, { remiseGlobale: { type: type, valeur: type === 'pct' ? Cart.texte(Cart.scaled(valeur, 2), 2) : String(montant(valeur)) } }); }
            else { S.panier = Cart.modifierLigne(S.panier, cible, { remise: Cart.texte(Cart.scaled(valeur, 2), 2) }); }
            var t = Cart.totaux(S.panier, S.params.tva);
            if (cible === 'global' && type === 'montant') {
                var pct = Cart.diviser(BigInt(t.remiseGlobale) * 10000n, BigInt(t.totalHt + t.remiseGlobale));
                if (pct > plafond) { S.panier = avant; return erreur('rem-erreur', 'Cette remise dépasse le plafond de ' + Cart.texte(plafond, 2) + ' % du total.'); }
            }
        } catch (e) { S.panier = S.panier; return erreur('rem-erreur', e.message); }
        fermer('d-remise');
        renderPanier();
    }

    // ---------- Tickets en attente (suspendus) ----------
    async function suspendre() {
        if (S.panier.lignes.length === 0) { return toast('Le panier est vide.', 'avert'); }
        var id = Cart.uuid();
        var t = totauxPanier();
        await store.put('attente', id, { id: id, cree_le: new Date().toISOString(), panier: S.panier, total: t ? t.totalTtc : 0 });
        viderPanier();
        await compterSuspendus();
        toast('Ticket mis en attente.', 'ok');
    }

    async function compterSuspendus() { var n = await store.count('attente'); $('pos-susp-n').hidden = n === 0; $('pos-susp-n').textContent = n; }

    async function ouvrirAttente() {
        var l = (await store.all('attente')).map(function (e) { return e.valeur; }).sort(function (a, b) { return a.cree_le < b.cree_le ? -1 : 1; });
        $('att-liste').innerHTML = l.map(function (e) {
            return '<li><div class="pos-choix"><span><strong>' + esc(fcfa(e.total)) + '</strong> · ' + e.panier.lignes.length + ' ligne(s) · ' + esc(new Date(e.cree_le).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })) + '</span><span><button type="button" class="pos-btn pos-btn--petit" data-reprendre="' + e.id + '">Reprendre</button> <button type="button" class="pos-btn pos-btn--petit pos-btn--danger" data-suppr="' + e.id + '">Supprimer</button></span></div></li>';
        }).join('');
        show('att-vide', l.length === 0);
        ouvrir('d-attente');
    }

    // ---------- File de ventes de l'appareil ----------
    async function ouvrirFile() {
        var l = (await queue.lister()).reverse();
        var libelles = { en_attente: 'En attente', envoyee: 'Envoyée', erreur: 'Erreur' };
        $('fil-liste').innerHTML = l.map(function (e) {
            var r = e.resultat;
            return '<li><div class="pos-choix pos-choix--col"><span><span class="pos-etat pos-etat--' + e.etat + '">' + libelles[e.etat] + '</span> <strong>' + esc(r ? r.ticket_numero : e.numero_provisoire) + '</strong>' + (r ? ' · facture ' + esc(r.facture_numero) : '') + ' · ' + esc(new Date(e.cree_le).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' })) + '</span>' +
                (e.erreur ? '<span class="pos-erreur">' + esc(e.erreur) + '</span>' : '') +
                '<span class="pos-actions-ligne">' + (e.etat === 'erreur' ? '<button type="button" class="pos-btn pos-btn--petit" data-reessayer="' + e.uuid + '">Renvoyer</button>' : '') +
                (r ? '<button type="button" class="pos-btn pos-btn--petit" data-imprimer="' + r.vente_id + '">Réimprimer</button>' : '<button type="button" class="pos-btn pos-btn--petit" data-provisoire="' + e.uuid + '">Ticket provisoire</button>') + '</span></div></li>';
        }).join('');
        show('fil-vide', l.length === 0);
        ouvrir('d-file');
    }

    async function ticketProvisoire(uuid) {
        var e = await queue.lire(uuid);
        if (!e) { return; }
        var p = e.payload;
        var t = Cart.totaux({ lignes: p.lignes.map(function (l, i) { return Object.assign({ cle: 'x' + i }, l); }), remiseGlobale: p.remise_globale }, S.params.tva);
        var modes = {}; S.params.modes.forEach(function (m) { modes[m.code] = m.label; });
        var r = Cart.reglement(t.totalTtc, p.paiements);
        imprimerHtml(window.CaisseTicket.html({
            numero_provisoire: e.numero_provisoire, vendu_le: p.vendu_le, caissier: cfg.utilisateur.nom, client: p.client ? (p.client.nom || '') : '',
            lignes: p.lignes.map(function (l, i) { return { designation: l.designation, quantite: l.quantite, prix_unitaire: l.prix_unitaire, remise: l.remise, total_ht: t.lignes[i].total_ht }; }),
            totaux: t, paiements: p.paiements.map(function (x) { return { libelle: modes[x.mode], montant: x.mode === 'especes' ? Math.min(x.montant, Math.max(t.totalTtc - r.horsEspeces, 0)) : x.montant, reference: x.reference || '' }; }), rendu: r.rendu, recu: r.especesRecues
        }, ticketContexte(true)));
    }

    async function exporterFile() {
        var l = await queue.lister();
        var blob = new Blob([JSON.stringify(l, null, 2)], { type: 'application/json' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'ventes-caisse-' + new Date().toISOString().slice(0, 10) + '.json';
        document.body.appendChild(a); a.click(); a.remove();
    }

    // ---------- Mouvement de caisse ----------
    function ouvrirMouvement() {
        if (!S.session) { return toast('Ouvrez la caisse d’abord.', 'avert'); }
        ['mvt-montant', 'mvt-motif', 'mvt-just'].forEach(function (i) { $(i).value = ''; });
        $('mvt-fichier').value = '';
        erreur('mvt-erreur', S.enLigne ? '' : 'Hors ligne : le mouvement de caisse demande une connexion Internet.');
        ouvrir('d-mouvement');
    }

    async function soumettreMouvement() {
        erreur('mvt-erreur', '');
        var m = montant($('mvt-montant').value);
        if (!(m > 0)) { return erreur('mvt-erreur', 'Saisissez le montant en FCFA.'); }
        if (!$('mvt-motif').value.trim()) { return erreur('mvt-erreur', 'Le motif est obligatoire.'); }
        var fd = new FormData();
        fd.append('type', $('mvt-type').value); fd.append('montant', m); fd.append('motif', $('mvt-motif').value.trim()); fd.append('justificatif', $('mvt-just').value.trim());
        if ($('mvt-fichier').files[0]) { fd.append('fichier', $('mvt-fichier').files[0]); }
        try {
            await json(cfg.urls.mouvement.replace('__ID__', S.session.id), { method: 'POST', body: fd });
            fermer('d-mouvement');
            toast('Mouvement enregistré.', 'ok');
        } catch (e) { erreur('mvt-erreur', S.enLigne ? e.message : 'Connexion indisponible.'); }
    }

    // ---------- Verrouillage par PIN ----------
    var minuteurVerrou = null;
    function reinitialiserVerrou() {
        clearTimeout(minuteurVerrou);
        if (!cfg.aPin || S.lock) { return; }
        minuteurVerrou = setTimeout(verrouiller, Math.max(cfg.verrouMinutes, 1) * 60000);
    }

    async function verrouiller() {
        if (!cfg.aPin) { return toast('Définissez d’abord votre code PIN (Menu > Mon code PIN).', 'avert'); }
        if (!S.enLigne && !(await store.get('kv', 'pin_local'))) { return toast('Verrouillage hors ligne indisponible : saisissez votre PIN une fois en ligne.', 'avert'); }
        S.lock = true;
        document.querySelectorAll('dialog[open]').forEach(function (d) { d.close(); });
        $('pin-nom').textContent = cfg.utilisateur.nom;
        $('pin-code').value = '';
        erreur('pin-erreur', '');
        show('pos-verrouille', true);
        $('pos-racine').classList.add('pos--verrouille');
        $('pin-code').focus();
    }

    function deverrouille() {
        S.lock = false;
        show('pos-verrouille', false);
        $('pos-racine').classList.remove('pos--verrouille');
        reinitialiserVerrou();
        $('pos-recherche').focus();
    }

    async function hacherPin(pin, sel) {
        var cle = await crypto.subtle.importKey('raw', new TextEncoder().encode(pin), 'PBKDF2', false, ['deriveBits']);
        var bits = await crypto.subtle.deriveBits({ name: 'PBKDF2', salt: sel, iterations: 120000, hash: 'SHA-256' }, cle, 256);
        return Array.prototype.map.call(new Uint8Array(bits), function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }

    async function memoriserPinLocal(pin) {
        var sel = crypto.getRandomValues(new Uint8Array(16));
        await store.put('kv', 'pin_local', { sel: Array.from(sel), hash: await hacherPin(pin, sel), essais: 0 });
    }

    async function verifierPin(pin) {
        erreur('pin-erreur', '');
        if (S.enLigne) {
            try {
                await json(cfg.urls.pinVerifier, { method: 'POST', body: JSON.stringify({ pin: pin }) });
                await memoriserPinLocal(pin);
                return deverrouille();
            } catch (e) {
                if (e.status) { return erreur('pin-erreur', e.message); }   // refus du serveur (code faux, bloqué)
            }                                                             // sinon : réseau tombé, on retombe sur la vérification locale
        }
        var local = await store.get('kv', 'pin_local');
        if (!local) { return erreur('pin-erreur', 'Déverrouillage hors ligne impossible : reconnectez l’appareil.'); }
        if (local.essais >= 5) { return erreur('pin-erreur', 'Trop d’essais hors ligne : reconnectez l’appareil pour déverrouiller.'); }
        var h = await hacherPin(pin, new Uint8Array(local.sel));
        if (h === local.hash) { local.essais = 0; await store.put('kv', 'pin_local', local); return deverrouille(); }
        local.essais += 1;
        await store.put('kv', 'pin_local', local);
        erreur('pin-erreur', 'Code PIN incorrect (' + (5 - local.essais) + ' essai(s) restant(s) hors ligne).');
    }

    async function soumettrePin() {
        erreur('pind-erreur', '');
        var pin = $('pind-pin').value;
        if (!/^\d{4,6}$/.test(pin)) { return erreur('pind-erreur', 'Le code PIN comporte 4 à 6 chiffres.'); }
        if (pin !== $('pind-conf').value) { return erreur('pind-erreur', 'Les deux codes ne sont pas identiques.'); }
        try {
            await json(cfg.urls.pinDefinir, { method: 'POST', body: JSON.stringify({ pin: pin, pin_confirmation: pin, mot_de_passe: $('pind-mdp').value }) });
            await memoriserPinLocal(pin);
            cfg.aPin = true;
            fermer('d-pin');
            toast('Code PIN enregistré.', 'ok');
            reinitialiserVerrou();
        } catch (e) { erreur('pind-erreur', e.message); }
    }

    // ---------- Déconnexion : purge des données locales ----------
    async function quitter() {
        await compterFile();
        var n = compteFile.en_attente + compteFile.erreur;
        if (n > 0 && !confirm(n + ' vente(s) ne sont pas encore envoyées au serveur. Se déconnecter les SUPPRIMERA de cet appareil.\n\nAnnuler pour synchroniser d’abord.')) { return; }
        await purgerLocal();
        location.href = cfg.urls.quitter;
    }

    async function purgerLocal() {
        try { await store.clear(); } catch (e) { /* la base peut être indisponible : on continue la purge */ }
        try { localStorage.removeItem('caisse_auto_impression'); } catch (e) { /* ignoré */ }
        if (window.caches) { var noms = await caches.keys(); await Promise.all(noms.filter(function (n) { return n.indexOf('caisse-') === 0; }).map(function (n) { return caches.delete(n); })); }
        if (navigator.serviceWorker && navigator.serviceWorker.controller) { navigator.serviceWorker.controller.postMessage({ type: 'PURGER' }); }
    }

    // ---------- Chargement des données ----------
    async function rafraichirDonnees() {
        if (!S.enLigne) { return; }
        var r = await Promise.all([cat.rafraichir(), cat.rafraichirParametres(), cat.rafraichirClients()]);
        S.params = await cat.parametres();
        if (r[0].etat === 'mis_a_jour') { renderCategories(); renderGrille(); }
        if (r[0].etat === 'erreur' && cat.tous().length === 0) { toast('Catalogue indisponible : réessayez en ligne.', 'erreur'); }
        renderPanier();
    }

    async function verifierProprietaire() {
        var proprio = await store.get('kv', 'proprietaire');
        var c = await queue.compter();
        if (proprio && proprio !== cfg.utilisateur.id && (c.en_attente + c.erreur) > 0) {
            S.bloque = 'La file de ventes de cet appareil appartient à un autre caissier : exportez-la (Menu > Ventes de cet appareil) puis faites-la synchroniser par ce caissier.';
        } else if (proprio && proprio !== cfg.utilisateur.id) {
            await store.clear('file'); await store.clear('attente'); await store.put('kv', 'pin_local', null);
        }
        await store.put('kv', 'proprietaire', cfg.utilisateur.id);
    }

    // ---------- Événements ----------
    function lier() {
        $('pos-recherche').addEventListener('input', renderGrille);
        $('pos-recherche').addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var code = this.value.trim();
                if (!code) { return; }
                var p = cat.parCode(code);
                var trouves = p ? [p] : cat.rechercher(code, filtreCategorie);
                if (trouves.length === 1) { ajouterProduit(trouves[0]); this.value = ''; renderGrille(); }
                else if (trouves.length === 0) { toast('Aucun produit pour « ' + code + ' ».', 'avert'); this.select(); }
                else { toast(trouves.length + ' résultats : touchez le produit voulu.', 'avert'); }
            } else if (e.key === 'Escape' && this.value) { this.value = ''; renderGrille(); }
        });
        $('pos-grille').addEventListener('click', function (e) {
            var b = e.target.closest('.pos-produit');
            if (b) { var p = cat.produit(parseInt(b.dataset.id, 10)); if (p) { ajouterProduit(p); } }
        });
        var lignes = $('pos-lignes');
        lignes.addEventListener('click', function (e) {
            var b = e.target.closest('[data-act]');
            if (!b || b.tagName === 'INPUT') { return; }
            var cle = b.closest('.pos-ligne').dataset.cle;
            if (b.dataset.act === 'plus') { modifierQuantite(cle, 1); } else if (b.dataset.act === 'moins') { modifierQuantite(cle, -1); } else if (b.dataset.act === 'suppr') { S.panier = Cart.retirerLigne(S.panier, cle); renderPanier(); }
        });
        lignes.addEventListener('change', function (e) { if (e.target.dataset.act === 'qte') { modifierQuantite(e.target.closest('.pos-ligne').dataset.cle, 0, e.target.value); } });

        $('pos-payer').addEventListener('click', ouvrirPaiement);
        $('pos-client').addEventListener('click', ouvrirClient);
        $('pos-remise').addEventListener('click', ouvrirRemise);
        $('pos-suspendre').addEventListener('click', suspendre);
        $('pos-attente-liste').addEventListener('click', ouvrirAttente);
        $('pos-annuler').addEventListener('click', function () { if (S.panier.lignes.length && confirm('Annuler ce ticket et vider le panier ?')) { viderPanier(); } });
        $('pos-libre').addEventListener('click', function () { $('lib-des').value = ''; $('lib-prix').value = ''; $('lib-qte').value = '1'; erreur('lib-erreur', ''); ouvrir('d-libre'); $('lib-des').focus(); });
        $('pos-sync').addEventListener('click', function () { toast('Synchronisation…'); lancerSync().then(function (b) { toast(b.etat === 'rien' ? 'Aucune vente en attente.' : (b.etat === 'hors_ligne' ? 'Hors ligne : réessai automatique au retour du réseau.' : 'Synchronisation terminée.'), b.etat === 'hors_ligne' ? 'avert' : 'ok'); }); });
        $('pos-verrou').addEventListener('click', verrouiller);
        $('pos-menu').addEventListener('click', function () { $('m-historique').href = cfg.urls.ventes; $('m-admin').href = cfg.urls.admin; show('m-cloture', cfg.droits.cloturer); ouvrir('d-menu'); });

        document.querySelectorAll('[data-fermer]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
        document.querySelectorAll('dialog form').forEach(function (f) { f.addEventListener('submit', function (e) { e.preventDefault(); }); });

        $('ouv-form').addEventListener('submit', soumettreOuverture);
        $('clo-form').addEventListener('submit', soumettreCloture);
        $('pay-form').addEventListener('submit', validerVente);
        $('pay-ajouter').addEventListener('click', ajouterPaiement);
        $('pay-montant').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ajouterPaiement(); } });
        $('pay-modes').addEventListener('change', function (e) { S.modePaiement = e.target.value; $('pay-montant').value = ''; erreur('pay-erreur', ''); majPaiement(); });
        $('pay-rapide').addEventListener('click', function (e) { var b = e.target.closest('[data-montant]'); if (b) { $('pay-montant').value = b.dataset.montant; if (S.modePaiement !== 'especes' || b.textContent.indexOf('Exact') === 0) { ajouterPaiement(); } else { $('pay-montant').focus(); } } });
        $('pay-liste').addEventListener('click', function (e) { var b = e.target.closest('[data-retirer]'); if (b) { S.paiements.splice(parseInt(b.dataset.retirer, 10), 1); majPaiement(); } });

        $('suc-imprimer').addEventListener('click', imprimerDerniere);
        $('suc-nouvelle').addEventListener('click', function () { fermer('d-succes'); $('pos-recherche').focus(); });
        $('suc-wa').addEventListener('click', function () { var r = S.derniere && S.derniere.resultat; if (r) { postFormulaire(cfg.urls.ticket.replace('/ticket', '/whatsapp').replace('__ID__', r.vente_id), { telephone: $('suc-tel').value }); } });
        $('d-succes').addEventListener('cancel', function () { $('pos-recherche').focus(); });

        $('cli-q').addEventListener('input', renderClients);
        $('cli-liste').addEventListener('click', function (e) { var b = e.target.closest('[data-id]'); if (b) { var c = cat.rechercherClients('').concat(cat.rechercherClients($('cli-q').value)).find(function (x) { return x.id === parseInt(b.dataset.id, 10); }); S.panier.client = c ? { id: c.id, nom: c.nom, telephone: c.telephone } : null; fermer('d-client'); renderPanier(); } });
        $('cli-creer').addEventListener('click', function () {
            var nom = $('cli-nom').value.trim(); var tel = $('cli-tel').value.trim();
            if (!nom && !tel) { return toast('Saisissez au moins un nom ou un téléphone.', 'avert'); }
            S.panier.client = { nom: nom || 'Client comptoir', telephone: tel }; fermer('d-client'); renderPanier();
        });
        $('cli-comptoir').addEventListener('click', function () { S.panier.client = null; fermer('d-client'); renderPanier(); });

        $('rem-cible').addEventListener('change', majPlafondRemise);
        $('rem-form').addEventListener('submit', appliquerRemise);
        $('lib-form').addEventListener('submit', function () {
            var des = $('lib-des').value.trim(); var prix = montant($('lib-prix').value);
            if (!des) { return erreur('lib-erreur', 'Indiquez la désignation.'); }
            if (isNaN(prix)) { return erreur('lib-erreur', 'Saisissez le prix en FCFA.'); }
            try { Cart.scaled($('lib-qte').value, 3); } catch (e) { return erreur('lib-erreur', 'Quantité invalide.'); }
            S.panier = Cart.ajouterLibre(S.panier, des, prix, $('lib-qte').value); fermer('d-libre'); renderPanier();
        });
        $('mvt-form').addEventListener('submit', soumettreMouvement);

        $('att-liste').addEventListener('click', async function (e) {
            var r = e.target.closest('[data-reprendre]'); var s = e.target.closest('[data-suppr]');
            if (r) { var v = await store.get('attente', r.dataset.reprendre); if (S.panier.lignes.length && !confirm('Remplacer le panier en cours ?')) { return; } S.panier = v.panier; await store.remove('attente', v.id); fermer('d-attente'); renderPanier(); compterSuspendus(); }
            if (s && confirm('Supprimer ce ticket en attente ?')) { await store.remove('attente', s.dataset.suppr); compterSuspendus(); ouvrirAttente(); }
        });
        $('fil-liste').addEventListener('click', async function (e) {
            var re = e.target.closest('[data-reessayer]'); var im = e.target.closest('[data-imprimer]'); var pr = e.target.closest('[data-provisoire]');
            if (re) { await queue.reessayer(re.dataset.reessayer); await lancerSync(); ouvrirFile(); }
            if (im) { imprimerUrl(cfg.urls.ticket.replace('__ID__', im.dataset.imprimer) + '?duplicata=1'); }
            if (pr) { ticketProvisoire(pr.dataset.provisoire); }
        });
        $('fil-export').addEventListener('click', exporterFile);

        $('m-file').addEventListener('click', function () { fermer('d-menu'); ouvrirFile(); });
        $('m-mouvement').addEventListener('click', function () { fermer('d-menu'); ouvrirMouvement(); });
        $('m-cloture').addEventListener('click', function () { fermer('d-menu'); ouvrirCloture(); });
        $('m-pin').addEventListener('click', function () { fermer('d-menu'); ['pind-pin', 'pind-conf', 'pind-mdp'].forEach(function (i) { $(i).value = ''; }); erreur('pind-erreur', ''); ouvrir('d-pin'); });
        $('m-aide').addEventListener('click', function () { fermer('d-menu'); ouvrir('d-aide'); });
        $('m-quitter').addEventListener('click', quitter);
        $('pind-form').addEventListener('submit', soumettrePin);
        $('pin-form').addEventListener('submit', function (e) { e.preventDefault(); verifierPin($('pin-code').value); });

        $('rea-form').addEventListener('submit', async function () {
            erreur('rea-erreur', '');
            try {
                var r = await fetch(cfg.urls.reauth, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ email: $('rea-email').value, password: $('rea-mdp').value }) });
                var j = await r.json().catch(function () { return {}; });
                if (!r.ok) { return erreur('rea-erreur', j.message || 'Connexion refusée.'); }
                if (j.utilisateur.id !== cfg.utilisateur.id) { return erreur('rea-erreur', 'Cette caisse appartient à ' + cfg.utilisateur.nom + ' : reconnectez-vous avec son compte.'); }
                S.token = j.jeton; $('rea-mdp').value = ''; fermer('d-reauth'); signalerReseau(true);
                if (S.reauth) { S.reauth.resolve(); S.reauth = null; }
            } catch (e) { erreur('rea-erreur', 'Connexion indisponible : réessayez.'); }
        });
        $('d-reauth').addEventListener('close', function () { if (S.reauth) { S.reauth.reject(new Error('annule')); S.reauth = null; } });

        ['pointerdown', 'keydown', 'touchstart'].forEach(function (ev) { document.addEventListener(ev, reinitialiserVerrou, { passive: true }); });
        document.addEventListener('keydown', raccourcis);
        window.addEventListener('online', function () { rafraichirJeton().then(function () { signalerReseau(true); lancerSync(); }, function () { /* le ping suivant réessaiera */ }); });
        window.addEventListener('offline', function () { signalerReseau(false); });
        if (navigator.serviceWorker) { navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && e.data.type === 'SYNC') { lancerSync(); } }); }
        document.addEventListener('visibilitychange', function () { if (!document.hidden && S.enLigne) { lancerSync(); } });
    }

    function raccourcis(e) {
        if (S.lock) { return; }
        var ctrl = e.ctrlKey || e.metaKey;
        if (ctrl && e.key.toLowerCase() === 'l') { e.preventDefault(); return verrouiller(); }
        if (modalOuverte()) { return; }
        var actions = { F2: function () { $('pos-recherche').focus(); $('pos-recherche').select(); }, F4: ouvrirClient, F6: ouvrirRemise, F8: suspendre, F9: ouvrirPaiement, F10: function () { $('pos-sync').click(); } };
        if (actions[e.key]) { e.preventDefault(); actions[e.key](); }
    }

    // ---------- Démarrage ----------
    async function demarrer() {
        try { await verifierProprietaire(); } catch (e) { /* stockage indisponible : fonctionnement en mémoire */ }
        cat = window.CaisseCatalogue.creer({ store: store, fetch: function (u, o) { return fetch(u, o).then(function (r) { signalerReseau(true); return r; }, function (e) { signalerReseau(false); throw e; }); }, urls: cfg.urls, pointVenteId: function () { return S.pv ? S.pv.id : null; } });
        sync = window.CaisseSync.creer({ queue: queue, fetch: function (u, o) { return fetch(u, o); }, url: cfg.urls.sync, getToken: function () { return S.token; }, refreshToken: rafraichirJeton });

        await chargerEtatLocal();
        await cat.charger();
        S.params = await cat.parametres();
        if (!S.params) { S.params = { societe: {}, tva: { active: false, taux: '0' }, modes: [{ code: 'especes', label: 'Espèces', reference: false, rendu: true }], remises: { ligne_max: 0, globale_max: 0 }, ticket: { format: '80' } }; }
        var panierLocal = await store.get('kv', 'panier');
        if (panierLocal && panierLocal.lignes) { S.panier = panierLocal; }
        lier();
        renderCategories(); renderGrille(); renderEtat(); compterSuspendus();
        reinitialiserVerrou();

        if (S.enLigne) { await rafraichirDonnees(); renderEtat(); }
        if (S.enLigne && S.etat.pointsVente.length && !S.session && !S.autreCaissier && !S.bloque) { ouvrirOuverture(); }
        lancerSync();
        setInterval(function () { if (navigator.onLine) { rafraichirJeton().then(function () { if (S.enLigne) { lancerSync(); } }, function (e) { if (e && e.status === 401) { demanderReauth().catch(function () {}); } }); } else { signalerReseau(false); } }, 30000);
        setInterval(function () { if (S.enLigne) { rafraichirDonnees(); } }, 300000);

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(cfg.urls.sw, { scope: '/admin/caisse/' }).catch(function () { toast('Mode hors ligne indisponible : Service Worker non enregistré (HTTPS requis).', 'avert'); });
        }
        $('pos-recherche').focus();
    }

    demarrer();
}());
