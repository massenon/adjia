/* File d'attente des ventes de la caisse. Chaque vente a un UUID (clé d'idempotence) et un état :
   en_attente -> envoyee (réussite ou doublon) | erreur (refusée par le serveur : conservée et visible, jamais supprimée en silence).
   Une vente n'est supprimée qu'après envoi réussi (et seulement quand on purge les anciennes) ou par action explicite. */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) { module.exports = factory(); } else { root.CaisseQueue = factory(); }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var ETATS = { ATTENTE: 'en_attente', ENVOYEE: 'envoyee', ERREUR: 'erreur' };

    function creer(store, options) {
        var o = options || {};
        var maintenant = o.maintenant || function () { return new Date().toISOString(); };

        /** Numéro provisoire LOC-0001, propre à l'appareil, qui ne repart jamais de zéro (compteur persistant). */
        function numeroProvisoire() {
            return store.get('kv', 'loc_compteur').then(function (n) {
                var suivant = (n || 0) + 1;
                return store.put('kv', 'loc_compteur', suivant).then(function () { return 'LOC-' + String(suivant).padStart(4, '0'); });
            });
        }

        /** Enregistre la vente localement AVANT toute tentative d'envoi. Renvoie l'entrée créée. */
        function ajouter(charge) {
            return numeroProvisoire().then(function (loc) {
                var payload = Object.assign({}, charge, { numero_provisoire: loc });
                var entree = { uuid: payload.uuid, etat: ETATS.ATTENTE, payload: payload, numero_provisoire: loc, cree_le: maintenant(), essais: 0, erreur: null, resultat: null, reessayer: true };
                return store.put('file', entree.uuid, entree).then(function () { return entree; });
            });
        }

        function lister() {
            return store.all('file').then(function (l) {
                return l.map(function (e) { return e.valeur; }).sort(function (a, b) { return a.cree_le < b.cree_le ? -1 : a.cree_le > b.cree_le ? 1 : 0; });
            });
        }

        function lire(uuid) { return store.get('file', uuid); }

        function compter() {
            return lister().then(function (l) {
                var c = { en_attente: 0, envoyee: 0, erreur: 0 };
                l.forEach(function (e) { c[e.etat] = (c[e.etat] || 0) + 1; });
                return c;
            });
        }

        /** Ventes à envoyer : en attente, dans l'ordre de création. */
        function aEnvoyer(limite) {
            return lister().then(function (l) { return l.filter(function (e) { return e.etat === ETATS.ATTENTE; }).slice(0, limite || 25); });
        }

        function maj(uuid, fn) {
            return lire(uuid).then(function (e) {
                if (!e) { return null; }
                fn(e);
                return store.put('file', uuid, e).then(function () { return e; });
            });
        }

        function marquerEnvoyee(uuid, resultat) {
            return maj(uuid, function (e) { e.etat = ETATS.ENVOYEE; e.resultat = resultat; e.erreur = null; e.envoye_le = maintenant(); });
        }

        function marquerErreur(uuid, message, reessayer) {
            return maj(uuid, function (e) { e.etat = ETATS.ERREUR; e.erreur = message; e.reessayer = reessayer !== false; e.essais += 1; });
        }

        /** Échec réseau ou serveur indisponible : la vente reste en attente, on compte la tentative. */
        function noterEssai(uuid) {
            return maj(uuid, function (e) { e.essais += 1; });
        }

        /** Remet une vente refusée en attente (après correction côté serveur : caisse ouverte, droits…). */
        function reessayer(uuid) {
            return maj(uuid, function (e) { if (e.etat === ETATS.ERREUR) { e.etat = ETATS.ATTENTE; e.erreur = null; } });
        }

        /** Supprime les ventes déjà envoyées au-delà des $garder plus récentes (elles restent réimprimables). */
        function purgerEnvoyees(garder) {
            return lister().then(function (l) {
                var envoyees = l.filter(function (e) { return e.etat === ETATS.ENVOYEE; });
                var aSupprimer = envoyees.slice(0, Math.max(envoyees.length - (garder === undefined ? 100 : garder), 0));
                return Promise.all(aSupprimer.map(function (e) { return store.remove('file', e.uuid); })).then(function () { return aSupprimer.length; });
            });
        }

        function supprimer(uuid) { return store.remove('file', uuid); }

        return { ETATS: ETATS, ajouter: ajouter, lister: lister, lire: lire, compter: compter, aEnvoyer: aEnvoyer, marquerEnvoyee: marquerEnvoyee, marquerErreur: marquerErreur, noterEssai: noterEssai, reessayer: reessayer, purgerEnvoyees: purgerEnvoyees, supprimer: supprimer };
    }

    return { creer: creer, ETATS: ETATS };
}));
