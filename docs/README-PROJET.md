# ADJIA Company : carte du projet

Site e-commerce et outil de gestion d'ADJIA Company (Abomey-Calavi, Bénin ; montants en FCFA ; interface **100 % française**). Application **Laravel 8.83** (PHP 8.2+), base MySQL, thème Amerce pour le site public et l'administration.

Pour mettre le site en ligne, commencez par **[DEPLOIEMENT.md](DEPLOIEMENT.md)**.

## Où est quoi

| Module | Ce qu'il fait | Documentation | Code principal |
|---|---|---|---|
| Site public (accueil, boutique, services, contact) | Vitrine francophone, SEO, performance | [SEO-PERFORMANCE.md](SEO-PERFORMANCE.md) | `resources/views/front`, `app/Http/Controllers/Frontend`, `routes/web.php`, `public/frontend/amerce` |
| Catalogue | Catégories, produits, marques, classement, rédaction des fiches | [CATALOGUE.md](CATALOGUE.md) | `app/Support/Catalog`, `database/data/adjia_*.php`, `database/seeders/AdjiaCatalog*Seeder.php` |
| Paiements | FedaPay, KKiaPay, commande par WhatsApp, webhooks | [PAYMENTS.md](PAYMENTS.md) | `app/Http/Services/Fedapay*`, `Kkiapay*`, `routes/payments.php`, `config/services.php` |
| Devis | Formulaire de devis en ligne, accusé de réception | [DEVIS.md](DEVIS.md) | `app/Support/Quote`, `routes/devis.php`, `app/Http/Controllers/Admin/DevisController.php` |
| CRM | Clients, interactions, opportunités, relances, import de contacts | [CRM.md](CRM.md) | `app/Services/Crm`, `app/Support/Crm`, `config/crm.php`, `routes/admin/crm.php` |
| E-mails et relances de panier | Messages transactionnels, paniers abandonnés, désinscription | [EMAILS.md](EMAILS.md) | `app/Mail`, `app/Services/Emails`, `routes/emails.php` |
| Avis clients | Collecte, modération, demandes après livraison | [AVIS.md](AVIS.md) | `app/Services/Reviews`, `app/Http/Controllers/Admin/ReviewController.php` |
| Facturation | Devis, factures pro forma, avoirs, PDF, liens clients, paiements | [FACTURATION.md](FACTURATION.md) | `app/Services/Facturation`, `routes/facturation.php`, `routes/admin/facturation.php` |
| Stock et achats | Articles, fournisseurs, bons de commande, inventaires, fabrication | [STOCK.md](STOCK.md) | `app/Services/Stock`, `app/Models/Stock`, `routes/admin/stock.php` |
| Caisse (point de vente) | Caisse en ligne et hors ligne (PWA), sessions, tickets | [CAISSE.md](CAISSE.md) | `app/Services/Caisse`, `resources/views/caisse`, `routes/admin/caisse.php`, `tests/js` |
| Comptabilité SYSCOHADA | Plan comptable, journaux, écritures automatiques, clôture, FEC | [COMPTABILITE.md](COMPTABILITE.md) | `app/Services/Compta`, `config/compta.php`, `routes/admin/comptabilite.php` |
| Assistant de chat | Réponses par base de connaissances, mode IA facultatif | [CHAT.md](CHAT.md) | `app/Services/Chat`, `config/chat.php`, `routes/chat.php` |
| Formations | Catalogue et inscriptions | [FORMATIONS.md](FORMATIONS.md) | `routes/formations.php`, `app/Http/Controllers/Admin/FormationController.php` |
| Réalisations | Galerie de vidéos et photos d'atelier | [REALISATIONS.md](REALISATIONS.md) | `routes/realisations.php`, `config/atelier.php` |
| Administration | Tableau de bord, menus, rôles et permissions, réglages | [ADMIN.md](ADMIN.md) | `resources/views/admin`, `routes/admin/*.php`, `app/Support/Admin` |
| Mise en production | Contrôle avant ouverture, déploiement des données | [DEPLOIEMENT.md](DEPLOIEMENT.md) | `app/Services/Deploy`, `database/seeders/ProductionRolloutSeeder.php` |

