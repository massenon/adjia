# Catalogue ADJIA : règles de rédaction, de classement et mode d'emploi

Ce document décrit comment le catalogue est construit, comment y ajouter un produit et quels prix restent à valider par le client.

## 1. Où se trouve quoi

| Élément | Fichier |
|---|---|
| Rédaction des fiches (AIDA, FAB, StoryBrand), méta, fiche technique | `app/Support/Catalog/ProductCopy.php` |
| Règles de classement par mots-clés | `app/Support/Catalog/ProductClassifier.php` |
| Marques « occasions » | `app/Support/Catalog/CatalogBrands.php` et clé `marques` de `database/data/adjia_catalogue.php` |
| Produits hérités : titres, accroches, gabarits d'arguments, doublons | `database/data/adjia_catalogue.php` |
| Prix et images retenus pour chaque produit hérité | `database/data/adjia_catalogue_snapshot.php` |
| Produits ADJIA rédigés à la main (enseignes, trophées) et 10 produits déjà actifs | `database/data/adjia_products.php` |
| Reconstruction complète, idempotente | `php artisan db:seed --class=AdjiaCatalogRebuildSeeder` |
| Tests | `tests/Feature/Catalog/` |

Le seeder `AdjiaCatalogRebuildSeeder` enchaîne : catégories (`AdjiaCatalogSeeder`, 12 catégories actives), produits hérités réécrits et réactivés, produits ADJIA (`AdjiaProductsSeeder`), doublons mis à `Status=0`, marques et étiquettes en français. Il peut être relancé autant de fois que nécessaire : il met à jour sans créer de doublon et ne supprime rien. Sauvegardez la base avant le premier lancement en production.

## 2. Règles de classement

Elles sont évaluées dans cet ordre sur le titre sans accents ni majuscules ; la première qui correspond l'emporte.

| Ordre | Mots-clés dans le titre | Catégorie |
|---|---|---|
| 1 | horloge | 5 Horloge murale |
| 2 | porte-clés, porte clef | 7 Porte-clés |
| 3 | coque, pochette | 6 Pochette |
| 4 | trophée, cristal, récompense | 16 Trophées |
| 5 | enseigne, signalétique, QR, roll-up, plaque professionnelle, numéros de chambre | 8 Enseigne |
| 6 | cadre calendrier, date importante, anniversaire de mariage, plaque | 15 Cadre calendrier et plaques d'anniversaire |
| 7 | calendrier, photo de table | 9 Photos et calendriers de table |
| 8 | lampe, veilleuse, LED, lumière | 14 Lumière LED |
| 9 | cadre couple | 12 Cadre couple |
| 10 | tableau, arbre de vie, arbre généalogique, panneau | 13 Tableau |
| 11 | mural, murale, infini, mot, love, cadre familial | 11 Décoration murale |
| défaut | (aucun) | 1 Décoration 3D personnalisée |

Les règles ont été vérifiées visuellement sur des planches-contacts de toutes les photos, et appliquées au titre français réécrit (pas au titre d'origine, souvent trompeur : un « banc à schnaps avec verres » n'est pas un trophée). Choisissez donc le titre d'un nouveau produit pour qu'il tombe dans la bonne catégorie. Le test `CatalogDataTest` vérifie que chaque produit est dans la catégorie que ses règles désignent.

## 3. Règles de rédaction

- Titre court (70 caractères maximum), en français, sans mots-clés empilés, sans nom de vendeur ni de marketplace, sans barre verticale.
- Slug SEO déduit du titre (`Str::slug`), unique.
- Description au format AIDA : une accroche qui capte l'attention (Attention), trois arguments « caractéristique : bénéfice » (Intérêt et Désir, méthode FAB), le parcours en trois étapes avec ADJIA comme guide (StoryBrand : le client est le héros), puis l'appel à l'action WhatsApp.
- Aucune preuve sociale inventée : ni avis, ni notes, ni chiffres de ventes, ni « clients satisfaits ». Seuls des faits vérifiables (fabrication en atelier à Abomey-Calavi, personnalisation, devis).
- Méta description de 155 caractères maximum. Le prix n'y figure que s'il est validé.
- Stock « fabrication sur commande » : 999. Marque cohérente avec l'occasion : anniversaire, mariage, Saint-Valentin, décoration, personnalisés, enseignes, trophées.
- Colonnes `en_` et `fr_` identiques (le site est entièrement en français).
- Photos : uniquement des fichiers du dossier `public/uploaded_files/product_image` fournis par le client ou issus des photos de l'atelier. Aucune image copiée depuis un site tiers. Au tri, les visuels hors sujet (infographies de marketplace, montages avec mention d'un vendeur ou d'un nombre de modèles) ont été écartés des fiches.

