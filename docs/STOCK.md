# Stock et achats

Modules de l'administration (menu **Achats & stock**) : suivi des matières premières, consommables, fournitures et produits finis ; fournisseurs et prix d'achat ; bons de commande ; inventaires ; nomenclatures et ordres de fabrication ; alertes de stock bas. Tous les montants sont en FCFA entiers, les quantités ont 3 décimales au plus.

## Les types d'articles

- **Matière première** : acrylique, bois / MDF, LED, vinyle, résine, métaux…
- **Consommable** : colle, vis, abrasifs…
- **Produit fini** : ce que l'atelier fabrique (peut avoir une nomenclature).
- **Fourniture** : le reste (emballages, outillage…).

Chaque article a une **référence unique**, une catégorie, une **unité de stock** (dans laquelle on compte) et, si besoin, une **unité d'achat** avec un **coefficient** : un rouleau de LED de 5 mètres s'achète en rouleaux (unité d'achat) mais se compte en mètres (unité de stock, coefficient 5). Les prix des fournisseurs sont par unité d'achat ; le stock et le coût moyen sont par unité de stock.

## Le journal des mouvements

Tout changement de stock est une ligne du **journal** : entrée (achat, réception), sortie (fabrication, vente), perte ou casse, retour, transfert entre emplacements, ajustement d'inventaire. Le journal **ne se modifie jamais** et ne se supprime jamais : pour corriger une erreur, on enregistre le mouvement inverse avec un motif. Le stock d'un emplacement **ne peut pas devenir négatif** (réglable, déconseillé). Le stock total est la somme des emplacements (atelier, magasin…).

## Coût moyen pondéré (CMP)

À chaque entrée valorisée, le coût moyen est recalculé : (quantité en stock × coût moyen + quantité reçue × coût d'achat) ÷ nouvelle quantité, arrondi au franc. Les sorties sont valorisées au coût moyen du moment sans le modifier. La **valeur du stock** du tableau de bord est la somme quantité × coût moyen.

## Fournisseurs et prix d'achat

Une fiche par fournisseur (contact, WhatsApp, e-mail, adresse, IFU / RCCM facultatifs, conditions de paiement, délai moyen). Pour chaque article, plusieurs fournisseurs peuvent avoir **leur propre prix** (référence fournisseur, quantité minimale, délai, date de validité). Un fournisseur peut être marqué **préféré**. Chaque changement de prix est conservé dans l'**historique**. Un prix dont la validité est dépassée n'est plus proposé pour les commandes et déclenche une alerte.

## Bons de commande

1. **Brouillon** : modifiable, sans numéro ; le prix de chaque article se pré-remplit avec celui du fournisseur choisi.
2. **Émettre** : le bon reçoit son numéro définitif `BC-AAAA-0001` (sans trou, comme les factures) et n'est plus modifiable. Il peut être **envoyé par e-mail** (PDF joint), téléchargé en PDF ou envoyé par un lien **WhatsApp** pré-rempli.
3. **Réceptionner** (même partiellement) : saisir les quantités arrivées et l'emplacement. Chaque ligne crée une entrée de stock au prix du bon, met à jour le coût moyen et le dernier prix d'achat. Le bon passe en « Reçu partiellement » puis « Reçu ». Un second envoi du même formulaire est ignoré.
4. **Annuler** : possible tant que rien n'a été reçu.

Un bon dont la date de livraison prévue est dépassée sans réception complète est signalé **en retard**.

## Inventaire

Ouvrir une session pour un emplacement : les quantités théoriques sont affichées. Saisir les quantités comptées (un article laissé vide est ignoré), indiquer un motif pour chaque écart, **enregistrer** puis **valider** : un mouvement d'ajustement est créé pour chaque écart. Une session validée n'est plus modifiable.

## Nomenclatures et ordres de fabrication

Une **nomenclature** liste, pour **une unité** d'un produit fini, les matières nécessaires et leur **perte en %** (0,25 avec 10 % de perte consomme 0,275). Le coût de revient estimé est affiché. Un **ordre de fabrication** (pour un produit, éventuellement lié à une commande de la boutique ou à un devis) reste brouillon jusqu'à sa **validation** : il reçoit alors son numéro `OF-AAAA-0001`, les matières sortent du stock (tout ou rien : s'il en manque, rien n'est consommé) et, si le produit fini est suivi en stock, il entre au coût de revient. Un ordre validé ne s'annule pas : corriger par des mouvements.

## Alertes et réapprovisionnement

- Un article est **à commander** sous son point de commande, en **stock bas** sous son seuil minimum, en **rupture** à zéro. Un article sans seuil ni point de commande n'est jamais signalé. Un seuil propre à un emplacement peut aussi être défini sur la fiche article.
- **Pastilles** rouges dans le menu, bandeau sur le tableau de bord principal, tableau de bord Stock.
- Page **À réapprovisionner** : quantité suggérée = quantité cible − stock − déjà en commande (brouillons compris), convertie en unité d'achat, avec le prix du fournisseur préféré (à défaut le moins cher, validité respectée). Le bouton « Créer le bon de commande » crée **un brouillon par fournisseur**.
- **E-mail récapitulatif** (stock bas, prix à renégocier, bons en retard) envoyé chaque matin par la commande `stock:alertes`, **au plus une fois par jour et par alerte** tant que la situation ne change pas. L'adresse destinataire se règle dans **Réglages du stock** ; sans adresse, rien n'est envoyé.

## Ventes de la boutique

Par défaut **aucun produit n'est suivi** : les produits fabriqués sur commande gardent leur stock fictif de 999 et le comportement de la boutique est inchangé. Pour suivre un produit fini : créer un article de type produit fini, le lier au produit du catalogue et cocher « Suivre le stock des ventes ». Chaque ligne de commande sort alors du stock par le journal (une seule fois par ligne) ; une commande annulée ou retournée remet le stock. Un stock insuffisant n'empêche jamais une commande : l'incident est consigné dans les journaux.

## Import et export CSV

Articles > **Importer** : télécharger le modèle, le remplir (séparateur « ; », UTF-8), l'envoyer. Chaque ligne est vérifiée ; les lignes valides sont enregistrées, les autres listées avec leur numéro. La référence sert de clé (mise à jour si elle existe). Le stock initial se saisit par un mouvement ou un inventaire. L'**export** respecte les filtres, avec BOM UTF-8 pour Excel, et neutralise les cellules commençant par `=`, `+`, `-`, `@`.

## Droits d'accès

Permissions `stock-dashboard`, `-list`, `-create`, `-edit`, `-delete`, `-movement`, `-inventory`, `-bom`, `-manufacturing`, `-import`, `-export`, `-settings` et `achats-list`, `-create`, `-edit`, `-delete`, `-send`, `-receive`, `-reorder`, attribuées au rôle Super Admin par le seeder. Chaque route vérifie la permission, et des règles d'état s'y ajoutent (un bon émis n'est plus modifiable).

## Mise en production

1. `php artisan migrate`
2. `php artisan db:seed --class=StockPermissionsSeeder` puis `php artisan db:seed --class=StockDefaultsSeeder` (permissions ; unités et emplacements atelier / magasin, sans donnée fictive ; relançables sans risque).
3. Renseigner l'e-mail des alertes dans Réglages du stock ; saisir catégories, articles (ou import CSV), fournisseurs, prix, puis le stock initial par inventaire.
4. Le cron `* * * * * php artisan schedule:run` doit tourner (voir docs/EMAILS.md) : la commande `stock:alertes` est planifiée chaque jour à 7 h 30.
5. Extension PHP `bcmath` requise. Ne **jamais** lancer `StockDemoSeeder` en production (il refuse de tourner hors local et test).
6. Tests : `php artisan test --filter=Stock`.

## Limites connues

- Le coût moyen est arrondi au franc par unité de stock : imprécis pour des articles à quelques francs l'unité.
- Pas de lots ni de numéros de série, pas de réservation de stock pour les commandes en cours.
- Une réception ne peut pas dépasser la quantité commandée ; un bon partiellement reçu ne se clôture pas (le reliquat reste attendu).
- Le journal est protégé par l'application, pas par des déclencheurs MySQL.
- Les bons de commande n'ont pas de TVA : les prix sont ceux saisis.
