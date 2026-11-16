'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const Store = require('../../public/backend/js/caisse/store.js');
const Catalogue = require('../../public/backend/js/caisse/catalogue.js');
const Ticket = require('../../public/backend/js/caisse/ticket.js');

const P = [
    { id: 1, nom: 'Trophée en acrylique', prix: 15000, reference: 'TRO-01', categorie: 'Trophées', suivi: true, stock: 4 },
    { id: 2, nom: 'Plaque gravée', prix: 5000, reference: null, categorie: 'Plaques', suivi: false, stock: null },
    { id: 12, nom: 'Porte-clés', prix: 1500, reference: 'PC-12', categorie: 'Porte-clés', suivi: false, stock: null },
];

function serveur() {
    const s = { etag: '"v1"', appels: [], produits: P.slice(), complet: true, ids: null };
    s.fetch = async (url, o) => {
        s.appels.push({ url, etag: o.headers['If-None-Match'] || null });
        if (url.includes('/catalogue')) {
            if (o.headers['If-None-Match'] === s.etag) { return { status: 304, ok: false, headers: { get: () => null }, json: async () => ({}) }; }
            return { status: 200, ok: true, headers: { get: (k) => (k === 'ETag' ? s.etag : null) }, json: async () => ({ complet: s.complet, etag: s.etag, genere_le: '2026-11-23T10:00:00+00:00', ids: s.ids || s.produits.map((p) => p.id), produits: s.produits }) };
        }
        if (url.includes('/clients')) { return { status: 200, ok: true, headers: { get: () => null }, json: async () => ({ clients: [{ id: 1, nom: 'Awa Dossou', telephone: '+22997000001' }, { id: 2, nom: 'Koffi', telephone: '+22961000002' }] }) }; }
        return { status: 404, ok: false, headers: { get: () => null }, json: async () => ({}) };
    };
    return s;
}

const monter = (s) => Catalogue.creer({ store: Store.memoire(), fetch: (u, o) => s.fetch(u, o), urls: { catalogue: '/api/catalogue', parametres: '/api/parametres', clients: '/api/clients' }, pointVenteId: () => 1 });

test('catalogue : première synchro puis 304 avec If-None-Match, sans retélécharger', async () => {
    const s = serveur();
    const c = monter(s);
    assert.equal((await c.rafraichir()).etat, 'mis_a_jour');
    assert.equal(c.tous().length, 3);
    assert.equal((await c.rafraichir()).etat, 'a_jour');
    assert.equal(s.appels[1].etag, '"v1"');
    assert.ok(s.appels[1].url.includes('updated_since'));
});

test('catalogue : différentiel, produit retiré du serveur supprimé localement, réseau coupé = copie intacte', async () => {
    const s = serveur();
    const c = monter(s);
    await c.rafraichir();
    s.etag = '"v2"'; s.complet = false; s.produits = [{ ...P[1], prix: 5500 }]; s.ids = [1, 2];     // produit 12 retiré, produit 2 modifié
    await c.rafraichir();
    assert.deepEqual(c.tous().map((p) => p.id).sort((a, b) => a - b), [1, 2]);
    assert.equal(c.produit(2).prix, 5500);
    const hors = Catalogue.creer({ store: Store.memoire(), fetch: async () => { throw new TypeError('offline'); }, urls: { catalogue: '/c', parametres: '/p', clients: '/k' } });
    assert.equal((await hors.rafraichir()).etat, 'erreur');
    assert.equal(c.tous().length, 2);
});

test('recherche : insensible aux accents et à la casse, mots dans le désordre, scan par référence exacte', async () => {
    const c = monter(serveur());
    await c.rafraichir();
    assert.deepEqual(c.rechercher('trophee').map((p) => p.id), [1]);
    assert.deepEqual(c.rechercher('ACRYLIQUE troph').map((p) => p.id), [1]);
    assert.deepEqual(c.rechercher('pc-12').map((p) => p.id), [12]);
    assert.equal(c.parCode('TRO-01').id, 1);
    assert.equal(c.parCode('2').id, 2);                         // n° de produit exact
    assert.equal(c.parCode('inconnu'), null);
    assert.deepEqual(c.rechercher('', 'Plaques').map((p) => p.id), [2]);
    assert.deepEqual(c.categories(), ['Plaques', 'Porte-clés', 'Trophées']);
});

test('clients : recherche par nom (sans accent) ou par fin de numéro', async () => {
    const c = monter(serveur());
    await c.rafraichirClients();
    assert.deepEqual(c.rechercherClients('awa').map((x) => x.id), [1]);
    assert.deepEqual(c.rechercherClients('97 000').map((x) => x.id), [1]);
    assert.deepEqual(c.rechercherClients('61000002').map((x) => x.id), [2]);
    assert.equal(c.rechercherClients('zzz').length, 0);
});

test('ticket provisoire : mention HORS LIGNE, n° LOC, non fiscal, échappement HTML', () => {
    const html = Ticket.Ticket.html({
        numero_provisoire: 'LOC-0042', vendu_le: '2026-11-23T10:00:00Z', caissier: 'Caissier <b>', client: '',
        lignes: [{ designation: 'Plaque "<script>alert(1)</script>"', quantite: '2', prix_unitaire: 5000, remise: '0', total_ht: 10000 }],
        totaux: { sousTotal: 10000, remiseGlobale: 0, remiseTotale: 0, totalHt: 10000, totalTva: 1800, totalTtc: 11800 },
        paiements: [{ libelle: 'Espèces', montant: 11800, reference: '' }], rendu: 200, recu: 12000,
    }, { societe: { nom: 'ADJIA Company', ifu: '123' }, tva: { active: true }, ticket: { format: '58', remerciement: 'Merci !' }, provisoire: true });
    assert.ok(html.includes('HORS LIGNE'));
    assert.ok(html.includes('LOC-0042'));
    assert.ok(html.includes('Ticket de caisse — non fiscal'));
    assert.ok(html.includes('size:58mm auto'));
    assert.ok(html.includes('tk--58'));
    assert.ok(!html.includes('<script>alert'));
    assert.ok(html.includes('11 800 FCFA'));
    assert.ok(html.includes('Rendu'));
});
