# Nos réalisations et page Services

## Page `/nos-realisations` (`realisations.index`)

- Vue `front/pages/realisations/index.blade.php`, contrôleur `Frontend/RealisationController`, routes `routes/realisations.php`.
- Filtres par catégorie (enseignes, trophées et plaques, décoration, autres ; seules les catégories non vides s'affichent) : `public/frontend/amerce/js/pages/realisations.js`, boutons `aria-pressed`, zone `role="status"`, sans rechargement.
- Grille de photos à cases de même ratio, lightbox PhotoSwipe (`pages/lightbox.js`, chargé au premier clic ; les éléments filtrés sortent du diaporama), légendes.
- Vidéos : composant `<x-front.video-card>` (`preload="none"`, aucune lecture automatique, affiche chargée à l'approche du viewport).
- Témoignages vidéo : une réalisation dont `citation` ou `client_nom` est renseigné passe dans la section « Ils nous ont fait confiance » ; la carte n'affiche citation, nom et fonction que s'ils existent. Le seeder ne remplit jamais ces champs.
- SEO : `seo_settings` slug `realisations` (`AdjiaContentSeeder`), JSON-LD `CollectionPage`, `BreadcrumbList` et un `VideoObject` par vidéo publiée (name, description, thumbnailUrl, uploadDate, contentUrl), présente dans `sitemap.xml`, entrée « Réalisations » du menu dynamique (seeder idempotent), liens dans le pied de page et le menu.

## Données

Table `realisations` (migration `2026_11_20_000002`) : type photo|video, titre, slug, description, fichier (chemin public ou URL https), affiche, largeur, hauteur, catégorie, client_nom, client_fonction, citation, publie, ordre. Modèle `App\Models\Realisation`.

`php artisan db:seed --class=RealisationsSeeder` (appelé par `AdjiaContentSeeder`) importe 13 vidéos (versions web `uploaded_files/atelier/videos/web/*.mp4`, affiches `videos/posters`) et 2 photos d'atelier (les 2 autres photos de la section viennent de `RealisationsAtelierSeeder`), titrées « Réalisation ADJIA : … ». Idempotent : un slug existant n'est jamais modifié. Les vidéos 01 et 09 sont deux prises du même sujet.

`RealisationsNouveautesSeeder` ajoute les 29 vidéos de décembre 2026 (numéros 14 à 42, de la plus récente à la plus ancienne) **en tête** de la liste : les réalisations existantes sont décalées une seule fois. Titres sans nom de client. Fichiers, affiches et `database/data/nouveaux_medias.json` : `python database/data/prepare_nouveaux_medias.py <dossier_livraison> public/uploaded_files` (ffmpeg requis). Étape « référence » de `adjia:deployer-donnees` : relançable sans risque.

Versions web : MP4 H.264, 720 px maximum, `faststart`, créées avec ffmpeg dans `public/uploaded_files/atelier/videos/web/` ; les originaux sont conservés.

## Administration (menu Contenu > Réalisations)

CRUD complet en français (`routes/admin/realisations.php`, permissions `cms-list|create|edit|delete`) : liste, création, édition, suppression avec confirmation, ordre (haut/bas), publier/masquer. Envois : photo JPG/PNG/WebP 8 Mo (ré-encodée par GD), vidéo MP4/WebM 100 Mo (type MIME réel vérifié), affiche 4 Mo, ou URL https d'une vidéo. Fichiers stockés dans `public/uploaded_files/realisations` sous un nom aléatoire ; seuls ces fichiers sont supprimés (jamais les médias d'atelier). Les envois de vidéos dépendent de `upload_max_filesize` et `post_max_size` de PHP.

## Page `/services`

Hero avec photo d'atelier, bande de chiffres comptés en base (5 services, catégories actives, produits actifs, vidéos publiées), cinq blocs alternés alimentés par `config/adjia-services.php` (avantages, matériaux, applications, photo et vidéo d'atelier), étapes, matériaux, produits et catégories (maillage), FAQ de la table `faqs` avec JSON-LD `FAQPage`, CTA ouvrant la modale (voir `docs/DEVIS.md`). Ancres conservées : `#impression`, `#impression-a-la-demande`, `#decoupe-laser-co2`, `#decoupe-cnc`, `#gravure-marquage`. Styles : `public/frontend/amerce/css/pages/showcase.css`.

## Tests

`php vendor/bin/phpunit tests/Feature/Realisations tests/Feature/Services`

## Clients affichés : « Ils nous ont fait confiance »

La page d'accueil (juste avant le bandeau « De l'idée à la pose ») liste jusqu'à 24 clients, un visuel par client, avec lien vers `/nos-realisations#temoignages`. Elle lit le champ **Nom du client** des réalisations vidéo publiées ; sans aucun nom renseigné, la section n'apparaît pas. Ces mêmes réalisations passent aussi dans la section « Ils nous ont fait confiance » de la page Réalisations.

`RealisationsClientsSeeder` renseigne 24 réalisations (20 clients distincts) avec le nom lu **sur l'enseigne, la plaque ou le trophée** : Urban Technology, Imane Délices, New Horizon, Queens Beauty, Koïnonia, Booda Company, Gbelidji Consulting, Kim'Ola Mode, Resto Canne à Sucre, Lys Coaching, AjeTEC Bohicon, Ets Baraka Global, Esther's Fashion, PRIMAC, Flore2Hans, HLAB Hydro Laboratoire, Lickotech, Eloria Mode, Perfume House by Abeke 229, Fusion Studio (voir `RealisationsClientsSeeder::CLIENTS`).

- Aucun nom de personne (les noms gravés sur les trophées sont ignorés), aucune citation, aucun logo inventé.
- **À faire valider par ADJIA** : l'accord de chaque client pour être cité. Pour retirer un client : vider son « Nom du client » dans l'administration (le seeder ne remplit que les champs vides).
- Étape « référence » de `adjia:deployer-donnees` (après le contenu) ; sur un site déjà en ligne : `php artisan db:seed --class=RealisationsClientsSeeder --force`.

## Livraison « newatelier » (décembre 2026)

- **Section « Photos de l'atelier et de nos fabrications » : 4 photos.** `RealisationsAtelierSeeder` retire les 4 dernières des 6 photos d'origine (équipe, sac à main 1, 2 et enseigne terminée) et ajoute 2 images extraites de vidéos (pose d'une enseigne imprimée, assemblage de lettres dorées), placées en premier. Les fichiers retirés restent sur le disque : d'autres pages les utilisent.
- **4 vidéos de plus** (réalisations 43 à 46, en tête de « Nos réalisations en vidéo ») : enseigne imprimée HLAB, pose de nuit d'une enseigne lumineuse, enseigne circulaire dorée Perfume House, lettres lumineuses Fusion Studio. Seule la pose de nuit n'a pas de nom de client lisible.
- Fichiers générés par `python database/data/prepare_nouveaux_medias.py <newsproduct> public/uploaded_files --livraison2` (dossier `newatelier` à côté de `newsproduct`) ; manifestes `nouveaux_medias.json` et `nouvelles_photos.json`.
- Mise en ligne : envoyer `public/uploaded_files/atelier/` (2 photos `atelier-adjia-pose-enseigne-imprimee.jpg`, `atelier-adjia-assemblage-lettres-dorees.jpg`, vidéos `web/` et affiches `posters/` n° 43 à 46), puis `php artisan db:seed --class=RealisationsNouveautesSeeder --force`, `--class=RealisationsAtelierSeeder --force` et `--class=RealisationsClientsSeeder --force`.

