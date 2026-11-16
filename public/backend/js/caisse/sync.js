/* Synchronisation des ventes en attente vers POST /admin/caisse/api/ventes/sync.
   - Idempotent : un UUID déjà reçu revient en « doublon » et est traité comme un succès.
   - Rapport par vente : succès, doublon ou erreur avec message ; une vente refusée n'empêche pas les autres.
   - Jamais de perte : réseau coupé, 5xx, session expirée (401) ou jeton périmé (419) laissent les ventes en attente.
   Dépendances injectées (fetch, jetons, file) : testable sans navigateur ni réseau. */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) { module.exports = factory(); } else { root.CaisseSync = factory(); }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    /**
     * options : { queue, fetch, url, getToken(), refreshToken(), onReauth?() -> Promise<void>, taille? }
     * run() renvoie { etat: 'termine' | 'hors_ligne' | 'session_expiree' | 'erreur_serveur' | 'rien', envoyees, doublons, erreurs, restantes, details }
     */
    function creer(options) {
        var enCours = null;
        var taille = options.taille || 25;

        function post(ventes, apresRafraichissement) {
            return options.fetch(options.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': options.getToken() },
                body: JSON.stringify({ ventes: ventes.map(function (e) { return e.payload; }) })
            }).then(function (reponse) {
                if (reponse.status === 419 && !apresRafraichissement) {
                    return options.refreshToken().then(function () { return post(ventes, true); });
                }
                return reponse;
            });
        }

        function traiter(reponse, lot, bilan) {
            return reponse.json().then(function (corps) {
                var parUuid = {};
                (corps.resultats || []).forEach(function (r) { if (r && r.uuid) { parUuid[r.uuid] = r; } });
                var suite = Promise.resolve();
                lot.forEach(function (e) {
                    suite = suite.then(function () {
                        var r = parUuid[e.uuid];
                        if (!r) { bilan.restantes += 1; return options.queue.noterEssai(e.uuid); } // absente du rapport : reste en attente
                        if (r.statut === 'ok' || r.statut === 'doublon') {
                            if (r.statut === 'ok') { bilan.envoyees += 1; } else { bilan.doublons += 1; }
                            bilan.details.push(r);
                            return options.queue.marquerEnvoyee(e.uuid, r);
                        }
                        bilan.erreurs += 1;
                        bilan.details.push(r);
                        if (r.reessayer) { bilan.restantes += 1; return options.queue.noterEssai(e.uuid); }
                        return options.queue.marquerErreur(e.uuid, r.erreur || 'Vente refusée.', false);
                    });
                });
                return suite;
            });
        }

        function boucle(bilan) {
            return options.queue.aEnvoyer(taille).then(function (lot) {
                if (lot.length === 0) { return bilan; }
                return post(lot).then(function (reponse) {
                    if (reponse.status === 401) { bilan.etat = 'session_expiree'; return bilan; }
                    if (reponse.status === 419) { bilan.etat = 'session_expiree'; return bilan; }
                    if (reponse.status >= 500 || reponse.status === 429) {
                        bilan.etat = 'erreur_serveur';
                        return Promise.all(lot.map(function (e) { return options.queue.noterEssai(e.uuid); })).then(function () { return bilan; });
                    }
                    if (reponse.status === 422 || !reponse.ok) {
                        // Enveloppe refusée en bloc : on ne perd rien, on garde en attente et on le signale.
                        bilan.etat = 'erreur_serveur';
                        return Promise.all(lot.map(function (e) { return options.queue.noterEssai(e.uuid); })).then(function () { return bilan; });
                    }
                    var avant = bilan.restantes;
                    return traiter(reponse, lot, bilan).then(function () {
                        // Si aucune vente du lot n'a avancé (toutes « restantes »), on arrête pour ne pas boucler.
                        return bilan.restantes > avant && bilan.restantes - avant >= lot.length ? bilan : boucle(bilan);
                    });
                }, function () { bilan.etat = 'hors_ligne'; return bilan; });
            });
        }

        function run() {
            if (enCours) { return enCours; }
            var bilan = { etat: 'termine', envoyees: 0, doublons: 0, erreurs: 0, restantes: 0, details: [] };
            enCours = options.queue.aEnvoyer(1).then(function (premier) {
                if (premier.length === 0) { bilan.etat = 'rien'; return bilan; }
                return boucle(bilan);
            }).then(function (b) {
                return options.queue.compter().then(function (c) { b.restantes = c.en_attente; return b; });
            }).then(function (b) { enCours = null; return b; }, function (e) { enCours = null; throw e; });
            return enCours;
        }

        return { run: run, estEnCours: function () { return enCours !== null; } };
    }

    return { creer: creer };
}));
