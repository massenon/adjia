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

## Documentation

- [Carte du projet](docs/README-PROJET.md) · [Guide de mise en production](docs/DEPLOIEMENT.md)
- Modules : [Paiements](docs/PAYMENTS.md) · [CRM](docs/CRM.md) · [E-mails](docs/EMAILS.md) · [Avis](docs/AVIS.md) · [Devis](docs/DEVIS.md) · [Facturation](docs/FACTURATION.md) · [Stock](docs/STOCK.md) · [Caisse](docs/CAISSE.md) · [Comptabilité](docs/COMPTABILITE.md) · [Chat](docs/CHAT.md) · [Formations](docs/FORMATIONS.md) · [Réalisations](docs/REALISATIONS.md) · [Administration](docs/ADMIN.md) · [Catalogue](docs/CATALOGUE.md)

## Licence

[MIT](LICENSE).

---

<sub>Projet ADJIA Company · Abomey-Calavi, Bénin · Fondé sur Laravel 8 et le thème Amerce</sub>
