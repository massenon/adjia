# Caisse (point de vente) en ligne et hors ligne

Module de l'administration (menu **Ventes > Caisse**). Il encaisse les ventes de l'atelier et de la boutique, imprime les tickets, et continue de fonctionner quand Internet tombe. Montants en FCFA, sans décimales. Un seul caissier à la fois par point de vente.

## Limite importante : facture pro forma, ticket non fiscal, pas d'e-MECeF

Le Bénin impose la facturation électronique normalisée (e-MECeF, DGI). **Ce module ne s'y connecte pas** (décision du client, voir docs/FACTURATION.md, section « Pro forma et facturation normalisée »). Chaque vente de caisse génère donc une **facture pro forma** (numéro `PRO-AAAA-0001`, créée émise puis acquittée), qui n'est **pas** une facture normalisée ni une pièce fiscale et ne remplace pas la facture normalisée exigée pour une vente réalisée : à confirmer avec votre comptable.

- Le **ticket thermique** conserve la mention « Ticket de caisse — non fiscal ».
- Le **reçu PDF** porte la mention des factures pro forma (modifiable dans Facturation > Paramètres) et « Acquittée : reçu de paiement, sans valeur fiscale ».
- Les champs facultatifs (numéro de facture normalisée, code MECeF, NIM, QR) existent mais ne sont jamais remplis ni inventés par le module ; masqués tant qu'ils sont vides, ils sont imprimés s'ils sont saisis.

## Ouvrir la caisse

Écran de caisse : `Caisse > Écran de caisse` (adresse `/admin/caisse/pos`, plein écran, tactile). Au premier affichage, la fenêtre « Ouverture de caisse » demande le point de vente (Atelier ou Boutique) et le **fond de caisse** (espèces déjà dans le tiroir). Une seule caisse peut être ouverte par point de vente, et un caissier ne peut en ouvrir qu'une. L'ouverture demande Internet.

## Vendre

- **Trouver un produit** : touchez sa vignette, tapez une partie du nom ou une référence, ou **scannez un code-barres** (le lecteur « clavier » écrit dans le champ de recherche puis valide : une référence ou un numéro exact ajoute directement le produit). Filtre par catégorie.
- **Ligne libre** : service, main-d'œuvre, travail sur devis (désignation, prix, quantité).
- **Quantité** : boutons + et −, ou saisie (décimales acceptées).
- **Remise** : par ligne ou sur tout le ticket (en % ou en FCFA sur le total HT). Elle exige la permission `caisse-remise` et respecte les plafonds fixés dans Paramètres (20 % par ligne et 10 % globale au départ). Le serveur refuse tout dépassement.
- **Client** : facultatif. Recherche par nom ou téléphone, ou création rapide (nom + téléphone, créé dans le CRM à la validation). Sans client : « comptoir ».
- **Mettre en attente** (F8) : suspend le ticket pour servir quelqu'un d'autre ; « Tickets en attente » le reprend. **Annuler** vide le panier avant paiement.
- **Payer** (F9) : espèces (avec **rendu de monnaie**), Mobile Money (opérateur MTN ou Moov + référence de transaction saisie, aucune intégration API), carte/TPE (référence), virement (référence), chèque (référence). Le **paiement mixte** s'obtient en ajoutant plusieurs paiements. Les modes autres que les espèces doivent être exacts.

À la validation, le serveur crée une **facture émise et payée** (numéro PRO sans trou, non modifiable ensuite), enregistre chaque paiement, fait sortir du **stock** les seuls articles suivis (les produits fabriqués sur commande restent non suivis), note une interaction dans la fiche du client, et attribue un numéro de **ticket TK-AAAA-NNNN**, distinct du numéro de facture pro forma. Un stock insuffisant **avertit sans bloquer** : la vente est encaissée, l'écart est signalé sur la vente et dans les journaux.

Les prix du catalogue sont traités comme **prix hors taxes** (même règle que la facture pro forma depuis une commande) ; la TVA des paramètres de Facturation s'y ajoute (désactivable). Hypothèse à valider avec votre comptable : vos prix affichés sont-ils TTC ?

### Raccourcis clavier

F2 recherche · F4 client · F6 remise · F8 mettre en attente · F9 payer · F10 synchroniser · Ctrl+L verrouiller · Entrée (recherche) ajoute le produit scanné · Échap ferme la fenêtre ou vide la recherche. La liste est aussi dans Menu > Raccourcis clavier.

## Travailler hors ligne

