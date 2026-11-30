# Comptabilité (plan SYSCOHADA révisé)

Module de l'administration (menu **Comptabilité**). Il tient les écritures en partie double, comptabilise automatiquement la facturation, les achats et la caisse, et produit des **états de gestion préliminaires**. Tous les montants sont des FCFA entiers, sans décimales.

## Limites légales : à lire d'abord

- Les états (bilan, compte de résultat, balance, TVA…) sont des **états de gestion préliminaires, à valider par un expert-comptable**. Cette mention figure sur chaque écran, chaque PDF et chaque export.
- Ce module **ne produit pas** les états financiers légaux SYSCOHADA (bilan, compte de résultat, TAFIRE, notes annexes), ni les déclarations fiscales : la « déclaration de TVA » est un calcul d'aide, pas un formulaire de la DGI.
- L'export « FEC-like » n'est **pas un fichier FEC réglementaire** : c'est un journal détaillé pour votre expert-comptable.
- Aucune conformité fiscale (DGI, e-MECeF) n'est vérifiée ici.
- **Écritures préliminaires, générées depuis des factures pro forma.** Les ventes comptabilisées automatiquement viennent des factures pro forma de la Facturation et de la Caisse. Une facture pro forma n'est **pas** une pièce comptable ni fiscale et ne remplace pas la facture normalisée (e-MECeF) exigée par la réglementation béninoise pour une vente réalisée. Les écritures de vente, de TVA, de règlement et d'avoir qui en découlent sont donc **préliminaires** : un bandeau « Générées depuis des factures pro forma » le rappelle dans la Comptabilité, et la mention figure sur les états exportés. La logique de comptabilisation n'a pas changé. Le client assume cette décision et doit la confirmer avec son comptable avant de s'appuyer sur ces écritures (déclarations, clôture).

## Le plan comptable

Le plan SYSCOHADA fourni (`database/data/syscohada_plan_comptable.csv`, 1 332 comptes, classes 1 à 9) est importé tel quel : libellés jamais modifiés ni tronqués. Chaque compte a une classe (1er chiffre), un parent (le plus long préfixe existant), un niveau, un type (général, **client** pour 411…, **fournisseur** pour 401…) et peut être lettrable (comptes 40 et 41). Les classes et comptes à 1 ou 2 chiffres sont des regroupements : on n'y passe pas d'écriture.

- Menu **Plan comptable** : une classe à la fois, filtre instantané, recherche par code ou libellé dans tout le plan.
- **Ajout de sous-compte** : toujours sous un compte existant (le code commence par celui du parent, 3 à 10 chiffres). Un compte importé ne se supprime pas, on le **désactive**.
- Comptes réellement présents dans le fichier et utilisés par le module : 4111 Clients, 4011 Fournisseurs, 701, 702, 705, 706, 4431 TVA facturée sur ventes, 4452 TVA récupérable sur achats, 4441 et 4449, 5711 Caisse, 521 Banques locales, 551 Monnaie électronique, 585 Virements de fonds, 321, 323, 331, 361 (stocks), 6588 et 7588, 131 (résultat bénéfice), 139 (résultat perte), 121 et 129 (report à nouveau), 130. **Absents du fichier** : 708 et 5511 (aucun compte spécifique « Mobile Money » : le défaut est 551, dont le libellé officiel est « Monnaie électronique - carte carburant », à faire confirmer ou à remplacer par un sous-compte).

## Journaux

VE ventes, AC achats, BQ banque, CA caisse, MM Mobile Money, OD opérations diverses, AN à-nouveaux. Chaque écriture validée reçoit un numéro `JOURNAL-ANNÉE-0001`, **sans trou**, par journal et par exercice (même mécanisme que la numérotation des factures pro forma).

## Écritures : brouillon, validée, extourne

- Un **brouillon** se modifie et se supprime. Il n'a pas de numéro et n'entre dans aucun état.
- Une écriture **validée** doit être équilibrée (total des débits = total des crédits), dans un exercice **ouvert** et une période **non verrouillée**. Elle est alors **immuable** : ni modification ni suppression, même par un développeur passant par l'application. On la corrige par une **extourne** (écriture inverse, une seule fois).
- Saisie manuelle (menu Écritures > Nouvelle écriture) : lignes dynamiques, équilibre affiché en direct, comptes de tiers avec choix du client ou du fournisseur. « Enregistrer et valider » n'est possible que si l'écriture est équilibrée ; la validation en masse se fait depuis la liste.
- Chaque action est inscrite dans le journal d'audit de l'écriture (qui, quoi, quand).

