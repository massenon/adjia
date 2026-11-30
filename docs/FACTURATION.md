# Facturation : devis, factures pro forma, paiements, avoirs

Module de l'administration (menu **Ventes > Facturation pro forma**). Il permet d'établir un devis, de le transformer en **facture pro forma**, d'enregistrer les paiements (même partiels) et de corriger une facture pro forma par un avoir. Tous les montants sont en FCFA, sans décimales.

## Pro forma et facturation normalisée

**Décision du client.** ADJIA Company n'intègre pas pour l'instant la facturation normalisée e-MECeF (DGI). Les documents émis par le module Facturation et par la Caisse sont donc des **factures pro forma**. Aucun appel à un service e-MECeF n'existe dans le code.

**Avertissement important.** Une facture pro forma est un document commercial. Ce n'est **pas** une pièce comptable ni fiscale, et elle **ne remplace pas la facture normalisée** exigée par la réglementation béninoise pour une vente réalisée. Le client assume cette décision et doit la **confirmer avec son comptable** (et, si besoin, avec la DGI). Le logiciel ne peut pas rendre ce choix conforme à sa place. Un encart rappelle ce point sur chaque écran du module Facturation et de la Comptabilité.

### Ce que cela change

- Tous les textes visibles disent « Facture pro forma » : menu, onglets, boutons (« Nouvelle facture pro forma », « Convertir en facture pro forma »), listes, fiche, PDF, page client à lien signé, e-mails, reçu de caisse, exports CSV, tableaux de bord, messages d'erreur, chat, FAQ.
- Le préfixe de numérotation par défaut devient **`PRO`** (PRO-2026-0001), modifiable dans Facturation > Paramètres. Les compteurs existants ne sont pas touchés.
- Les avoirs s'appellent « Avoir sur facture pro forma » (statut d'une facture entièrement couverte : « Annulée »). La correction par avoir reste la seule façon de rectifier un document émis.
- Une **mention** est imprimée de façon visible sur le PDF, la page client, le reçu de caisse et les e-mails : « Facture pro forma — document commercial, non valable comme facture normalisée (e-MECeF) ni comme pièce fiscale. » Elle se modifie dans Facturation > Paramètres (champ « Mention des factures pro forma »). Le texte est figé dans le document à l'émission, comme les autres paramètres de la société.
- Un document entièrement payé affiche **« Acquittée »** (reçu de paiement), sans prétendre à une valeur fiscale.
- Les ticket de caisse conservent « Ticket de caisse — non fiscal ».
- Les écritures comptables générées depuis les factures pro forma sont **préliminaires** (bandeau « Générées depuis des factures pro forma » dans la Comptabilité, voir docs/COMPTABILITE.md).

### Ce que cela ne change pas

- Le type technique interne reste `facture` (base de données, routes, permissions `facturation-*`) : aucune migration destructive, aucun changement de schéma.
- L'immutabilité (un document émis ne se modifie ni ne se supprime), la numérotation sans trou, les calculs, les paiements partiels, les liens signés, le journal d'audit et la logique de comptabilisation sont identiques.
- Les champs facultatifs IFU, RCCM, numéro de facture normalisée, code MECeF, NIM et QR sont conservés. Ils restent **masqués tant qu'ils sont vides** et ne sont jamais remplis ni inventés par le module. Si une valeur est saisie, elle est imprimée.
- Aucune obligation légale n'est supprimée : si la réglementation impose une facture normalisée pour une vente, il faudra l'émettre par ailleurs (e-MECeF).

## Le parcours en bref

