/* Stockage local de la caisse : IndexedDB dans le navigateur, mémoire pour les tests (Node). Même interface asynchrone :
   get(magasin, cle), put(magasin, cle, valeur), remove(magasin, cle), all(magasin) -> [{cle, valeur}], clear(magasin?), count(magasin).
   Magasins : kv (réglages, jetons, compteurs), catalogue, clients, file (ventes à synchroniser), attente (paniers suspendus). */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) { module.exports = factory(); } else { root.CaisseStore = factory(); }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var MAGASINS = ['kv', 'catalogue', 'clients', 'file', 'attente'];

    function memoire() {
        var data = {};
        MAGASINS.forEach(function (m) { data[m] = new Map(); });
        function copie(v) { return v === undefined ? undefined : JSON.parse(JSON.stringify(v)); }
        return {
            get: function (m, k) { return Promise.resolve(copie(data[m].get(k))); },
            put: function (m, k, v) { data[m].set(k, copie(v)); return Promise.resolve(); },
            remove: function (m, k) { data[m].delete(k); return Promise.resolve(); },
            all: function (m) { return Promise.resolve(Array.from(data[m].entries()).map(function (e) { return { cle: e[0], valeur: copie(e[1]) }; })); },
            count: function (m) { return Promise.resolve(data[m].size); },
            clear: function (m) { (m ? [m] : MAGASINS).forEach(function (x) { data[x].clear(); }); return Promise.resolve(); }
        };
    }

    function indexedDb(nom, idb) {
        var factory = idb || (typeof indexedDB !== 'undefined' ? indexedDB : null);
        if (!factory) { return null; }
        var ouverture = null;
        function db() {
            if (!ouverture) {
                ouverture = new Promise(function (resolve, reject) {
                    var req = factory.open(nom, 1);
                    req.onupgradeneeded = function () { MAGASINS.forEach(function (m) { if (!req.result.objectStoreNames.contains(m)) { req.result.createObjectStore(m); } }); };
                    req.onsuccess = function () { resolve(req.result); };
                    req.onerror = function () { reject(req.error); };
                });
            }
            return ouverture;
        }
        function tx(m, mode, fn) {
            return db().then(function (d) {
                return new Promise(function (resolve, reject) {
                    var t = d.transaction(m, mode);
                    var res;
                    var r = fn(t.objectStore(m));
                    if (r && 'onsuccess' in r) { r.onsuccess = function () { res = r.result; }; }
                    t.oncomplete = function () { resolve(res); };
                    t.onerror = t.onabort = function () { reject(t.error); };
                });
            });
        }
        return {
            get: function (m, k) { return tx(m, 'readonly', function (s) { return s.get(k); }); },
            put: function (m, k, v) { return tx(m, 'readwrite', function (s) { return s.put(v, k); }); },
            remove: function (m, k) { return tx(m, 'readwrite', function (s) { return s.delete(k); }); },
            count: function (m) { return tx(m, 'readonly', function (s) { return s.count(); }); },
            all: function (m) {
                return db().then(function (d) {
                    return new Promise(function (resolve, reject) {
                        var sortie = [];
                        var t = d.transaction(m, 'readonly');
                        var req = t.objectStore(m).openCursor();
                        req.onsuccess = function () { var c = req.result; if (c) { sortie.push({ cle: c.key, valeur: c.value }); c.continue(); } };
                        t.oncomplete = function () { resolve(sortie); };
                        t.onerror = t.onabort = function () { reject(t.error); };
                    });
                });
            },
            clear: function (m) {
                return db().then(function (d) {
                    return new Promise(function (resolve, reject) {
                        var noms = m ? [m] : MAGASINS;
                        var t = d.transaction(noms, 'readwrite');
                        noms.forEach(function (n) { t.objectStore(n).clear(); });
                        t.oncomplete = function () { resolve(); };
                        t.onerror = t.onabort = function () { reject(t.error); };
                    });
                });
            }
        };
    }

    return { memoire: memoire, indexedDb: indexedDb, MAGASINS: MAGASINS };
}));
