'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const Store = require('../../public/backend/js/caisse/store.js');
const Queue = require('../../public/backend/js/caisse/queue.js');
const Sync = require('../../public/backend/js/caisse/sync.js');
const Cart = require('../../public/backend/js/caisse/cart.js');

let n = 0;
const vente = () => ({ uuid: Cart.uuid(), point_vente_id: 1, lignes: [{ produit_id: 1, quantite: '1', prix_unitaire: 1000, remise: '0' }], paiements: [{ mode: 'especes', montant: 1180 }], vendu_le: new Date(++n * 1000 + 1.7e12).toISOString() });
const reponse = (status, corps, ok = status >= 200 && status < 300) => ({ status, ok, json: async () => corps });

/** Faux serveur : idempotent par UUID, numérote les tickets, peut refuser des ventes, couper le réseau ou expirer la session. */
function faux() {
    const s = { vues: new Map(), appels: 0, hors: false, statut: null, refuser: new Set(), lots: [], tokenAcceptes: new Set(['T1']) };
    s.fetch = async (url, o) => {
        s.appels += 1;
        if (s.hors) { throw new TypeError('Failed to fetch'); }
        if (!s.tokenAcceptes.has(o.headers['X-CSRF-TOKEN'])) { return reponse(419, {}); }
        if (s.statut) { return reponse(s.statut, {}); }
        const ventes = JSON.parse(o.body).ventes;
        s.lots.push(ventes.length);
        const resultats = ventes.map((v) => {
            if (s.refuser.has(v.uuid)) { return { uuid: v.uuid, statut: 'erreur', erreur: 'Paiement insuffisant.', reessayer: false }; }
            if (s.vues.has(v.uuid)) { return { ...s.vues.get(v.uuid), statut: 'doublon' }; }
            const k = s.vues.size + 1;
            const r = { uuid: v.uuid, statut: 'ok', vente_id: k, ticket_numero: 'TK-2026-' + String(k).padStart(4, '0'), facture_numero: 'FAC-2026-' + String(k).padStart(4, '0') };
            s.vues.set(v.uuid, r);
            return r;
        });
        return reponse(200, { resultats });
    };
    return s;
}

function monter(serveur, store) {
    store = store || Store.memoire();
    const queue = Queue.creer(store);
    let jeton = 'T1';
    const sync = Sync.creer({ queue, fetch: (u, o) => serveur.fetch(u, o), url: '/sync', getToken: () => jeton, refreshToken: async () => { jeton = 'T2'; serveur.tokenAcceptes.add('T2'); } });
    return { store, queue, sync };
}

test('file : ajout durable, numéros provisoires LOC croissants, états et compteurs', async () => {
    const { queue } = monter(faux());
    const a = await queue.ajouter(vente());
    const b = await queue.ajouter(vente());
    assert.deepEqual([a.numero_provisoire, b.numero_provisoire], ['LOC-0001', 'LOC-0002']);
    assert.equal(a.etat, 'en_attente');
    assert.deepEqual(await queue.compter(), { en_attente: 2, envoyee: 0, erreur: 0 });
    assert.equal((await queue.lire(a.uuid)).payload.numero_provisoire, 'LOC-0001');
});

test('synchro : envoi, passage en « envoyée » avec les vrais numéros, rien de perdu', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    const e = await queue.ajouter(vente());
    const bilan = await sync.run();
    assert.equal(bilan.envoyees, 1);
    const apres = await queue.lire(e.uuid);
    assert.equal(apres.etat, 'envoyee');
    assert.equal(apres.resultat.ticket_numero, 'TK-2026-0001');
    assert.equal((await sync.run()).etat, 'rien');
});

test('idempotence côté client : rejouer le même UUID donne le même résultat, jamais de doublon', async () => {
    const serveur = faux();
    const a = monter(serveur);
    const e = await a.queue.ajouter(vente());
    await a.sync.run();
    const premier = (await a.queue.lire(e.uuid)).resultat.ticket_numero;

    // Coupure juste après l'envoi : l'appareil croit la vente non envoyée (état perdu) et la renvoie plusieurs fois.
    const b = monter(serveur);
    await b.store.put('file', e.uuid, { ...(await a.queue.lire(e.uuid)), etat: 'en_attente', resultat: null });
    const doublons = [];
    for (let i = 0; i < 3; i++) {
        doublons.push((await b.sync.run()).doublons);
        await b.store.put('file', e.uuid, { ...(await b.queue.lire(e.uuid)), etat: 'en_attente' });
    }
    assert.deepEqual(doublons, [1, 1, 1]);
    assert.equal(serveur.vues.size, 1);
    assert.equal((await b.queue.lire(e.uuid)).resultat.ticket_numero, premier);
});

