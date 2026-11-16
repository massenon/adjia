# Panneau d'administration ADJIA

Interface 100 % française, montants en FCFA, design system Amerce (couleur primaire `#986848`, police DM Sans).

## Architecture

| Élément | Fichier |
|---|---|
| Layout commun | `resources/views/admin/master.blade.php` (+ `admin/includes/` : `head`, `header`, `leftsidebar`, `footer`, `logout_modal`, `script`) |
| Menu latéral (définition, permissions, état actif) | `app/Support/Admin/Menu.php` |
| Feuille de style (chargée après les CSS du thème historique) | `public/backend/css/adjia-admin.css` |
| Menu (offcanvas, groupes, recherche) et toasts | `public/backend/js/admin/adjia-admin.js` |
| DataTables en français | `public/backend/js/admin/datatables-fr.js` |
| Tableau de bord | `DashboardController`, `app/Support/Admin/DashboardStats.php`, `SeoAudit.php`, `public/backend/js/admin/dashboard.js` |
| Langue | middleware `admin.locale` (`SetAdminLocale`) force `fr` ; traductions dans `resources/lang/fr.json` |
| Tests | `tests/Feature/Admin/AdminSmokeTest.php` |

Les ~80 vues historiques continuent d'étendre `admin.master` : leurs classes (`.bg-style`, `.breadcrumb__content`, `.customers__table`, `.table-style`, `.btn`, modales Bootstrap, `.input__group`) sont restylées par `adjia-admin.css`. Les nouveaux écrans utilisent les composants `.adm-card`, `.adm-kpi`, `.adm-badge`, `.tf-btn`, `.tf-field`.

## Organisation du menu

Tableau de bord · **Boutique** (produits, catégories, marques/occasions, étiquettes, couleurs, tailles) · **Ventes** (commandes avec sous-statuts, transactions, passerelles de paiement, coupons, frais de livraison, taxes, devises, avis clients) · **CRM** (tableau de bord CRM, clients, opportunités, relances, comptes de la boutique) · **Marketing et SEO** (statistiques de clics, SEO par page, sitemap, newsletter, emails et aperçu, messages de contact) · **Contenu** (blog, pages, menus du site, formations, FAQ, témoignages, sliders, bannières, publicités, galerie, à propos, accueil, pages légales, pied de page, réseaux sociaux) · **Réglages** (général, apparence, langues, administrateurs, rôles et permissions, mon profil).

Une entrée n'apparaît que si l'utilisateur possède au moins une des permissions Spatie listées dans `can` (et le rôle `role` s'il est indiqué) et si sa route existe (`Route::has`). Les entrées « Stocks » et « Relances panier » du cahier des charges n'ont pas encore d'écran d'administration : elles seront ajoutées avec leur page.

Accessibilité : groupes repliables (`button` avec `aria-expanded`), page courante en `aria-current="page"`, recherche rapide dans le menu (`#adm-menu-search`, insensible aux accents), sidebar en offcanvas sous 1200 px (fermeture par Échap, retour du focus), lien d'évitement « Aller au contenu ».

## Design tokens

Définis dans `:root` de `adjia-admin.css` (préfixe `--adm-`) : `--adm-primary #986848`, `--adm-primary-dark`, `--adm-primary-soft`, `--adm-text #101010`, `--adm-text-2 #5B6066`, `--adm-bg #F7F7F7`, `--adm-line #E9E9E9`, `--adm-critical`, `--adm-success`, `--adm-warning`, `--adm-info`, rayons (`--adm-radius`, `--adm-radius-pill`), ombres, `--adm-font` (DM Sans, auto-hébergée dans `public/frontend/amerce/fonts`). Les couleurs de texte des états respectent un contraste d'au moins 4,5:1.

## Notifications

Les messages flash (`success`, `error`, `info`, `warning`) et les erreurs de validation sont sérialisés dans `#adm-flash` (JSON) puis affichés en toasts SweetAlert2 (`public/backend/vendor/sweetalert2`). Toastr n'est plus utilisé dans l'administration. Les erreurs de champ restent à afficher sous le champ (`.invalid-feedback` ou `.tf-error`, avec `aria-invalid="true"` sur le champ).

## Tableau de bord et SEO Analytics

KPIs sur 7, 30 ou 90 jours : commandes, chiffre d'affaires (hors commandes annulées, retournées, non payées ou échec de livraison), panier moyen, nouveaux comptes clients, avis à modérer, relances en retard. Graphiques Chart.js 4.4.1 (CDN jsdelivr, version épinglée) : ventes, commandes par statut, clics WhatsApp et appels.

Le bloc « SEO Analytics » ne contient que des contrôles internes : méta des pages principales (titre 10 à 60 caractères, description 70 à 160), produits actifs à description courte ou titre long, pages les plus cliquées (`click_events`), présence du sitemap et de `robots.txt`. Les positions de mots-clés et les backlinks exigent Google Search Console ou un outil externe, non configurés : rien n'est affiché ni estimé à leur place.

## Ajouter une page d'administration

1. Déclarer la route dans `routes/admin/admin.php` (groupe `admin`, middlewares `auth`, `is_admin`, `admin.locale`) avec une permission `permission:…`.
2. Créer la vue `resources/views/admin/pages/<module>/index.blade.php` : `@extends('admin.master')`, `@section('title', $title)`, contenu dans `@section('content')`, scripts dans `@push('post_scripts')` (fichiers dans `public/backend/js/`, pas de JavaScript inline volumineux). Utiliser `.breadcrumb__content` pour l'en-tête, `.bg-style`/`.adm-card` pour les blocs, `.table-style` dans `.customers__table` pour les tableaux (défilement horizontal sur mobile).
3. Formulaires : un `label for` par champ, message d'erreur sous le champ, jeton `@csrf`.
4. Ajouter l'entrée dans `Menu::definition()` (`label`, `route`, `can`, `match` : motifs de noms de routes pour l'état actif).
5. Libellés : écrire directement en français, ou `__('Clé')` avec la traduction dans `resources/lang/fr.json`.
6. Ajouter la route à `AdminSmokeTest::ecrans()`.

## Limites connues

- Les vues historiques contiennent encore des textes anglais en dur (hors `__()`), à traduire écran par écran.
- DataTables : recherche et pagination stylées ; le bouton d'export n'est pas fourni (extension Buttons absente), seul l'export CSV du CRM existe.
- Les formulaires historiques n'affichent pas tous leurs erreurs sous les champs (elles apparaissent en toasts).
