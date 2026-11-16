/* Service Worker de la caisse (portée /admin/caisse/). Servi par PosController::serviceWorker(), qui insère la version, la liste des fichiers de la coque et l'adresse de la page de repli.
   - Coque de l'application (JS, CSS, polices, icônes) : mise en cache à l'installation, servie d'abord depuis le cache.
   - Écran de caisse : réseau d'abord, copie en cache en secours (aucune donnée de vente n'y figure).
   - Miniatures produits : copie en cache réutilisée hors ligne.
   - Les appels d'API ne passent JAMAIS par le cache : le catalogue et la file de ventes vivent dans IndexedDB, que ce script ne touche pas
     (mettre à jour le Service Worker ne peut donc pas casser la file existante).
   - Versionnement : un nouveau déploiement change la version ; l'ancien cache est supprimé à l'activation. */
'use strict';

var VERSION = '__VERSION__';
var CACHE_COQUE = 'caisse-coque-' + VERSION;
var CACHE_PAGES = 'caisse-pages-' + VERSION;
var CACHE_IMAGES = 'caisse-images';
var COQUE = __COQUE__;
var REPLI = __REPLI__;

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_COQUE).then(function (cache) {
            return Promise.all(COQUE.concat([REPLI]).map(function (url) {
                return fetch(url, { cache: 'reload', credentials: 'same-origin' }).then(function (r) { if (r.ok) { return cache.put(url, r); } });
            }));
        }).then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (noms) {
            return Promise.all(noms.filter(function (n) { return /^caisse-(coque|pages)-/.test(n) && n !== CACHE_COQUE && n !== CACHE_PAGES; }).map(function (n) { return caches.delete(n); }));
        }).then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('message', function (event) {
    var d = event.data || {};
    if (d.type === 'PURGER') {
        // Déconnexion : on efface toutes les copies locales (pages et images). La coque ne contient aucune donnée personnelle.
        event.waitUntil(caches.keys().then(function (noms) { return Promise.all(noms.filter(function (n) { return n.indexOf('caisse-') === 0; }).map(function (n) { return caches.delete(n); })); }));
    }
    if (d.type === 'VERSION' && event.ports[0]) { event.ports[0].postMessage({ version: VERSION }); }
});

// Background Sync : réveille la page ouverte pour envoyer la file dès le retour du réseau (la file reste dans IndexedDB, côté page).
self.addEventListener('sync', function (event) {
    if (event.tag === 'caisse-ventes') {
        event.waitUntil(self.clients.matchAll({ type: 'window' }).then(function (clients) { clients.forEach(function (c) { c.postMessage({ type: 'SYNC' }); }); }));
    }
});

function memeOrigine(url) { return url.origin === self.location.origin; }

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') { return; }
    var url = new URL(req.url);
    if (!memeOrigine(url)) { return; }
    if (url.pathname.indexOf('/admin/caisse/api/') === 0 || url.pathname === '/admin/caisse/sw.js') { return; } // jamais en cache

    // Page de l'écran de caisse : réseau d'abord, copie en secours.
    if (req.mode === 'navigate' && url.pathname.indexOf('/admin/caisse/') === 0) {
        event.respondWith(
            fetch(req).then(function (r) {
                if (r.ok && url.pathname === '/admin/caisse/pos') { var copie = r.clone(); caches.open(CACHE_PAGES).then(function (c) { c.put('/admin/caisse/pos', copie); }); }
                return r;
            }).catch(function () {
                return caches.match('/admin/caisse/pos').then(function (p) { return (url.pathname === '/admin/caisse/pos' && p) || caches.match(REPLI); });
            })
        );
        return;
    }

    // Miniatures produits : copie en cache d'abord, rafraîchie en arrière-plan.
    if (url.pathname.indexOf('/media/') === 0 || /\.(png|jpe?g|webp|svg)$/i.test(url.pathname)) {
        event.respondWith(
            caches.open(CACHE_IMAGES).then(function (cache) {
                return cache.match(req).then(function (trouve) {
                    var reseau = fetch(req).then(function (r) { if (r.ok) { cache.put(req, r.clone()); } return r; }).catch(function () { return trouve; });
                    return trouve || reseau;
                });
            })
        );
        return;
    }

    // Coque : cache d'abord.
    event.respondWith(caches.match(req, { ignoreSearch: false }).then(function (trouve) { return trouve || fetch(req); }));
});