test('hors ligne : les ventes restent en attente, reprise automatique au retour du réseau', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    const uuids = [];
    for (let i = 0; i < 3; i++) { uuids.push((await queue.ajouter(vente())).uuid); }
    serveur.hors = true;
    const bilan = await sync.run();
    assert.equal(bilan.etat, 'hors_ligne');
    assert.equal((await queue.compter()).en_attente, 3);
    serveur.hors = false;
    const reprise = await sync.run();
    assert.equal(reprise.envoyees, 3);
    assert.deepEqual(await queue.compter(), { en_attente: 0, envoyee: 3, erreur: 0 });
    assert.deepEqual([...serveur.vues.keys()].sort(), [...uuids].sort());
});

test('erreur isolée : une vente refusée n’empêche pas les autres et reste visible', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    const a = await queue.ajouter(vente());
    const mauvaise = await queue.ajouter(vente());
    const c = await queue.ajouter(vente());
    serveur.refuser.add(mauvaise.uuid);
    const bilan = await sync.run();
    assert.deepEqual([bilan.envoyees, bilan.erreurs], [2, 1]);
    assert.equal((await queue.lire(a.uuid)).etat, 'envoyee');
    assert.equal((await queue.lire(c.uuid)).etat, 'envoyee');
    const e = await queue.lire(mauvaise.uuid);
    assert.equal(e.etat, 'erreur');
    assert.match(e.erreur, /insuffisant/);
    // Après correction côté serveur, « Renvoyer » remet la vente en file puis elle part avec le même UUID.
    serveur.refuser.clear();
    await queue.reessayer(mauvaise.uuid);
    assert.equal((await sync.run()).envoyees, 1);
    assert.equal(serveur.vues.size, 3);
});

test('jeton CSRF périmé (419) : rafraîchi automatiquement, la file n’est pas touchée', async () => {
    const serveur = faux();
    serveur.tokenAcceptes = new Set(['T2']);
    const { queue, sync } = monter(serveur);
    await queue.ajouter(vente());
    const bilan = await sync.run();
    assert.equal(bilan.envoyees, 1);
    assert.equal(serveur.appels, 2);
});

test('session expirée (401) : la file est conservée intacte, ré-authentification demandée', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    await queue.ajouter(vente());
    await queue.ajouter(vente());
    serveur.statut = 401;
    const bilan = await sync.run();
    assert.equal(bilan.etat, 'session_expiree');
    assert.equal((await queue.compter()).en_attente, 2);
    serveur.statut = null;
    assert.equal((await sync.run()).envoyees, 2);
});

test('erreur serveur 5xx : ventes conservées, essais comptés', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    const e = await queue.ajouter(vente());
    serveur.statut = 503;
    assert.equal((await sync.run()).etat, 'erreur_serveur');
    const apres = await queue.lire(e.uuid);
    assert.equal(apres.etat, 'en_attente');
    assert.equal(apres.essais, 1);
});

test('un seul envoi à la fois : deux run() simultanés ne dupliquent rien', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    await queue.ajouter(vente());
    const [a, b] = await Promise.all([sync.run(), sync.run()]);
    assert.strictEqual(a, b);
    assert.equal(serveur.vues.size, 1);
    assert.equal(serveur.appels, 1);
});

test('lots : au plus 25 ventes par envoi, toutes envoyées', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    for (let i = 0; i < 60; i++) { await queue.ajouter(vente()); }
    const bilan = await sync.run();
    assert.equal(bilan.envoyees, 60);
    assert.deepEqual(serveur.lots, [25, 25, 10]);
});

test('vente absente du rapport du serveur : elle reste en attente (jamais perdue en silence)', async () => {
    const serveur = faux();
    const f = serveur.fetch;
    serveur.fetch = async (u, o) => { const r = await f(u, o); const j = await r.json(); j.resultats = j.resultats.slice(1); return reponse(200, j); };
    const { queue, sync } = monter(serveur);
    const a = await queue.ajouter(vente());
    await queue.ajouter(vente());
    const bilan = await sync.run();
    assert.equal((await queue.lire(a.uuid)).etat, 'en_attente');
    assert.equal(bilan.restantes, 1);
});

test('purge des ventes déjà envoyées : on garde les plus récentes pour la réimpression', async () => {
    const serveur = faux();
    const { queue, sync } = monter(serveur);
    for (let i = 0; i < 5; i++) { await queue.ajouter(vente()); }
    await sync.run();
    assert.equal(await queue.purgerEnvoyees(2), 3);
    assert.equal((await queue.compter()).envoyee, 2);
});