1. **Devis** : créé de zéro, ou pré-rempli depuis une demande de devis du site, une opportunité du CRM ou un produit du catalogue. Il reste **brouillon** (sans numéro, modifiable) tant qu'on ne clique pas sur « Finaliser le devis ».
2. **Envoi** : par e-mail (PDF joint) et/ou par un lien WhatsApp pré-rempli. Le client reçoit aussi un **lien sécurisé** (signé, valable 30 jours par défaut) où il consulte, télécharge le PDF et **accepte le devis** en un clic (nom + case à cocher). Vous pouvez aussi marquer le devis accepté ou refusé vous-même. Un devis dont la date de validité est dépassée passe automatiquement en « Expiré » (tâche planifiée quotidienne `facturation:expirer-devis`) et ne peut plus être accepté.
3. **Facture** : bouton « Convertir en facture pro forma » sur un devis accepté. Le module crée un **brouillon de facture pro forma** (copie du devis) : vérifiez-le, ajustez l'échéance si besoin, puis cliquez sur « Émettre ». Une facture pro forma peut aussi être créée de zéro ou depuis une **commande de la boutique** (page « Nouvelle facture pro forma », bloc « Commande de la boutique »).
4. **Paiement** : bouton « Enregistrer un paiement » sur la facture pro forma (montant, date, mode, référence). Les paiements partiels sont possibles ; le solde et le statut (Émise, Partiellement payée, Acquittée) se mettent à jour tout seuls. Un paiement supérieur au solde est refusé. Une erreur de saisie se corrige en supprimant le paiement (l'opération est tracée).
5. **Relance** d'une facture pro forma impayée : menu « Relancer » (rappel par e-mail avec PDF, ou relance WhatsApp / appel ajoutée au CRM, onglet Relances).
6. **Avoir** : bouton « Créer un avoir sur facture pro forma » sur une facture pro forma émise, total ou partiel (quantités à créditer ligne par ligne), avec un motif. L'avoir est créé en brouillon puis émis ; il référence la facture pro forma. Quand les avoirs couvrent toute la facture pro forma, elle passe en « Annulée par avoir ». Si la facture pro forma avait déjà été payée, le trop-perçu à rembourser est affiché (le remboursement lui-même n'est pas enregistré par le module).

## Numérotation

Format : `PRÉFIXE-ANNÉE-0001` (ex. DEV-2026-0001, PRO-2026-0001, AV-2026-0001). Un compteur par type et par année, qui repart de 1 en janvier.

- Le numéro n'est donné qu'**à l'émission** : un brouillon n'a pas de numéro, on peut donc le supprimer sans créer de trou.
- La séquence est **sans trou** : le numéro est attribué dans une transaction avec verrou ; si l'émission échoue, le numéro n'est pas consommé. Deux émissions simultanées ne reçoivent jamais le même numéro.
- Les préfixes se changent dans les paramètres ; le changement ne s'applique qu'aux prochains documents.

## Documents émis = définitifs

