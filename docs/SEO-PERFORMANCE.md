# SEO, performance et accessibilité

Ce document décrit ce qui a été fait sur le front (design Amerce), comment le mesurer et la checklist de mise en production.

## Scores Lighthouse (avant / après)

Mesures avec Lighthouse (`npx lighthouse`, Chrome headless, profils mobile et bureau par défaut), base de production importée.
Colonnes : Performance / Accessibilité / Bonnes pratiques / SEO.

| Page | Avant mobile | Après mobile | Avant bureau | Après bureau |
|---|---|---|---|---|
| Accueil | 31 / 100 / 100 / 100 | 71-83 / 100 / 100 / 100 | 54 / 100 / 100 / 100 | 97 / 100 / 100 / 100 |
| /boutique | 46 / 93 / 96 / 100 | 92 / 100 / 100 / 100 | 82 / 93 / 96 / 100 | 99 / 100 / 100 / 100 |
| Fiche produit | 53 / 97 / 100 / 100 | 88 / 100 / 100 / 100 | 77 / 97 / 100 / 100 | 97 / 100 / 100 / 100 |
| /contact | 56 / 96 / 100 / 100 | 96 / 100 / 100 / 100 | 82 / 96 / 100 / 100 | 100 / 100 / 100 / 100 |

Conditions de mesure :

- « Avant » : serveur PHP de développement (`php artisan serve`, sans OPcache, `APP_DEBUG=true`, sans compression ni cache HTTP).
- « Après » : même code servi comme en production (OPcache, `APP_DEBUG=false`, gzip, `Cache-Control` long sur les assets, ce que fait `public/.htaccess`). Sans compression ni OPcache, le serveur de développement reste lent (TTFB supérieur à 1 s) et ne reflète pas la production.
- À titre indicatif, sur le serveur de développement brut (sans OPcache ni compression), le mobile après optimisation donne : accueil 56, boutique 86, fiche produit 60, contact 74 (contre 31, 46, 53 et 56 avant) ; accessibilité, bonnes pratiques et SEO à 100.
- Le profil mobile de Lighthouse ralentit le processeur de 4x et simule une 4G lente : l'accueil mobile oscille entre 71 et 83 d'un passage à l'autre (le Total Blocking Time dépend de la charge de la machine).

## Ce qui a été fait

### Performance

- Polices auto-hébergées (DM Sans variable en WOFF2, sous-ensemble latin) : suppression des `@import` Google Fonts bloquants et des connexions tierces. Préchargement de DM Sans et de la police d'icônes. `font-display: swap` pour le texte.
- Un seul fichier CSS (`css/front.min.css`) et un seul fichier JS (`js/front.min.js`) au lieu de 20 requêtes : concaténation, minification (clean-css, terser) et purge des règles CSS inutilisées (PurgeCSS, 789 Ko vers 243 Ko). `animate.css` (63 Ko) remplacé par les deux animations réellement utilisées. Les plugins inutilisés (bootstrap-select, infinityslide) sont retirés.
- SweetAlert2 est auto-hébergé et chargé en `defer` (plus de dépendance au CDN).
- Images : variantes WebP redimensionnées à la demande (`/media/{largeur}/{chemin}.webp`, `App\Support\ResponsiveImage`), mises en cache sur disque dans `public/media` (servies ensuite directement par Apache), `srcset` + `sizes`, `width`/`height`, `loading="lazy"`, `fetchpriority="high"` sur l'image principale (diaporama d'accueil, galerie produit), `alt` et `title` systématiques via le composant `<x-front.img>`.
- Carrousels Swiper : disposition réservée avant l'initialisation (plus de décalage de mise en page) et initialisation à l'approche du viewport.
- Préchargeur : il ne masque plus la page plus de 0,8 s même si le JavaScript est lent (animation CSS de secours).
- `.htaccess` : compression Brotli/gzip, `Expires` et `Cache-Control` longs pour images et polices, 1 mois pour CSS/JS.