L'écran fonctionne sans Internet après une première ouverture en ligne : l'interface, le catalogue (avec les miniatures déjà vues), les clients récents (nom et téléphone seulement) et les paramètres sont conservés dans l'appareil.

- Le bandeau indique **EN LIGNE** ou **HORS LIGNE**, et la pastille de « Synchroniser » le nombre de ventes en attente.
- Une vente hors ligne est d'abord **enregistrée dans l'appareil** avec un identifiant unique, puis envoyée automatiquement au retour du réseau (et par le bouton Synchroniser ou F10). L'envoi est **idempotent** : renvoyer la même vente ne crée jamais un second ticket, une seconde facture ni un second paiement.
- Le ticket imprimé hors ligne est **provisoire** (« HORS LIGNE — n° provisoire LOC-0001 »). Les vrais numéros de ticket et de facture pro forma sont attribués à la synchronisation ; réimprimez ensuite depuis l'historique.
- Une vente refusée par le serveur (ex. : caisse fermée entre-temps, remise au-delà du plafond) **n'est jamais supprimée** : elle reste visible dans Menu > Ventes de cet appareil, avec le motif, et se renvoie après correction. On peut aussi l'exporter en JSON.
- La **clôture est bloquée** tant que des ventes de l'appareil ne sont pas synchronisées.
- **Session expirée** : une fenêtre de reconnexion apparaît sans quitter l'écran ; la file est conservée. Seul le propriétaire de la file peut se reconnecter.
- **Déconnexion** (Menu > Se déconnecter) : efface les données locales (catalogue, clients, file, caches). Si des ventes ne sont pas envoyées, une confirmation l'indique.
- **Verrouillage par code PIN** : chaque caissier définit son code (4 à 6 chiffres, stocké haché) dans Menu > Mon code PIN. L'écran se verrouille après le délai réglé (5 minutes au départ) ou par Ctrl+L. 5 essais erronés bloquent 5 minutes ; hors ligne, la vérification se fait sur une empreinte locale, limitée à 5 essais.

## Clôturer la caisse

Menu > Clôturer la caisse (permission `caisse-cloturer`, Internet requis). Comptez tout le tiroir et saisissez le montant. Le montant attendu n'est pas affiché avant la saisie. La clôture calcule : fond + espèces encaissées + dépôts − retraits − dépenses − retours remboursés en espèces = **espèces attendues**, puis l'**écart** (compté − attendu). Elle produit le **rapport Z** (numéro Z-AAAA-NNNN), figé : une session clôturée ne change plus jamais. Rapports : `Caisse > Sessions et rapports Z` (écran, PDF, CSV des ventes, export CSV des sessions ; les cellules commençant par `=`, `+`, `-` ou `@` sont neutralisées).

## Mouvements de caisse

Menu > Mouvement de caisse : dépôt, retrait ou dépense en espèces, avec **motif obligatoire**, n° de justificatif et pièce jointe facultative (JPG, PNG, PDF, 2 Mo, stockée hors du dossier public). Retraits et dépenses sont inscrits au journal d'audit. La liste est dans `Caisse > Mouvements de caisse`.

## Retours et annulations

Après coup, **uniquement par avoir** : `Caisse > Ventes`, ouvrir la vente, « Enregistrer un retour » (permission `caisse-retour`). Le motif est obligatoire. Le retour émet un avoir (Facturation), remet en stock les articles suivis, rembourse (mode au choix) et enregistre un mouvement de caisse **dans la caisse actuellement ouverte** : la session d'origine, même clôturée, n'est jamais modifiée. La remise globale est remboursée au prorata. Plusieurs retours partiels sont possibles jusqu'à épuisement.

## Impression et reçus

- **Ticket thermique 80 mm ou 58 mm** (format réglé par point de vente dans Paramètres) : raison sociale, adresse, téléphone, IFU, RCCM et logo (en noir et blanc) viennent des paramètres de Facturation ; lignes, totaux, modes de paiement, rendu, n° de ticket et de facture pro forma, remerciement, QR code facultatif vers la facture pro forma en ligne du client (lien signé, option dans Paramètres). L'impression passe par la boîte d'impression du navigateur : installez l'imprimante thermique dans Windows.
- **Impression silencieuse (sans boîte de dialogue)** : lancer Chrome avec l'option `--kiosk-printing`, par exemple `chrome.exe --kiosk-printing --app=https://votre-site/admin/caisse/pos`, et définir l'imprimante thermique comme imprimante par défaut. À réserver au poste de caisse.
- **Réimpression** depuis l'historique (« Réimprimer le ticket »), avec la mention **DUPLICATA**, tracée dans le journal d'audit.
- **Reçu PDF** A5 ou A4 (reçu court) et **facture PDF**, depuis la fiche de la vente.
- **WhatsApp** : saisir le numéro (ou reprendre celui du client) ; le lien `wa.me` s'ouvre avec le résumé de l'achat et le lien signé vers la facture pro forma.
- **E-mail** : reçu PDF joint et lien vers la facture pro forma, au style des autres e-mails du site.
- Évolutions possibles, non faites : impression ESC/POS brute et ouverture du tiroir-caisse.

