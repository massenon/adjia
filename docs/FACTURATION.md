# Facturation : devis, factures, paiements, avoirs

Module de l'administration (menu **Ventes > Facturation**). Il permet d'établir un devis, de le transformer en facture, d'enregistrer les paiements (même partiels) et de corriger une facture par un avoir. Tous les montants sont en FCFA, sans décimales.

## Limite importante : facturation normalisée du Bénin

Le Bénin impose la **facturation électronique normalisée** (système e-MECeF de la DGI). **Ce module ne s'y connecte pas** : aucun identifiant ni accès DGI n'a été fourni. Les documents produits ici ne sont donc **pas** des factures normalisées et ne doivent pas être présentés comme tels.

Le module prépare seulement les champs : l'IFU de la société et du client, et, sur chaque facture, un numéro de facture normalisée, un code MECeF, un NIM et un QR code (facultatifs, jamais remplis par le module, jamais inventés). Si une valeur est saisie dans ces champs, elle est imprimée sur le PDF. **À confirmer avec votre comptable** : ce qui est obligatoire pour votre activité, et comment obtenir les identifiants e-MECeF.

## Le parcours en bref

1. **Devis** : créé de zéro, ou pré-rempli depuis une demande de devis du site, une opportunité du CRM ou un produit du catalogue. Il reste **brouillon** (sans numéro, modifiable) tant qu'on ne clique pas sur « Finaliser le devis ».
2. **Envoi** : par e-mail (PDF joint) et/ou par un lien WhatsApp pré-rempli. Le client reçoit aussi un **lien sécurisé** (signé, valable 30 jours par défaut) où il consulte, télécharge le PDF et **accepte le devis** en un clic (nom + case à cocher). Vous pouvez aussi marquer le devis accepté ou refusé vous-même. Un devis dont la date de validité est dépassée passe automatiquement en « Expiré » (tâche planifiée quotidienne `facturation:expirer-devis`) et ne peut plus être accepté.
3. **Facture** : bouton « Convertir en facture » sur un devis accepté. Le module crée un **brouillon de facture** (copie du devis) : vérifiez-le, ajustez l'échéance si besoin, puis cliquez sur « Émettre ». Une facture peut aussi être créée de zéro ou depuis une **commande de la boutique** (page « Nouvelle facture », bloc « Commande de la boutique »).
4. **Paiement** : bouton « Enregistrer un paiement » sur la facture (montant, date, mode, référence). Les paiements partiels sont possibles ; le solde et le statut (Émise, Partiellement payée, Payée) se mettent à jour tout seuls. Un paiement supérieur au solde est refusé. Une erreur de saisie se corrige en supprimant le paiement (l'opération est tracée).
5. **Relance** d'une facture impayée : menu « Relancer » (rappel par e-mail avec PDF, ou relance WhatsApp / appel ajoutée au CRM, onglet Relances).
6. **Avoir** : bouton « Créer un avoir » sur une facture émise, total ou partiel (quantités à créditer ligne par ligne), avec un motif. L'avoir est créé en brouillon puis émis ; il référence la facture. Quand les avoirs couvrent toute la facture, elle passe en « Annulée par avoir ». Si la facture avait déjà été payée, le trop-perçu à rembourser est affiché (le remboursement lui-même n'est pas enregistré par le module).

## Numérotation

Format : `PRÉFIXE-ANNÉE-0001` (ex. DEV-2026-0001, FAC-2026-0001, AV-2026-0001). Un compteur par type et par année, qui repart de 1 en janvier.

- Le numéro n'est donné qu'**à l'émission** : un brouillon n'a pas de numéro, on peut donc le supprimer sans créer de trou.
- La séquence est **sans trou** : le numéro est attribué dans une transaction avec verrou ; si l'émission échoue, le numéro n'est pas consommé. Deux émissions simultanées ne reçoivent jamais le même numéro.
- Les préfixes se changent dans les paramètres ; le changement ne s'applique qu'aux prochains documents.

## Documents émis = définitifs

Dès qu'une facture, un avoir ou un devis est émis, **plus rien ne peut être modifié ni supprimé** : ni les lignes, ni le client, ni les montants. La protection est dans l'application (même un développeur qui contournerait l'écran est bloqué). On corrige une facture par un **avoir**, puis on émet une nouvelle facture. Seuls évoluent : le statut, les paiements, les avoirs liés et les champs de facturation normalisée.

À l'émission, les coordonnées du client et les paramètres de la société (nom, adresse, IFU, mentions…) sont **figés dans le document** : modifier ensuite la fiche CRM ou les paramètres ne change pas les documents déjà émis.

Chaque action (création, modification, émission, envoi, consultation par le client, acceptation, paiement, avoir, relance) est inscrite dans le **journal** du document (qui, quoi, quand).

## Paramètres de la société

Menu Facturation > Paramètres (jamais en dur dans le code) : raison sociale, adresse, téléphone, e-mail, IFU, RCCM, coordonnées bancaires, Mobile Money, logo (PNG ou JPEG), mentions légales, conditions de paiement et de devis par défaut, délais (échéance des factures, validité des devis, durée du lien client) et préfixes de numérotation. Les valeurs non saisies reprennent l'identité du site (nom, adresse, téléphone, e-mail) ; l'IFU et le RCCM ne sont jamais pré-remplis.

**TVA** : réglable. « Assujetti » applique un taux par défaut (18 % est proposé, à confirmer avec votre comptable ; le taux reste modifiable ligne par ligne). « Non assujetti » émet les documents **sans TVA**, avec la mention de votre choix (par défaut « TVA non applicable »). Changer ce réglage ne concerne que les nouveaux brouillons et documents.

## Calculs et arrondis

Les montants sont calculés par le serveur en entiers (aucun nombre à virgule) ; l'écran n'affiche qu'un aperçu en direct, revérifié à l'enregistrement et à l'émission.

- Total HT d'une ligne = quantité × prix unitaire × (1 − remise %), arrondi au franc **supérieur à partir de 0,5** (une seule fois par ligne).
- TVA = somme des lignes ayant le même taux × taux, arrondie **une fois par taux**. Total TTC = HT + TVA.
- Quantités : 3 décimales au plus. Remise et TVA : 2 décimales au plus.
- Solde d'une facture = total TTC − avoirs émis − paiements.

## Facture depuis une commande de la boutique

Les prix de la commande sont repris **comme prix HT** ; la TVA des paramètres s'y ajoute. La livraison devient une ligne, le coupon une ligne de réduction. Si le total obtenu diffère du total payé par le client, une note l'indique dans le brouillon : **vérifiez la TVA avant d'émettre** (hypothèse à valider avec votre comptable : les prix de la boutique sont-ils TTC ?). La facture est créée en brouillon et n’enregistre aucun paiement automatiquement.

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

- Pas d'intégration e-MECeF / DGI (voir plus haut).
- Une seule devise (FCFA) ; pas de remise globale sur un document (remises par ligne seulement).
- Un devis émis n'est plus modifiable : pour le réviser, le dupliquer.
- Le remboursement d'un trop-perçu après avoir n'est pas enregistré.
- Le bouton « Facture depuis une commande » se trouve dans Facturation (pas dans l'écran Commandes).