### Accessibilité (WCAG 2.2 AA)

- `:focus-visible` global, contrastes corrigés (fil d'Ariane, stock), cibles tactiles d'au moins 24 px.
- Points de repère ARIA : `header`, `nav` (labels uniques), un seul `main`, `footer` ; lien d'évitement conservé et cible `#main-content` focalisable.
- Boutons de fermeture des tiroirs et modales : vrais `<button>`. `js/a11y.js` rend les éléments `role="button"` focalisables et activables au clavier (Entrée / Espace) et expose `aria-expanded` sur les rubriques repliables du pied de page. Les modales et tiroirs Bootstrap gèrent le piège de focus, la restitution du focus et la touche Échap.
- Nom accessible du panier cohérent avec son texte visible, listes valides (barre d'outils de la grille).

### SEO technique

- `robots.txt` dynamique (`/robots.txt`) : interdit `/admin`, `/compte`, `/panier`, `/commande`, `/paiements`, `/recherche`, les routes de tri/filtre AJAX et de changement de langue/devise ; n'interdit aucune ressource (CSS, JS, images) ; déclare `Sitemap:` avec le domaine courant.
- `sitemap.xml` dynamique (`SeoController`) : accueil, boutique, pages, services, catégories ayant des produits actifs, produits actifs uniquement, articles de blog, pages libres, avec `lastmod`. Mis en cache une heure (`Cache::forget('seo.sitemap')` pour forcer la régénération). L'outil admin « Sitemap » (crawler Spatie) reste disponible.
- Canonical sur toutes les pages, `hreflang` `fr-FR` + `x-default` (une seule langue), `rel="prev"` / `rel="next"` sur le catalogue paginé, `noindex,follow` sur recherche, listes triées/filtrées, variantes « barre latérale », panier, compte, connexion et pages de commande.
- JSON-LD : un seul `Organization` + `LocalBusiness` (adresse, téléphone, e-mail lus dans les réglages, `@id` réutilisé par les autres schémas, plus de doublons), `WebSite` + `SearchAction` (accueil), `BreadcrumbList` partout, `Product` + `Offer` (prix en XOF, disponibilité), `CollectionPage` + `ItemList` (catalogue), `FAQPage`, `Article`, `Service`.
- Open Graph / Twitter : image par défaut 1200x630 (`public/frontend/amerce/images/og/adjia-og-1200x630.jpg`), dimensions et texte alternatif déclarés.
- Maillage interne : produits similaires (fiche produit), composant `<x-front.popular-categories>` (pied de page par silo de catégories, bas des articles de blog), fil d'Ariane partout.

## Comment mesurer

```bash
# Lighthouse (Chrome installé ; CHROME_PATH si nécessaire)
set CHROME_PATH=C:\Program Files\Google\Chrome\Application\chrome.exe
npx -y lighthouse http://127.0.0.1:8077/ --chrome-flags="--headless=new" --output=json --output-path=rapport-accueil-mobile.json
npx -y lighthouse http://127.0.0.1:8077/boutique --preset=desktop --chrome-flags="--headless=new"

# Reconstruire les bundles CSS/JS après toute modification des sources listées dans tools/build-front.js
npm run build:front

# Tests SEO
php vendor/bin/phpunit tests/Feature/Seo
```

Pour des mesures représentatives en local, activer OPcache et désactiver le débogage (`APP_DEBUG=false`) : le serveur de développement par défaut n'a ni l'un ni l'autre.

## Checklist de mise en production

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en HTTPS (les URL canoniques, `robots.txt` et le sitemap en dépendent).
- [ ] `npm ci && npm run build:front` puis commit de `css/front.min.css` et `js/front.min.js` (à refaire après toute modification de `styles.css`, `adjia.css`, `main.js`, `adjia.js`, `a11y.js`, `carousel.js`).
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache` (et `php artisan optimize:clear` avant un déploiement qui change les routes).
- [ ] PHP-FPM avec OPcache activé (`opcache.enable=1`, `opcache.validate_timestamps=0` en production, rechargement à chaque déploiement).
- [ ] Apache : modules `mod_rewrite`, `mod_deflate` (ou `mod_brotli`), `mod_expires`, `mod_headers` activés pour que `public/.htaccess` s'applique ; HTTP/2 activé (`Protocols h2 http/1.1`), certificat TLS valide, redirection HTTP vers HTTPS.
- [ ] Droits d'écriture sur `public/media` (variantes WebP générées à la demande) ; vider ce dossier si des visuels sont remplacés sous le même nom.
- [ ] Soumettre `https://<domaine>/sitemap.xml` dans Google Search Console et Bing Webmaster Tools ; vérifier `https://<domaine>/robots.txt`.
- [ ] Contrôler un produit et une catégorie dans le test des résultats enrichis de Google (Product, FAQ, fil d'Ariane).
- [ ] Relancer Lighthouse sur accueil, `/boutique`, une fiche produit et `/contact`.

## Accueil, formations, blog et médias de l'atelier

- **Médias réels** : photos de l'atelier (`uploaded_files/atelier/*.jpg`) et vidéos (`uploaded_files/atelier/videos`), décrites une seule fois dans `config/atelier.php` (alt, légende, dimensions). Les affiches des vidéos sont des images JPEG extraites des vidéos (`videos/posters`) ; elles passent par `<x-front.img>` (WebP responsive). Les vidéos `01` et `09` sont identiques (même affiche) : seule `09` n'est pas utilisée dans les pages.
- **Vidéos** : balise `<video controls preload="none" playsinline poster=...>` (partial `front/partials/atelier-video`), lecture au clic uniquement, jamais d'autoplay ni de précharge ; la description textuelle sous la vidéo sert d'alternative. Aucun sous-titre n'est fourni : si une vidéo contient de la parole, ajouter une piste `<track kind="captions">`.
- **Lightbox** : `js/pages/lightbox.js` ne charge PhotoSwipe (CSS + 2 scripts) qu'au premier clic sur une image d'une galerie `.js-lightbox` ; sans JavaScript le lien ouvre l'image en grand.
- **Accueil** : sections ajoutées (diaporama atelier, comment ça marche, vidéo, réalisations, FAQ alimentée par la table `faqs` avec JSON-LD `FAQPage`, bandeaux Formation et WhatsApp). Les avis (`ProductReview` publiés) et témoignages ne s'affichent que s'il en existe ; aucune promotion ni compte à rebours. Gouttière du contenu : classe `.adjia-wrap` (16, 24, 32, 48 px selon la largeur, 1400 px maximum).
- **Formations** : `/formations` (JSON-LD `Course` pour les formations publiées, sinon `WebPage`), `/formations/{slug}`, voir `docs/FORMATIONS.md`.
- **Blog** : URL par slug (`/blog/{slug}`), `/blog/article/{id}` et `/blog/blog-details/{id}` redirigent en 301 ; recherche (`?q=`), filtre par mot-clé (`?tag=`), temps de lecture, JSON-LD `Article`, contenu assaini par `clean()`.
- Piège Windows : sur un système de fichiers insensible à la casse, `__('Page')` ou `__('Pagination')` chargent les fichiers `lang/fr/page.php` et `pagination.php` et renvoient un tableau ; les libellés de la pagination Amerce ont été renommés en conséquence.

### Scores Lighthouse après cette refonte (serveur de développement `php artisan serve`, sans OPcache ni compression)

Performance / Accessibilité / Bonnes pratiques / SEO.

| Page | Mobile | Bureau |
|---|---|---|
| Accueil | 56 / 100 / 100 / 100 | 87 / 100 / 100 / 100 |
| /formations | 69 / 96 / 100 / 100 | 96 / 97 / 100 / 100 |

Le temps de réponse du document (1,2 à 1,5 s) domine : il correspond à la mesure « serveur de développement » du tableau du haut (accueil mobile 56 avant cette refonte). Les mesures « comme en production » (OPcache, gzip) sont à refaire sur l'hébergement final. L'accessibilité de /formations à 96-97 provenait d'un contraste insuffisant (texte blanc sur le vert WhatsApp, gris sur encart teinté) corrigé ensuite dans `adjia.css` (texte foncé sur #25D366) ; à confirmer par une nouvelle mesure.

## Limites connues

- Le score de performance mobile de l'accueil dépend du travail JavaScript du thème (jQuery, Bootstrap, Swiper, plusieurs carrousels) : un gain supplémentaire demanderait de remplacer ces bibliothèques ou de réduire le nombre de carrousels de la page.
- La page `/services` utilisait une image du dossier `uploaded_files/about_us_page` absente de la base locale : elle est remplacée par une photo de l'atelier (`config/atelier.php`).

## Rapport Lighthouse du 6 décembre 2026 (mobile, production) : corrections

Mobile : performance 93, accessibilité 97, bonnes pratiques 96, SEO 100, navigation par agents 2/3.

- **LCP 2,4 s (2,3 s de délai de chargement de l'image)** : l'image principale de l'accueil est maintenant préchargée dans le `<head>` (`rel="preload" as="image"` avec `imagesrcset`, une version mobile et une version bureau selon `media`), donc téléchargée en parallèle des feuilles de style. Le candidat 768 px (au lieu de 720) évite que Chrome choisisse la variante 960 px sur un écran de 412 px à densité 1,75 : image plus légère.
- **Feuilles bloquantes** : `drift-basic.min.css` et `pages/shop.css` (utilisées bien plus bas dans la page : zoom du produit à la une, cartes produit) sont chargées sans bloquer l'affichage (`media="print"` puis `all`, avec repli `<noscript>`).
- **Contraste** : `.text-primary` passe de `#986848` (4,45:1 sur `#f7f7f7`) à `#85583a` (5,6:1).
- **Erreur console `PhotoSwipeLightbox is not defined`** : `zoom.js` ignore l'agrandissement quand PhotoSwipe n'est pas chargé (accueil).
- **`llms.txt`** : fichier `public/llms.txt` (Markdown, titre H1, pages clés, contact) pour l'audit « navigation par agents ». Le domaine y est écrit en dur (`adjiacompany.com`) : à adapter si le domaine change.
- **Non traité** (gains marginaux) : CSS et JS inutilisés (32 et 59 Ko), 148 éléments animés (effets d'apparition), une image desktop masquée téléchargée aussi sur mobile (variante 640 px). L'ancien logo PNG et ses 9,6 Ko d'économie disparaissent avec le nouveau logo (étape `AdjiaLogoSeeder`).

## Rapport Lighthouse du 6 décembre 2026 (page Nos réalisations) : corrections

Bureau : performance 96, accessibilité 96, bonnes pratiques 100, SEO 100.

- **Contraste** : les étiquettes de catégorie des cartes vidéo (`.video-card-tag`) passent de `#986848` à `#85583a` (5,4:1 sur leur fond teinté).
- **LCP chargé en différé** : les 4 photos de la section « Photos de l'atelier » sont chargées immédiatement (la première en priorité haute) ; l'une d'elles, en `loading="lazy"`, était l'élément LCP.
- **Liens identiques** : chaque lien « Télécharger la vidéo » a un nom accessible propre (`aria-label` avec le titre de la vidéo).
- **Logo de l'en-tête** : affiché en 50×56 px, il pesait 37 Ko (fichier de 480 px) ; il est servi en WebP 112 et 224 px (`srcset`), environ 1 à 4 Ko.
- **Non traité** : sous-titres des vidéos (pas de transcription disponible : ne pas ajouter de piste vide, ce serait un faux signal), `showcase.css` bloquant (70 ms), affiches vidéo légèrement trop grandes (13 Ko), CSS et JS inutilisés.
