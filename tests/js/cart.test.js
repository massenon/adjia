'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const Cart = require('../../public/backend/js/caisse/cart.js');

const TVA = { active: true, taux: '18' };
const produit = (id, nom, prix) => ({ id, nom, prix, suivi: false });

test('scaled et texte : conversions décimales exactes, demi supérieur', () => {
    assert.equal(Cart.scaled('12,5', 3), 12500n);
    assert.equal(Cart.scaled('0.0005', 3), 1n);      // 0,0005 arrondi au demi supérieur
    assert.equal(Cart.scaled('-2.5', 0), -3n);
    assert.equal(Cart.texte(12500n, 3), '12.5');
    assert.equal(Cart.texte(0n, 3), '0');
    assert.throws(() => Cart.scaled('abc', 2));
});

test('totaux : mêmes résultats que le serveur (remise de ligne, remise globale, TVA 18 %)', () => {
    // Même scénario que SessionEtVenteTest::test_remise_par_ligne_et_globale : 2 x 10 000 - 10 % - 1 000 globale = 17 000 HT, TTC 20 060.
    let p = Cart.ajouterProduit(Cart.nouveau(), produit(1, 'Plaque', 10000), '2');
    p = Cart.modifierLigne(p, p.lignes[0].cle, { remise: '10' });
    p.remiseGlobale = { type: 'montant', valeur: '1000' };
    const t = Cart.totaux(p, TVA);
    assert.deepEqual([t.sousTotal, t.remiseTotale, t.totalHt, t.totalTva, t.totalTtc], [20000, 3000, 17000, 3060, 20060]);
});

test('totaux : remise globale en pourcentage et arrondi au franc', () => {
    const p = Cart.ajouterProduit(Cart.nouveau(), produit(1, 'Plaque', 10000), '2');
    p.remiseGlobale = { type: 'pct', valeur: '10' };
    assert.equal(Cart.totaux(p, TVA).totalTtc, 21240);                  // 18 000 HT + 3 240
    let q = Cart.ajouterLibre(Cart.nouveau(), 'Service', 25, '0.5');    // 12,5 arrondi à 13
    assert.equal(Cart.totaux(q, { active: false, taux: '0' }).totalTtc, 13);
    q = Cart.ajouterLibre(Cart.nouveau(), 'Service', 100, '1');
    q = Cart.modifierLigne(q, q.lignes[0].cle, { remise: '33.33' });
    assert.equal(Cart.totaux(q, { active: false }).totalHt, 67);
});

test('totaux : sans TVA, aucune ligne TVA et jamais de nombre à virgule', () => {
    const p = Cart.ajouterLibre(Cart.nouveau(), 'Main-d’œuvre', 4000, '1.5');
    const t = Cart.totaux(p, { active: false, taux: '18' });
    assert.deepEqual([t.totalHt, t.totalTva, t.totalTtc], [6000, 0, 6000]);
    for (const v of [t.totalHt, t.totalTva, t.totalTtc, t.sousTotal, t.remiseTotale]) { assert.ok(Number.isInteger(v)); }
});

test('totaux : quantités ou remises invalides refusées, remise globale >= total refusée', () => {
    const p = Cart.ajouterLibre(Cart.nouveau(), 'X', 100, '0');
    assert.throws(() => Cart.totaux(p, TVA));
    const q = Cart.ajouterLibre(Cart.nouveau(), 'X', 100, '1');
    q.remiseGlobale = { type: 'montant', valeur: '100' };
    assert.throws(() => Cart.totaux(q, TVA));
});

test('panier : même produit regroupé, quantité décimale, retrait de ligne', () => {
    let p = Cart.ajouterProduit(Cart.nouveau(), produit(1, 'Plaque', 5000));
    p = Cart.ajouterProduit(p, produit(1, 'Plaque', 5000));
    p = Cart.ajouterProduit(p, produit(2, 'Trophée', 20000));
    assert.equal(p.lignes.length, 2);
    assert.equal(p.lignes[0].quantite, '2');
    assert.equal(Cart.retirerLigne(p, p.lignes[0].cle).lignes.length, 1);
});

test('règlement : espèces avec rendu, paiement mixte, modes sans rendu exacts', () => {
    let r = Cart.reglement(11800, [{ mode: 'especes', montant: 15000 }]);
    assert.deepEqual([r.complet, r.rendu, r.manque], [true, 3200, 0]);
    r = Cart.reglement(11800, [{ mode: 'mobile_money', montant: 6000 }, { mode: 'especes', montant: 6000 }]);
    assert.deepEqual([r.complet, r.rendu, r.restant], [true, 200, 5800]);
    r = Cart.reglement(11800, [{ mode: 'especes', montant: 5000 }]);
    assert.deepEqual([r.complet, r.manque], [false, 6800]);
    r = Cart.reglement(11800, [{ mode: 'virement', montant: 20000 }]);
    assert.equal(r.depasse, true);
    assert.equal(r.complet, false);
    r = Cart.reglement(11800, [{ mode: 'carte', montant: 11800 }, { mode: 'especes', montant: 500 }]);
    assert.equal(r.complet, false);                                      // espèces inutiles : la vente est déjà payée
});

test('charge : structure envoyée au serveur (client existant, nouveau client, ligne libre)', () => {
    let p = Cart.ajouterProduit(Cart.nouveau(), produit(7, 'Plaque', 5000));
    p = Cart.ajouterLibre(p, 'Pose', 2000, '1');
    p.client = { nom: 'Awa', telephone: '+229 01' };
    const c = Cart.charge(p, { uuid: 'u', pointVenteId: 1, sessionId: 3, horsLigne: true, venduLe: '2026-11-23T10:00:00Z', paiements: [{ mode: 'especes', montant: 9000 }] });
    assert.equal(c.lignes[0].produit_id, 7);
    assert.equal(c.lignes[1].produit_id, null);
    assert.deepEqual(c.client, { nom: 'Awa', telephone: '+229 01' });
    assert.equal(c.hors_ligne, true);
    p.client = { id: 4, nom: 'Awa' };
    assert.deepEqual(Cart.charge(p, { uuid: 'u', pointVenteId: 1, paiements: [] }).client, { id: 4 });
});

test('uuid v4 et formatage des montants', () => {
    assert.match(Cart.uuid(), /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
    assert.match(Cart.uuid({ getRandomValues: (b) => { b.fill(7); return b; } }), /^[0-9a-f-]{36}$/);
    assert.notEqual(Cart.uuid(), Cart.uuid());
    assert.equal(Cart.formater(1250000), '1 250 000');
    assert.equal(Cart.formater(-300), '-300');
});