## 4. Ajouter un produit

1. Déposez les photos (5 maximum, 1400 px de large, JPEG) dans `public/uploaded_files/product_image`, nommées d'après le slug : `mon-produit-1.jpg`, `mon-produit-2.jpg`. Le script `database/data/prepare_product_images.py` fait ce travail à partir d'un dossier de photos.
2. Pour une enseigne ou un trophée : ajoutez une entrée dans `nouveaux` de `database/data/adjia_products.php` (slug, nom, catégorie, marque, prix, accroche, atouts, fiche, méta, nombre d'images).
3. Pour un autre produit : choisissez un gabarit existant dans `gabarits` de `database/data/adjia_catalogue.php` (ou créez-en un), ajoutez la ligne dans `produits`, puis son prix et ses images dans `adjia_catalogue_snapshot.php`.
4. Lancez `php artisan db:seed --class=AdjiaCatalogRebuildSeeder`, puis `vendor/bin/phpunit tests/Feature/Catalog`.
5. Sans seeder, vous pouvez créer le produit dans l'administration : le stock doit être 999 et la description suivre la structure du point 3.

Quand un prix est confirmé : modifiez-le dans l'administration (ou dans le fichier `snapshot` pour qu'il survive aux relances) et passez « à partir de » à 0 s'il s'agit d'un prix ferme. Le seeder le fait tout seul pour tout prix différent de 10 000 : le prix apparaît alors dans la méta description.

## 4 bis. Produits « sur demande » et ordre de la boutique

- **Prix 0 = sur demande** (`Product::isOnRequest()`). La fiche, la carte, le comparateur, les favoris et l'assistant de chat affichent « Sur demande » ; le panier et l'achat direct refusent le produit (réponse 422), il n'est donc jamais gratuit. Seuls « Demander un devis » et WhatsApp sont proposés ; la fiche n'émet pas d'`offers` JSON-LD. Un produit sur demande n'est jamais choisi comme produit vedette de l'accueil.
- Dans `adjia_products.php` : `prix => 0` ; `nouvelles` = nombre d'images `{slug}-vN.jpg` extraites des vidéos (affichées avant les anciennes `{slug}-N.jpg`, 5 au total) ; `rang` = place dans la boutique (1 = le plus récent ; le tri « Nouveautés » est décroissant sur `created_at`, fixé à `ordre_depuis` moins `rang` minutes).
- Images extraites des vidéos : `database/data/prepare_nouveaux_medias.py` (voir `docs/REALISATIONS.md`).
- Décembre 2026 : trophée acrylique imprimé 25 000 (nouveau), trophée acrylique 15 000, enseignes extérieures 3D lumineuse, creusée et 3D non lumineuse (sur demande), enseigne drapeau 200 000, figurine 20 000 (nouveau), enseigne intérieure circulaire 60 cm 65 000, signalétique de direction à partir de 7 000, plaques professionnelles A4 20 000 et A3 30 000 (nouveau), trophée cristal 35 000.

## 5. Prix à valider par le client

Le prix de 10 000 FCFA est un prix provisoire de l'import des annonces ; aucun nouveau prix n'a été inventé. Ces produits sont actifs avec `price_from = 1` (affichage « à partir de ») et une fiche technique « Tarif : sur devis, confirmé sur WhatsApp avant fabrication ». **57 produits sont concernés :**