## Droits d'accès

`caisse-voir` (historique, tickets, mouvements), `caisse-vendre` (écran de caisse, ouvrir, encaisser, mouvements, PIN), `caisse-remise`, `caisse-retour`, `caisse-cloturer`, `caisse-rapports` (tableau de bord, sessions, rapports Z, exports), `caisse-parametres`. Attribuées au rôle Super Admin par le seeder. Chaque route vérifie la permission ; la synchronisation est limitée à 30 requêtes par minute et par caissier.

## Tableau de bord

Ventes, chiffre d'affaires, panier moyen, retours, encaissé par mode, ventes par jour, produits les plus vendus, écarts de caisse. Tout est calculé à partir des ventes réelles. Les ventes en attente de synchronisation n'existent que sur l'appareil : le tableau de bord ne peut pas les compter, l'écran de caisse les affiche.

## Mise en production

1. HTTPS **obligatoire** : sans lui, le navigateur refuse le Service Worker (donc le hors ligne) et le chiffrement local du PIN. (`localhost` fonctionne pour les essais.)
2. `php artisan migrate`, puis `php artisan db:seed --class=CaissePermissionsSeeder` (permissions + points de vente Atelier et Boutique liés aux emplacements de stock du même nom ; sans risque de doublon). Les emplacements viennent de `StockDefaultsSeeder`.
3. Renseigner Paramètres de Facturation (raison sociale, IFU, RCCM, TVA, logo) puis Caisse > Paramètres (format de ticket, plafonds, textes).
4. Aucune tâche planifiée propre à la caisse ; le cron `schedule:run` reste celui des autres modules. Extension `bcmath` requise.
5. Premier lancement sur chaque poste : ouvrir l'écran de caisse en ligne une fois (installe le Service Worker et copie le catalogue), définir son code PIN.
6. Mise à jour du site : la version du cache change automatiquement quand un fichier de la caisse change ; la file de ventes (IndexedDB) n'est jamais touchée.
7. Tests : `php artisan test --filter=Caisse` et `npm run test:caisse` (calculs, file, idempotence, reprise, sans réseau).

## Architecture (pour les développeurs)

Services dans `app/Services/Caisse` : `PosSaleService` (validation d'une vente, une transaction), `ReturnService`, `CashSessionService`, `SyncService`, `ReceiptRenderer`, `CashReportService`, `PosCatalogFeed`, `PinService`, `CaisseSettings`, `CaisseCsvExporter`, `Audit`. Réutilisent `DocumentService`, `PaymentService`, `NumberingService`, `TotalsCalculator`, `InvoiceFactory` (Facturation), `SaleStockAdapter` (Stock, seul point de sortie/entrée de stock) et `InteractionService` (CRM). JavaScript testable dans `public/backend/js/caisse/` : `cart.js` (calculs en BigInt, même arrondi que le serveur), `store.js`, `queue.js`, `catalogue.js`, `sync.js`, `ticket.js`, `pos.js` (interface), `sw.js` (Service Worker). Le Service Worker est servi par `/admin/caisse/sw.js` (public, portée `/admin/caisse/`) ; les appels d'API ne sont jamais mis en cache.

## Limites connues

- Pas d'e-MECeF / DGI (voir plus haut), pas de FedaPay ni KKiaPay en caisse, pas d'ESC/POS ni de tiroir-caisse.
- Ouverture, clôture, mouvements et retours demandent Internet. Les ventes hors ligne et la mise en attente des tickets fonctionnent sans.
- Les paniers mis en attente restent dans l'appareil (non partagés entre postes).
- Hors ligne, si le prix du catalogue a changé entre-temps, le prix vu par le client est respecté et un avertissement est inscrit sur la vente.
- La remise globale « en FCFA » s'applique au total hors taxes.
- Le montant du remboursement d'un retour n'est pas écrit dans la facture pro forma (comme pour tout avoir), seulement dans le mouvement de caisse.
