# Avis clients et notes

## Règles

- Un client connecté dépose un avis (note entière de 1 à 5, texte de 10 à 1500 caractères). Il est enregistré **« en attente »** ; modifier son avis le remet en attente.
- Seuls les avis **publiés** par un administrateur sont affichés (fiche produit, cartes, comparateur) et comptés dans la moyenne. `Product::product_reviews()` et `ProductReview::approved()` ne renvoient que ceux-là.
- Badge **« Achat vérifié »** : l'auteur a une commande payée ou livrée contenant ce produit (calculé au dépôt).
- Données structurées schema.org `aggregateRating` et `review` : uniquement s'il y a au moins un avis publié.
- La demande d'avis est envoyée 3 jours après la livraison (voir `docs/EMAILS.md`).

## Modération

**Admin > CRM > Avis clients** (`/admin/avis`) : onglets En attente / Publié / Rejeté avec compteurs, boutons Valider et Rejeter.

## Nettoyage des données

La migration `2026_11_18_000002_add_moderation_to_product_reviews` ajoute `status`, `verified_purchase`, `moderated_at`, `moderated_by`, ramène les notes aberrantes (15, 55) dans 1 à 5 (plafond à 5) et **remet tous les avis existants en attente** (aucun n'avait été modéré). Le `down()` ne restitue pas les anciennes notes.

`Database\Seeders\RemoveDemoSocialProofSeeder` (environnements `local` et `testing` uniquement) supprime les témoignages dont le texte français est de l'arabe factice et les avis des comptes de démonstration « William Smith » et « Roger Rover ». Les lignes supprimées sont sauvegardées dans `storage/app/backups/demo-social-proof.json`.

```
php artisan db:seed --class=RemoveDemoSocialProofSeeder
php artisan tinker --execute="(new Database\Seeders\RemoveDemoSocialProofSeeder)->restore();"   # annuler
```

Exécuté sur la base locale : 8 témoignages et 8 avis supprimés. **Ne pas lancer en production** : y supprimer les faux témoignages se décide avec le client.

## Tests

`php artisan test --filter=Reviews`.