| Id | Catégorie | Produit |
|---|---|---|
| 1 | Décoration 3D personnalisée | Décoration cœur géométrique en cuivre, prénoms et date |
| 2 | Décoration 3D personnalisée | Banc à verres à shot en bois gravé, verres inclus |
| 63 | Décoration 3D personnalisée | Dessous de verre en bois ajouré, prénoms et date |
| 70 | Décoration 3D personnalisée | Livre d’or de mariage alternatif en cercle de cœurs |
| 71 | Décoration 3D personnalisée | Livre d’or de mariage en cœur, boîte à messages en bois |
| 4 | Horloge murale personnalisée | Horloge murale en bois, chiffres et fissure dorée |
| 5 | Horloge murale personnalisée | Horloge murale grande tranche de bois d’olivier |
| 69 | Horloge murale personnalisée | Horloge murale en bois, chiffres romains dorés |
| 74 | Horloge murale personnalisée | Horloge murale en bois ajourée, grand format |
| 75 | Horloge murale personnalisée | Horloge murale carrée en bois et métal noir |
| 76 | Horloge murale personnalisée | Horloge murale arbre en métal découpé |
| 77 | Horloge murale personnalisée | Horloge murale noire, chiffres romains dorés |
| 36 | Photos et calendriers de table | Calendrier de table lumineux en cœur, date de mariage |
| 47 | Photos et calendriers de table | Calendrier de table lumineux avec photo de couple |
| 58 | Photos et calendriers de table | Calendrier photo de table lumineux en acrylique |
| 61 | Photos et calendriers de table | Calendrier de table en acrylique, cœurs mariés |
| 3 | Décoration murale personnalisée | Infini en bois à poser, prénoms et date du mariage |
| 16 | Décoration murale personnalisée | Cadre familial avec cœurs et prénoms |
| 18 | Décoration murale personnalisée | Infini 3D à poser, prénoms en couleur |
| 19 | Décoration murale personnalisée | Infini mural, prénoms du couple |
| 21 | Décoration murale personnalisée | Cœur infini à poser, prénoms du couple |
| 42 | Décoration murale personnalisée | Décoration murale cœur infini, prénoms du couple |
| 44 | Décoration murale personnalisée | Mot en bois personnalisé « Parrain » et prénom |
| 49 | Décoration murale personnalisée | Décoration murale infini et colombes en métal |
| 50 | Décoration murale personnalisée | Décoration à poser, couple et signe infini |
| 54 | Décoration murale personnalisée | Infini en bois pour noces d’or, avec vase |
| 57 | Décoration murale personnalisée | Mot LOVE en bois, prénoms gravés |
| 62 | Décoration murale personnalisée | Décoration murale carte du monde en bois, couple |
| 13 | Cadre couple personnalisé | Cadre couple, mains enlacées en relief |
| 14 | Cadre couple personnalisé | Cadre couple, dessin au trait noir |
| 41 | Cadre couple personnalisé | Cadre couple en cœur, mains entrelacées |
| 52 | Cadre couple personnalisé | Cadre couple, silhouette noire sous cadre doré |
| 64 | Cadre couple personnalisé | Cadre couple en cœur, jours d’amour gravés |
| 15 | Tableau personnalisé | Tableau arbre de vie avec prénoms |
| 17 | Tableau personnalisé | Arbre de vie en cercle, prénoms de la famille |
| 55 | Tableau personnalisé | Cadre arbre généalogique en bois, prénoms |
| 60 | Tableau personnalisé | Panneau en bois, cœur et date, relief superposé |
| 22 | Lumière LED personnalisée | Lampe infinity photo, base en bois |
| 23 | Lumière LED personnalisée | Lampe LED cœur floral, prénoms gravés |
| 24 | Lumière LED personnalisée | Lampe LED illusion 3D, cœurs et prénoms |
| 25 | Lumière LED personnalisée | Veilleuse infini en bois, nom gravé |
| 26 | Lumière LED personnalisée | Lampe cœur et photo, message gravé |
| 29 | Lumière LED personnalisée | Veilleuse cœur 3D gravée « Love » |
| 30 | Lumière LED personnalisée | Lampe portrait de couple gravé d’après photo |
| 32 | Lumière LED personnalisée | Lampe portrait au trait gravé d’après photo |
| 34 | Lumière LED personnalisée | Veilleuse portrait de couple, gravée sur acrylique |
| 35 | Lumière LED personnalisée | Lampe cœur photo, télécommande et couleurs |
| 37 | Lumière LED personnalisée | Veilleuse illustrée couple et ballons-cœurs |
| 43 | Lumière LED personnalisée | Lampe cadre photo LED, texte gravé |
| 6 | Cadre calendrier personnalisé | Plaque cœur acrylique, 70 ans de mariage |
| 8 | Cadre calendrier personnalisé | Plaque cœur acrylique, cadeau pour la mère du marié |
| 9 | Cadre calendrier personnalisé | Plaque cœur lumineuse, noces de diamant |
| 10 | Cadre calendrier personnalisé | Plaque acrylique arche fleurie, noces d’argent |
| 12 | Cadre calendrier personnalisé | Cadre calendrier en bois, prénoms et date |
| 51 | Cadre calendrier personnalisé | Cadre calendrier acrylique, date importante et prénoms |
| 66 | Cadre calendrier personnalisé | Plaque acrylique carrée, noces d’or |
| 68 | Cadre calendrier personnalisé | Plaque cœur lumineuse, noces d’or |

