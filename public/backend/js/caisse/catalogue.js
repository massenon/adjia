/* Catalogue, clients récents et paramètres de la caisse, copiés dans IndexedDB pour fonctionner sans Internet.
   Synchronisation par ETag (If-None-Match -> 304) et en différentiel (updated_since). Rien de sensible : catalogue public,
   clients = nom et téléphone seulement. */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) { module.exports = factory(); } else { root.CaisseCatalogue = factory(); }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    /** Minuscules sans accents : « Écran » et « ecran » se trouvent mutuellement. */
    function normaliser(texte) {
        return String(texte === null || texte === undefined ? '' : texte).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }

    /** options : { store, fetch, urls: { catalogue, parametres, clients }, pointVenteId?(), headers?() } */
    function creer(options) {
        var produits = [];
        var clients = [];

        function charger() {
            return Promise.all([options.store.all('catalogue'), options.store.all('clients')]).then(function (r) {
                produits = r[0].map(function (e) { return e.valeur; }).sort(function (a, b) { return a.nom.localeCompare(b.nom, 'fr'); });
                clients = r[1].map(function (e) { return e.valeur; });
                return { produits: produits.length, clients: clients.length };
            });
        }

        function get(url, etag) {
            var h = Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, options.headers ? options.headers() : {});
            if (etag) { h['If-None-Match'] = etag; }
            return options.fetch(url, { credentials: 'same-origin', headers: h });
        }

        function requete(base) {
            var pv = options.pointVenteId ? options.pointVenteId() : null;
            return base + (pv ? (base.indexOf('?') < 0 ? '?' : '&') + 'pv=' + encodeURIComponent(pv) : '');
        }

        /** Met à jour le catalogue. Renvoie { etat: 'a_jour' | 'mis_a_jour' | 'erreur', produits }. Un échec réseau laisse la copie locale intacte. */
        function rafraichir() {
            var pv = options.pointVenteId ? options.pointVenteId() : null;
            return Promise.all([options.store.get('kv', 'catalogue_etag'), options.store.get('kv', 'catalogue_maj'), options.store.get('kv', 'catalogue_pv')]).then(function (kv) {
                var etag = kv[2] === pv ? kv[0] : null;
                var depuis = kv[2] === pv ? kv[1] : null;
                var url = requete(options.urls.catalogue);
                if (depuis && etag) { url += (url.indexOf('?') < 0 ? '?' : '&') + 'updated_since=' + encodeURIComponent(depuis); }
                return get(url, etag).then(function (reponse) {
                    if (reponse.status === 304) { return { etat: 'a_jour', produits: produits.length }; }
                    if (!reponse.ok) { return { etat: 'erreur', statut: reponse.status, produits: produits.length }; }
                    return reponse.json().then(function (c) {
                        var ops = [];
                        var presents = new Set(c.ids || []);
                        if (c.complet) {
                            ops.push(options.store.clear('catalogue'));
                        } else {
                            produits.filter(function (p) { return !presents.has(p.id); }).forEach(function (p) { ops.push(options.store.remove('catalogue', p.id)); });
                        }
                        return Promise.all(ops).then(function () {
                            return Promise.all(c.produits.map(function (p) { return options.store.put('catalogue', p.id, p); }));
                        }).then(function () {
                            return Promise.all([
                                options.store.put('kv', 'catalogue_etag', reponse.headers.get('ETag') || c.etag),
                                options.store.put('kv', 'catalogue_maj', c.genere_le),
                                options.store.put('kv', 'catalogue_pv', pv)
                            ]);
                        }).then(charger).then(function () { return { etat: 'mis_a_jour', produits: produits.length }; });
                    });
                });
            }).catch(function () { return { etat: 'erreur', produits: produits.length }; });
        }

        function rafraichirClients() {
            return get(options.urls.clients, null).then(function (r) { return r.ok ? r.json() : null; }).then(function (c) {
                if (!c) { return { etat: 'erreur' }; }
                return options.store.clear('clients').then(function () {
                    return Promise.all(c.clients.map(function (x) { return options.store.put('clients', x.id, { id: x.id, nom: x.nom, telephone: x.telephone }); }));
                }).then(charger).then(function () { return { etat: 'mis_a_jour' }; });
            }).catch(function () { return { etat: 'erreur' }; });
        }

        /** Paramètres (société, TVA, modes, plafonds) : copie locale, ETag conservé. */
        function rafraichirParametres() {
            return options.store.get('kv', 'parametres_etag').then(function (etag) {
                return get(requete(options.urls.parametres), etag).then(function (r) {
                    if (r.status === 304) { return { etat: 'a_jour' }; }
                    if (!r.ok) { return { etat: 'erreur' }; }
                    return r.json().then(function (p) {
                        return Promise.all([options.store.put('kv', 'parametres', p), options.store.put('kv', 'parametres_etag', r.headers.get('ETag'))]).then(function () { return { etat: 'mis_a_jour' }; });
                    });
                });
            }).catch(function () { return { etat: 'erreur' }; });
        }

        function parametres() { return options.store.get('kv', 'parametres'); }

        /**
         * Recherche : nom (mots dans n'importe quel ordre), référence, numéro. Une référence exacte (scan code-barres) passe en premier.
         */
        function rechercher(terme, categorie) {
            var q = normaliser(terme);
            var liste = categorie ? produits.filter(function (p) { return p.categorie === categorie; }) : produits;
            if (q === '') { return liste; }
            var mots = q.split(/\s+/);
            var exact = [];
            var autres = [];
            liste.forEach(function (p) {
                var ref = normaliser(p.reference);
                if (ref && ref === q || String(p.id) === q) { exact.push(p); return; }
                var cible = normaliser(p.nom + ' ' + (p.reference || '') + ' ' + (p.categorie || ''));
                if (mots.every(function (m) { return cible.indexOf(m) >= 0; })) { autres.push(p); }
            });
            return exact.concat(autres);
        }

        /** Produit identifié sans ambiguïté par un code scanné (référence ou numéro exact), sinon null. */
        function parCode(code) {
            var q = normaliser(code);
            if (q === '') { return null; }
            var trouves = produits.filter(function (p) { return (p.reference && normaliser(p.reference) === q) || String(p.id) === q; });
            return trouves.length === 1 ? trouves[0] : null;
        }

        function categories() {
            var s = {};
            produits.forEach(function (p) { if (p.categorie) { s[p.categorie] = true; } });
            return Object.keys(s).sort(function (a, b) { return a.localeCompare(b, 'fr'); });
        }

        function rechercherClients(terme) {
            var q = normaliser(terme).replace(/\s+/g, ' ');
            var chiffres = q.replace(/\D+/g, '');
            if (q === '') { return clients.slice(0, 20); }
            return clients.filter(function (c) {
                return normaliser(c.nom).indexOf(q) >= 0 || (chiffres.length >= 3 && String(c.telephone || '').replace(/\D+/g, '').indexOf(chiffres) >= 0);
            }).slice(0, 20);
        }

        function produit(id) { return produits.find(function (p) { return p.id === id; }) || null; }

        return { charger: charger, rafraichir: rafraichir, rafraichirClients: rafraichirClients, rafraichirParametres: rafraichirParametres, parametres: parametres, rechercher: rechercher, parCode: parCode, categories: categories, rechercherClients: rechercherClients, produit: produit, normaliser: normaliser, tous: function () { return produits; } };
    }

    return { creer: creer, normaliser: normaliser };
}));
