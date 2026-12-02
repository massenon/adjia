<p align="center"><img src="docs/social-preview.png" alt="ADJIA Company : boutique en ligne et outil de gestion pour enseignes, trophées et objets personnalisés" width="100%"></p>

# ADJIA Company

**Boutique en ligne et outil de gestion d'un atelier de fabrication** : enseignes, trophées, objets et décoration
personnalisés (impression grand format, 3D et UV, découpe laser CO2, CNC, gravure). Site public, administration,
caisse, facturation, stock et comptabilité, construits avec Laravel 8 et le thème Amerce, **entièrement en français**.

Domaine : **adjiacompany.com** · Abomey-Calavi, Bénin · Montants en FCFA · Projet de l'entreprise ADJIA.

---

## Le projet

ADJIA Company fabrique à Abomey-Calavi des enseignes lumineuses, des plaques, des trophées et des objets gravés.
Le site d'origine était un modèle de boutique générique. Cette **refonte** en garde la base de données et en fait un
outil sur mesure : une vitrine qui donne envie de demander un devis, une boutique qui encaisse en Mobile Money, et un
back-office qui suit le client du premier message jusqu'à l'écriture comptable.

- **101 produits actifs** dans **12 catégories**, fiches rédigées pour la vente et le référencement.
- **Interface, adresses (`/boutique`, `/produit/{slug}`), e-mails, PDF et SEO en français**, avec redirections 301 depuis les anciennes adresses.
- **810 tests automatisés** (9 099 assertions) et un contrôle de mise en production en une commande.

## Fonctionnalités