Dès qu'une facture pro forma, un avoir ou un devis est émis, **plus rien ne peut être modifié ni supprimé** : ni les lignes, ni le client, ni les montants. La protection est dans l'application (même un développeur qui contournerait l'écran est bloqué). On corrige une facture pro forma par un **avoir**, puis on émet une nouvelle facture pro forma. Seuls évoluent : le statut, les paiements, les avoirs liés et les champs de facturation normalisée.

À l'émission, les coordonnées du client et les paramètres de la société (nom, adresse, IFU, mentions…) sont **figés dans le document** : modifier ensuite la fiche CRM ou les paramètres ne change pas les documents déjà émis.

Chaque action (création, modification, émission, envoi, consultation par le client, acceptation, paiement, avoir, relance) est inscrite dans le **journal** du document (qui, quoi, quand).

## Paramètres de la société

Menu Facturation > Paramètres (jamais en dur dans le code) : raison sociale, adresse, téléphone, e-mail, IFU, RCCM, coordonnées bancaires, Mobile Money, logo (PNG ou JPEG), mention des factures pro forma, mentions légales, conditions de paiement et de devis par défaut, délais (échéance des factures pro forma, validité des devis, durée du lien client) et préfixes de numérotation. Les valeurs non saisies reprennent l'identité du site (nom, adresse, téléphone, e-mail) ; l'IFU et le RCCM ne sont jamais pré-remplis.

**TVA** : réglable. « Assujetti » applique un taux par défaut (18 % est proposé, à confirmer avec votre comptable ; le taux reste modifiable ligne par ligne). « Non assujetti » émet les documents **sans TVA**, avec la mention de votre choix (par défaut « TVA non applicable »). Changer ce réglage ne concerne que les nouveaux brouillons et documents.

## Calculs et arrondis

Les montants sont calculés par le serveur en entiers (aucun nombre à virgule) ; l'écran n'affiche qu'un aperçu en direct, revérifié à l'enregistrement et à l'émission.

- Total HT d'une ligne = quantité × prix unitaire × (1 − remise %), arrondi au franc **supérieur à partir de 0,5** (une seule fois par ligne).
- TVA = somme des lignes ayant le même taux × taux, arrondie **une fois par taux**. Total TTC = HT + TVA.
- Quantités : 3 décimales au plus. Remise et TVA : 2 décimales au plus.
- Solde d'une facture pro forma = total TTC − avoirs émis − paiements.

## Facture depuis une commande de la boutique

Les prix de la commande sont repris **comme prix HT** ; la TVA des paramètres s'y ajoute. La livraison devient une ligne, le coupon une ligne de réduction. Si le total obtenu diffère du total payé par le client, une note l'indique dans le brouillon : **vérifiez la TVA avant d'émettre** (hypothèse à valider avec votre comptable : les prix de la boutique sont-ils TTC ?). La facture pro forma est créée en brouillon et n’enregistre aucun paiement automatiquement.

## PDF, e-mail, export

- Le PDF (logo, blocs société et client, lignes, totaux HT/TVA/TTC, montant en lettres, conditions, coordonnées de paiement, mentions, numéro de page) utilise la police DejaVu Sans, embarquée par la bibliothèque. La police de la marque (DM Sans) n'existe ici qu'au format WOFF2, que le générateur ne sait pas intégrer. Le texte du PDF est réel (sélectionnable), pas une image.
- L'e-mail reprend le style des autres messages du site et joint le PDF.
- Export CSV des listes (en-têtes en français, UTF-8 avec BOM pour Excel, séparateur « ; ») en respectant les filtres ; les cellules commençant par `=`, `+`, `-` ou `@` sont neutralisées contre l'injection de formules.

## Droits d'accès

Permissions `facturation-dashboard`, `-list`, `-create`, `-edit`, `-delete`, `-issue`, `-payment`, `-avoir`, `-export`, `-settings`, attribuées au rôle Super Admin par `php artisan db:seed --class=FacturationPermissionsSeeder` (à lancer une fois après la mise en ligne ; sans risque de doublon). Chaque route vérifie la permission, et une règle d'état s'y ajoute (un document émis ne peut pas être modifié, même avec la permission).

## Mise en route technique

1. `php artisan migrate` ; `php artisan db:seed --class=FacturationPermissionsSeeder`.
2. Renseigner les paramètres (IFU, coordonnées de paiement, TVA).
3. Le cron `schedule:run` (voir docs/EMAILS.md) doit tourner pour l'expiration automatique des devis.
4. Extension PHP `bcmath` requise (calculs exacts). Bibliothèque PDF : `dompdf/dompdf` 3.x (le paquet `barryvdh/laravel-dompdf` n'est pas utilisé : ses versions compatibles Laravel 8 dépendent de versions de dompdf signalées vulnérables).
5. Tests : `php artisan test --filter=Facturation`.

## Limites connues

- Pas d'intégration e-MECeF / DGI : voir « Pro forma et facturation normalisée ».
- Une seule devise (FCFA) ; pas de remise globale sur un document (remises par ligne seulement).
- Un devis émis n'est plus modifiable : pour le réviser, le dupliquer.
- Le remboursement d'un trop-perçu après avoir n'est pas enregistré.
- Le bouton « Facture depuis une commande » se trouve dans Facturation (pas dans l'écran Commandes).