## Arborescence utile

| Dossier ou fichier | Contenu |
|---|---|
| `app/Console/Kernel.php` | **toutes les tâches planifiées** (cron) |
| `app/Console/Commands` | commandes `adjia:*`, `compta:generer`, `stock:alertes`, `chat:purger`, `facturation:expirer-devis`, `crm:importer-contacts` |
| `app/Services/<Module>` | logique métier de chaque module |
| `app/Http/Controllers/{Frontend,Admin,Api}` | contrôleurs du site, de l'administration et de l'API |
| `routes/web.php` et `routes/*.php` | routes (aucune closure : `route:cache` fonctionne) |
| `config/` | toute lecture de `.env` se fait ici (`env()` interdit ailleurs : `config:cache`) ; `config/legacy-gateways.php` regroupe les anciennes passerelles du thème |
| `database/migrations` | schéma de la base |
| `database/seeders` | données ; `ProductionRolloutSeeder` regroupe celles qui servent en production |
| `database/data` | données du catalogue, plan comptable SYSCOHADA (CSV) |
| `public/uploaded_files` | images et vidéos envoyées (**hors Git** : à téléverser à part) |
| `public/frontend/amerce` | CSS et JavaScript du site ; `front.min.css` et `front.min.js` sont les bundles construits par `npm run build:front` |
| `resources/views` | vues Blade (`front`, `admin`, `caisse`, `compta`, `facturation`, `stock`, `emails`) |
| `tools/build-front.js` | construction des bundles front |
| `tests/Feature/<Module>` | tests PHPUnit par module ; `tests/js` : tests Node de la caisse |
| `docs/` | cette documentation |

## Commandes utiles

```bash
# Développement
php artisan serve --port=8077        # serveur local
php artisan test                      # suite complète (environ 4 minutes, base adjia_refonte_test)
php artisan test --filter=Deploy      # un module à la fois (Catalog, Stock, Compta, Emails, Checkout...)
npm run build:front                   # reconstruit front.min.css et front.min.js
npm run test:caisse                   # tests JavaScript de la caisse

# Mise en production (voir DEPLOIEMENT.md)
php artisan adjia:verifier-production                 # contrôle avant ouverture (--strict, --json)
php artisan adjia:deployer-donnees --dry-run          # simulation des données de production
php artisan adjia:deployer-donnees                    # exécution (sauvegarde obligatoire)
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan config:clear && php artisan route:clear && php artisan view:clear    # retour en mode développement

# Tâches planifiées (lancées chaque minute par le cron : * * * * * php artisan schedule:run)
php artisan schedule:list             # liste des tâches
php artisan adjia:relance-paniers     # relances de paniers abandonnés
php artisan adjia:demandes-avis       # demandes d'avis après livraison
php artisan facturation:expirer-devis # expiration des devis
php artisan compta:generer            # rattrapage des écritures comptables
php artisan chat:purger               # purge des conversations
php artisan stock:alertes             # alertes de stock et d'achats
php artisan adjia:heartbeat           # témoin de vie du planificateur
php artisan crm:importer-contacts --dry-run   # import de contacts en clients CRM
```

## Règles du projet

- **Français partout** : interface, e-mails, PDF, messages d'erreur, SEO. Les colonnes `en_*` et `fr_*` des tables du thème contiennent le même texte français.
- **Aucun secret dans Git** : clés et mots de passe uniquement dans `.env` (vide dans `.env.example`) ; la commande `adjia:verifier-production` le contrôle.
- **Rien d'inventé** : pas de faux avis, de faux chiffres ni de faux prix ; les prix provisoires sont affichés « à partir de » et à confirmer.
- **Seeders idempotents** : pas de doublon quand on les relance ; les seeders de démonstration refusent de tourner hors `local` et `testing`.
- **Base de test** : les tests utilisent `adjia_refonte_test` (jamais la base de développement) ; deux suites lancées en même temps peuvent s'y gêner : relancer un test en échec une fois avant de conclure à un bug.