### Site public
| | |
|---|---|
| **Accueil et pages de contenu** | Accueil fidèle au gabarit Amerce, À propos, Services, Réalisations (vidéos et photos d'atelier), Formations, Blog, Contact |
| **Boutique** | Catégories, marques, filtres, recherche, comparateur, favoris, fiche produit avec galerie et zoom |
| **Commande** | Panier en tiroir, paiement **FedaPay** et **KKiaPay**, commande par **WhatsApp**, suivi de commande |
| **Devis en ligne** | Fenêtre de demande de devis depuis tout le site, accusé de réception par e-mail |
| **Avis clients** | Collecte, modération, demande automatique après livraison |
| **Assistant de chat** | Réponses à partir d'une base de connaissances (devis, achat, livraison), relais vers WhatsApp ; mode IA facultatif |
| **Newsletter et relances** | Inscription, relance des paniers abandonnés, e-mails de marque |
| **SEO et accessibilité** | Balises Open Graph et Twitter, données structurées JSON-LD, plan du site, titres H1 à H4, WCAG 2.2 AA |
| **Responsive** | Ordinateur, tablette et mobile, barre d'onglets en bas sur mobile |

### Administration et gestion (ERP)
| | |
|---|---|
| **Tableau de bord** | Ventes, commandes, alertes ; menu en 7 groupes, même charte que le site |
| **Statistiques de clics** | Suivi des clics (WhatsApp, devis, produits) sans cookie tiers |
| **CRM** | Clients, interactions, opportunités, relances par WhatsApp ou appel ; fenêtre XL à deux colonnes, filtre par statut, import et export CSV avec modèle |
| **Facturation** | Devis, **factures pro forma**, avoirs, PDF, liens de paiement ; documents émis non modifiables |
| **Stock et achats** | Matières premières, fournisseurs, bons de commande, inventaires, fabrication, alertes de stock bas |
| **Caisse (POS)** | Point de vente en ligne et **hors ligne** (PWA), sessions de caisse, tickets imprimés et reçu PDF ou WhatsApp |
| **Comptabilité SYSCOHADA révisé** | Plan comptable (1 332 comptes), journaux, écritures automatiques, clôture, export |
| **Formations** | Catalogue de formations modifiable depuis l'administration (programme, durée, prix) |
| **Rôles et permissions** | Droits par module avec spatie/laravel-permission |

## Technologies

| Couche | Choix |
|---|---|
| Back-end | **Laravel 8.83**, PHP 8.2+, MySQL |
| Site public | Blade, thème **Amerce** (Bootstrap 5, Swiper), JavaScript sans framework applicatif |
| Images | WebP à la demande en plusieurs largeurs, chargement différé |
| Paiements | FedaPay, KKiaPay, WhatsApp (liens `wa.me`) |
| Documents | dompdf (factures pro forma, tickets, reçus) |
| Droits | spatie/laravel-permission |
| Panier | bumbummen99/shoppingcart |
| Caisse hors ligne | Service Worker, IndexedDB, synchronisation idempotente |
| Qualité | PHPUnit, tests Node pour la caisse, Lighthouse |

## Démarrage rapide

Prérequis : PHP 8.2+, Composer, Node 18+, MySQL (Laragon convient très bien sous Windows).

```bash
git clone https://github.com/massenon/adjia.git
cd adjia
git checkout refonte-adjia

composer install
cp .env.example .env            # puis renseigner la base de données (aucun secret n'est fourni)
php artisan key:generate
php artisan migrate --seed      # schéma + données de démonstration du thème (comptes inclus : local uniquement)
php artisan storage:link
npm install && npm run build:front

php artisan serve --port=8077   # http://127.0.0.1:8077
```

Le contenu réel d'ADJIA (textes, SEO, catalogue, menus) s'applique avec `php artisan adjia:deployer-donnees --dry-run`
puis sans l'option, après sauvegarde de la base : voir [`docs/DEPLOIEMENT.md`](docs/DEPLOIEMENT.md).

Les photos et vidéos (`public/uploaded_files`, environ 121 Mo) ne sont pas dans Git : elles se téléversent à part.

```bash
php artisan test                # suite complète (environ 15 minutes sur la base de test)
npm run test:caisse             # tests JavaScript de la caisse
```

## Performances mesurées

Lighthouse sur serveur de développement brut (sans OPcache ni compression), base de production importée.
Scores : performance / accessibilité / bonnes pratiques / SEO.

| Page | Mobile | Ordinateur |
|---|---|---|
| Accueil | 71-83 / 100 / 100 / 100 | 97 / 100 / 100 / 100 |
| Boutique | 92 / 100 / 100 / 100 | 99 / 100 / 100 / 100 |
| Fiche produit | 88 / 100 / 100 / 100 | 97 / 100 / 100 / 100 |
| Contact | 96 / 100 / 100 / 100 | 100 / 100 / 100 / 100 |

Le score mobile de l'accueil dépend de la charge de la machine ; il doit être remesuré sur le serveur de production.
Détails dans [`docs/SEO-PERFORMANCE.md`](docs/SEO-PERFORMANCE.md).

## Structure du dépôt

```
adjia/
├── app/
│   ├── Services/         Logique métier par module (Crm, Facturation, Stock, Caisse, Compta, Chat…)
│   ├── Http/Controllers/ Site public (Frontend), administration (Admin), API
│   ├── Console/          Commandes adjia:* et tâches planifiées (Kernel.php)
│   └── Support/          Catalogue, devis, menu d'administration
├── routes/               web.php et un fichier par module (aucune closure : route:cache fonctionne)
├── resources/views/      front, admin, caisse, compta, facturation, stock, emails
├── database/             Migrations, seeders idempotents, données du catalogue, plan SYSCOHADA
├── public/frontend/      CSS et JS du site (bundles construits par npm run build:front)
├── tests/                Tests PHPUnit par module et tests JavaScript de la caisse
├── tools/                Construction des bundles front
└── docs/                 Documentation par module
```

## Limites connues et choix assumés

- **Facturation** : le document émis est une **facture pro forma**, qui n'est ni un document fiscal ni une pièce comptable.
  La facture normalisée exigée au Bénin (e-MECeF, DGI) **n'est pas intégrée**.
- **Comptabilité** : les états sont **préliminaires** et à valider par un expert-comptable.
- **Prix** : une partie des produits porte un prix provisoire, affiché « à partir de » et à confirmer. Les prix des formations sont indicatifs.
- **Images de référence** : certaines photos de produits proviennent du web et doivent être remplacées par les réalisations de l'atelier, avec la liste dans [`docs/IMAGES-A-REMPLACER.md`](docs/IMAGES-A-REMPLACER.md).
- **Paiements** : FedaPay et KKiaPay sont testés en mode test ; les clés réelles se renseignent dans `.env` au déploiement.

## Documentation

- [Carte du projet](docs/README-PROJET.md) · [Guide de mise en production](docs/DEPLOIEMENT.md)
- Modules : [Paiements](docs/PAYMENTS.md) · [CRM](docs/CRM.md) · [E-mails](docs/EMAILS.md) · [Avis](docs/AVIS.md) · [Devis](docs/DEVIS.md) · [Facturation](docs/FACTURATION.md) · [Stock](docs/STOCK.md) · [Caisse](docs/CAISSE.md) · [Comptabilité](docs/COMPTABILITE.md) · [Chat](docs/CHAT.md) · [Formations](docs/FORMATIONS.md) · [Réalisations](docs/REALISATIONS.md) · [Administration](docs/ADMIN.md) · [Catalogue](docs/CATALOGUE.md)

## Licence

[MIT](LICENSE).

---

<sub>Projet ADJIA Company · Abomey-Calavi, Bénin · Fondé sur Laravel 8 et le thème Amerce</sub>