## Flux automatiques

À chaque événement, l'écriture est créée et validée sans intervention. **Une erreur de comptabilisation ne bloque jamais la facture pro forma, la vente ou la réception** : elle est journalisée et l'écriture reste en brouillon avec un message clair (compte manquant, exercice fermé, période verrouillée…).

| Événement | Écriture |
|---|---|
| Facture pro forma émise | Débit 4111 Clients (TTC, auxiliaire du client) ; crédit 701 / 702 / 706 (HT selon le produit) ; crédit 4431 TVA collectée |
| Paiement d'une facture pro forma | Débit caisse 5711 (espèces), Mobile Money 551, banque 521 (virement, carte, chèque) ; crédit 4111 |
| Avoir sur facture pro forma émis | Contre-passation de la vente |
| Réception d'un bon de commande | Débit stock (321, 331, 323, 361 selon l'article) au coût de réception ; débit 4452 si le bon porte une TVA ; crédit 4011 (auxiliaire du fournisseur). Une écriture par mouvement de stock |
| Dépôt / retrait de caisse | Caisse contre 585 Virements de fonds |
| Dépense de caisse | Brouillon sur 6588 : **choisir la vraie nature de la charge, puis valider** |
| Remboursement d'un retour | Débit 4111, crédit du compte du mode de remboursement |
| Clôture de caisse avec écart | Manquant : 6588 / 5711 ; excédent : 5711 / 7588 |
| Paiement supprimé | Écriture supprimée si brouillon, extournée si validée |

Compte de vente selon la ligne de facture pro forma : ligne libre = 706 services ; produit du catalogue ou article « produit fini » = 702 ; autre article de stock revendu = 701. Les taux de TVA viennent des documents (Facturation > Paramètres) : aucun taux n'est écrit dans le code. Les sorties de stock (consommation, vente) ne sont **pas** comptabilisées automatiquement : le stock comptable ne diminue pas tout seul. La clôture signale l'écart entre la valeur du module Stock et les comptes 31 à 38 ; une écriture de variation des stocks (603x) est à passer avec votre comptable.

**TVA sur achats** : le bon de commande a un champ facultatif « TVA sur achats (%) » ; vide, aucune TVA n'est récupérée.

## Paramètres (correspondance des comptes)

Menu Paramètres : compte utilisé pour chaque événement, mode de paiement ou type de produit, journaux (libellé, activation, ajout), nombre de chiffres du numéro. Un compte vide n'est jamais deviné (ex. mode de paiement « Autre » : brouillon avec message). Les valeurs par défaut sont des **hypothèses à faire valider par un expert-comptable**. Changer un compte ne modifie pas les écritures déjà générées.

## Dépenses et règlements fournisseurs

Menu Dépenses > **Nouvelle dépense** : date, libellé, compte de charge (classe 6), montant TTC, TVA déductible (taux proposé : celui de la facturation), mode de règlement (caisse, Mobile Money, virement, carte, chèque, ou « à payer plus tard » avec fournisseur), justificatif PDF/JPG/PNG (5 Mo). Le justificatif est rangé dans un **espace privé** ; il ne se télécharge que connecté et autorisé. **Régler un fournisseur** : débit 4011, crédit du compte de trésorerie.

## Lettrage, balance âgée, rapprochement