Autres prix conservés tels quels depuis la production, à confirmer car ces produits n'avaient jamais été validés en ligne (3 000 FCFA pour une horloge ou une décoration murale paraît bas, et 6 998 FCFA est atypique) :

| Id | Prix en base | Produit |
|---|---|---|
| 82 | 3000 FCFA | Porte-clés inox « On t’aime Maman », gravé |
| 83 | 3000 FCFA | Porte-clés photo en inox brossé |
| 85 | 3000 FCFA | Porte-clés photo double face en inox |
| 87 | 3000 FCFA | Porte-clés gravé pour papa, en inox |
| 88 | 3000 FCFA | Porte-clés puzzle « nouvelle maison », set de deux |
| 90 | 3000 FCFA | Porte-clés lettre en résine, papillon et pampille |
| 91 | 3000 FCFA | Porte-clés initiale en résine pailletée |
| 92 | 3000 FCFA | Horloge murale minimaliste en métal noir |
| 93 | 7000 FCFA | Horloge murale géométrique en métal noir |
| 94 | 7000 FCFA | Horloge murale découpée à votre prénom |
| 96 | 25000 FCFA | Décoration murale géométrique en métal noir |
| 97 | 7000 FCFA | Porte-clés photo rond par sublimation |
| 98 | 3000 FCFA | Porte-clés acrylique photo personnalisé |
| 99 | 3000 FCFA | Triptyque mural arbre en métal découpé |
| 100 | 6998 FCFA | Triptyque mural zèbre en métal découpé |
| 101 | 3000 FCFA | Décoration murale zèbre en métal découpé |
| 103 | 2000 FCFA | Porte-clés acrylique gravé à votre prénom |
| 105 | 3000 FCFA | Porte-clés acrylique à initiales et pampilles |
| 106 | 7500 FCFA | Pochette de téléphone avec votre photo |

## 6. Limites connues

- Catégorie 6 (pochettes et coques) : 2 produits et 8 images, sous l'objectif de 10. Aucune autre photo exploitable dans le dossier (les photos restantes portent des badges « 200 / 400 smartphones » de vendeur). Il faut fournir 2 à 7 photos de coques ou pochettes réalisées par l'atelier, de préférence de 2 ou 3 modèles différents.
- Catégorie 16 (trophées) : 3 produits pour 14 images. Pour atteindre 4 produits, il faut de nouvelles photos de trophées (bois, verre gravé).
- Environ 90 fichiers du dossier ne sont référencés par aucune ligne (photos d'annonces supprimées de la base) : horloges (ovale, géométrique en bois, arbre et papillons, métal abstrait), porte-clés (bois « Votre texte », résine fleurs séchées, photo découpée, initiales à pampilles) et lampes infini. Beaucoup sont des infographies de vendeur inutilisables ; les autres peuvent servir à créer de nouveaux produits en suivant le point 4.
- Les produits « doublons » (Status=0) gardent leurs anciens titres : ils sont masqués et absents du sitemap.