- **Lettrage** : on associe d'une même lettre (A, B… AA) une facture pro forma et ses règlements dont les montants s'annulent, pour un même compte et un même tiers. Sélection manuelle avec écart en direct, ou « Proposer des lettrages » (même montant, référence citée, plusieurs acomptes). Un lettrage se défait ; une écriture lettrée ne s'extourne qu'après délettrage. Le lettrage partiel n'existe pas.
- **Balance âgée** (clients, fournisseurs) : lignes non lettrées, règlements imputés sur les pièces les plus anciennes, tranches 0-30, 31-60, 61-90, plus de 90 jours **depuis la date de la pièce** (l'échéance n'est pas dans l'écriture).
- **Rapprochement bancaire simple** : créer un rapprochement (compte 52/55, date et solde du relevé), importer le relevé CSV (modèle téléchargeable : `Date;Libellé;Débit;Crédit;Référence`), pointer les lignes comptables (à la main ou automatiquement par montant), contrôler l'**écart** (solde du relevé − lignes pointées), valider quand il est nul.

## États et exports

Journal, grand livre (par compte, soldes cumulés), balance générale (mouvements et soldes, totaux équilibrés), balances auxiliaires clients et fournisseurs, balances âgées, compte de résultat et bilan **simplifiés par rubriques de 2 chiffres**, déclaration de TVA (collectée 443x − déductible 445x sur la période, crédit reporté des périodes précédentes de l'exercice, détail par pièce), livre de caisse et de banque. Tout est calculé côté serveur à partir des écritures **validées** uniquement. Exports **CSV** (en-têtes français, UTF-8 avec BOM, séparateur « ; », cellules `=`, `+`, `-`, `@` neutralisées) et **PDF** (pagination, totaux, mention préliminaire). Export du journal « FEC-like » (18 colonnes : JournalCode, JournalLib, EcritureNum, EcritureDate, CompteNum, CompteLib, CompAuxNum, CompAuxLib, PieceRef, PieceDate, EcritureLib, Debit, Credit, EcritureLet, DateLet, ValidDate, Montantdevise, Idevise ; dates AAAAMMJJ).

## Exercices, périodes et clôture

- **Un seul exercice ouvert à la fois** (garanti aussi par la base). Douze périodes mensuelles, verrouillables une à une (une période verrouillée refuse toute écriture).
- Sur une installation vierge, l'exercice de l'année civile s'ouvre tout seul à la première écriture. S'il n'y a pas d'exercice ouvert couvrant la date, l'écriture automatique attend en brouillon.
- **Clôture** (Exercices) : contrôles préalables (aucun brouillon, débits = crédits, comptes 131/139 présents, avertissement sur les stocks), écriture de détermination du résultat (classes 6, 7, 8 soldées au profit de **131 bénéfice** ou **139 perte**), verrouillage de toutes les périodes. Pas de retour en arrière.
- **Ouverture de l'exercice suivant** : les soldes des comptes de bilan (classes 1 à 5, par client et fournisseur) sont reportés au 1er jour dans le journal **AN**. Le résultat reste en 131/139 : son affectation (report à nouveau 121/129, réserves) est une décision de l'assemblée, à saisir en opération diverse.
- Avant le premier exercice de la comptabilité, saisissez vos soldes d'ouverture dans le journal AN.

## Droits d'accès

`compta-voir`, `compta-saisir`, `compta-valider` (validation, extourne), `compta-cloturer` (exercices, périodes), `compta-parametrer` (paramètres, plan), `compta-exporter`. Toutes attribuées à Super Admin par le seeder. Chaque route vérifie la permission ; l'état de l'écriture est contrôlé en plus (un brouillon se modifie, une écriture validée non).

## Mise en production

1. `php artisan migrate`
2. `php artisan db:seed --class=ComptaPermissionsSeeder`, `--class=ComptaPlanComptableSeeder`, `--class=ComptaDefaultsSeeder` (tous idempotents).
3. Ouvrir l'exercice (menu Exercices), saisir les soldes d'ouverture en journal AN si besoin, vérifier **Paramètres** avec votre expert-comptable.
4. `php artisan compta:generer` (ou `--depuis=2026-01-01`) rattrape les factures pro forma, avoirs, paiements, réceptions et mouvements de caisse existants. Idempotent : à relancer sans risque ; il retente aussi les brouillons une fois leur cause corrigée. Il est planifié chaque nuit à 02:30 (le cron `schedule:run` doit tourner, voir docs/EMAILS.md). `COMPTA_AUTO=false` suspend la comptabilisation en direct.
5. Tests : `php artisan test --filter=Compta`.

## Limites connues

- États préliminaires seulement (voir plus haut) ; pas de TAFIRE ni de notes annexes.
- Pas de lettrage partiel ; pas de multi-devise ; pas de comptabilité analytique (classe 9).
- Sorties de stock non comptabilisées automatiquement ; échéances de paiement absentes de la balance âgée.
- Le rapprochement bancaire pointe des lignes entières (pas de ventilation d'une ligne de relevé).
- Après un report à nouveau, l'ancienneté des créances reportées repart de la date d'ouverture.
