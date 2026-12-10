# Mise en production du site ADJIA Company

Guide pas à pas pour un administrateur système débutant. Il couvre un **hébergement mutualisé Apache avec cPanel** et un **serveur dédié ou VPS avec Nginx**. Rien ne se déploie tout seul : chaque commande ci-dessous est à taper, dans l'ordre, par une personne.

Deux commandes du projet sécurisent l'opération :

| Commande | Rôle |
|---|---|
| `php artisan adjia:deployer-donnees --dry-run` puis `php artisan adjia:deployer-donnees` | Installe les données nécessaires (permissions, plan comptable, catalogue...). Voir la section 7. |
| `php artisan adjia:verifier-production` | Contrôle l'installation (lecture seule) : `OK`, `INFORMATION`, `AVERTISSEMENT` ou `BLOQUANT`. Code de sortie 1 s'il y a un point bloquant. Options : `--strict` (les avertissements deviennent bloquants), `--json`. |

> **Règle d'or : sauvegardez avant d'agir** (section 15). Une sauvegarde de la base et des fichiers envoyés doit exister, être récente et avoir été testée avant toute migration ou tout déploiement de données.

---

## 1. Prérequis du serveur

| Élément | Exigence |
|---|---|
| PHP | **8.2 ou plus** (les dépendances verrouillées l'exigent ; 8.3 est utilisé en développement) |
| Extensions PHP | `bcmath`, `gd`, `mbstring`, `pdo_mysql`, `zip`, `intl`, `openssl`, `curl`, `fileinfo`, `xml`, `exif` (la commande de contrôle les vérifie) |
| Base de données | MySQL 5.7+ ou MariaDB 10.3+, encodage `utf8mb4` |
| Composer | version 2 (installation des bibliothèques PHP) |
| Node.js | **Seulement pour reconstruire** les fichiers `front.min.css` et `front.min.js` (voir la section 6). Inutile sur le serveur si ces fichiers sont envoyés tels quels. |
| HTTPS | **Obligatoire** (section 5) |
| Planificateur | Accès au `cron` (section 11) |
| Réglages PHP conseillés | `memory_limit` 256M, `upload_max_filesize` et `post_max_size` 64M (vidéos de réalisations), `max_execution_time` 60, OPcache activé |

Sous cPanel : **Sélectionner la version de PHP** (ou « MultiPHP Manager ») pour choisir PHP 8.2+ et cocher les extensions ; **MultiPHP INI Editor** pour les limites.

Sur un VPS Debian/Ubuntu (exemple) :

```bash
sudo apt install nginx mysql-server php8.3-fpm php8.3-cli php8.3-mysql php8.3-bcmath php8.3-gd php8.3-mbstring \
  php8.3-zip php8.3-intl php8.3-curl php8.3-xml php8.3-exif unzip git composer
```

---

## 2. Arborescence et dossier racine (DocumentRoot)

Le serveur web ne doit servir **que le dossier `public/`**. Tout le reste (`.env`, `app/`, `storage/`, `vendor/`) doit rester inaccessible depuis Internet.

```
/home/UTILISATEUR/adjia/            <- le projet (hors du dossier web)
├── app/  bootstrap/  config/  database/  docs/  resources/  routes/  tools/  vendor/
├── storage/                        <- inscriptible par le serveur web
├── bootstrap/cache/                <- inscriptible par le serveur web
├── .env                            <- secrets, JAMAIS dans Git ni dans public/
└── public/                         <- DocumentRoot
    ├── index.php  .htaccess
    ├── frontend/  admin/  assets/  ...
    └── uploaded_files/             <- images et vidéos envoyées (hors Git, voir la section 9)
```

**cPanel** : *Domaines* > *Gérer* le domaine > *Racine du document* : indiquer `adjia/public`. Si l'hébergeur impose `public_html`, deux solutions : créer un sous-domaine dont la racine est `adjia/public`, ou remplacer `public_html` par un lien symbolique vers `adjia/public` (`ln -s ~/adjia/public ~/public_html`, après avoir sauvegardé l'ancien dossier). **Ne jamais copier le projet entier dans `public_html`** : `.env` deviendrait téléchargeable.

**Nginx** (VPS), à adapter (domaine, version de PHP-FPM) :

```nginx
server {
    listen 80;
    server_name www.exemple-adjia.bj exemple-adjia.bj;
    return 301 https://www.exemple-adjia.bj$request_uri;
}
server {
    listen 443 ssl http2;
    server_name www.exemple-adjia.bj;
    root /var/www/adjia/public;
    index index.php;
    client_max_body_size 64M;

    ssl_certificate     /etc/letsencrypt/live/www.exemple-adjia.bj/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/www.exemple-adjia.bj/privkey.pem;

    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    # HSTS : à activer seulement quand HTTPS fonctionne partout
    # add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
    location ~* \.(webp|jpe?g|png|svg|woff2?|ttf|css|js)$ { expires 1y; access_log off; }
}
```

Le fichier `public/.htaccess` du projet gère Apache (réécriture, compression, cache navigateur, en-têtes `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`). Il ne sert à rien sous Nginx : reprendre la configuration ci-dessus.

---

## 3. Récupérer le code et installer les bibliothèques

```bash
cd /home/UTILISATEUR
git clone URL_DU_DEPOT adjia        # ou envoyer l'archive du projet
cd adjia
git checkout refonte-adjia           # la branche livrée (ou le tag de version indiqué)
composer install --no-dev --optimize-autoloader
```

`--no-dev` exclut les outils de test ; `--optimize-autoloader` accélère le chargement. **Ne lancez jamais `php artisan test` sur le serveur de production** : la suite de tests écrit dans une base de test.

Les fichiers `public/frontend/amerce/css/front.min.css` et `public/frontend/amerce/js/front.min.js` sont versionnés : rien à compiler si les sources n'ont pas changé.

---

## 4. Fichier `.env` de production

```bash
cp .env.example .env
nano .env          # ou l'éditeur de fichiers de cPanel
```

Voici le contenu à renseigner. **Toutes les valeurs sont vides ici : aucune clé n'est jamais écrite dans la documentation ni dans Git.** Les clés secrètes s'obtiennent dans les tableaux de bord des prestataires.

```dotenv
# --- Application ---------------------------------------------------------------
APP_NAME="ADJIA Company"
APP_ENV=production                 # DOIT valoir production
APP_DEBUG=false                    # DOIT valoir false (sinon les erreurs montrent des informations sensibles)
APP_URL=                           # https://www.votre-domaine.bj  (HTTPS obligatoire, sans « / » final)
APP_KEY=                           # généré par « php artisan key:generate » ; à conserver, ne jamais changer ensuite
APP_DEMO=false                     # le mode démonstration bloque les enregistrements publics : doit rester false

# --- Journaux -------------------------------------------------------------------
LOG_CHANNEL=daily                  # un fichier par jour, 14 jours conservés (« stack » grossit sans fin)
LOG_LEVEL=warning
LOG_DEPRECATIONS_CHANNEL=null

# --- Base de données ------------------------------------------------------------
DB_CONNECTION=mysql
DB_HOST=                           # souvent 127.0.0.1 ou localhost
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

# --- Cache, sessions, file d'attente ---------------------------------------------
CACHE_DRIVER=file
SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true         # cookies réservés à HTTPS
QUEUE_CONNECTION=sync              # sync = aucun worker à gérer (voir la section 12)
BROADCAST_DRIVER=log
FILESYSTEM_DRIVER=local

# --- Courrier sortant (SMTP) -----------------------------------------------------
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=                 # adresse de votre domaine, ex. ne-pas-repondre@votre-domaine.bj
MAIL_FROM_NAME="ADJIA Company"

# --- Paiements : FedaPay ----------------------------------------------------------
FEDAPAY_PUBLIC_KEY=
FEDAPAY_SECRET_KEY=
FEDAPAY_ENV=live                   # sandbox pour les essais, live pour encaisser
FEDAPAY_WEBHOOK_SECRET=            # secret affiché lors de la création du webhook (section 13)

# --- Paiements : KKiaPay ----------------------------------------------------------
KKIAPAY_PUBLIC_KEY=
KKIAPAY_PRIVATE_KEY=
KKIAPAY_SECRET=                    # même valeur que dans le tableau de bord KKiaPay (en-tête du webhook)
KKIAPAY_SANDBOX=false              # true pour les essais

# --- Assistant de chat : mode IA, FACULTATIF ---------------------------------------
ANTHROPIC_API_KEY=                 # vide = l'assistant répond avec sa base de connaissances seulement

# --- Comptabilité --------------------------------------------------------------------
COMPTA_AUTO=true                   # false suspend la comptabilisation automatique (compta:generer rattrape)

# --- Connexion avec Google / Facebook (facultatif) -----------------------------------
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_CALLBACK_URL=               # https://www.votre-domaine.bj/compte/auth/google/callback
FACEBOOK_CLIENT_ID=
FACEBOOK_CLIENT_SECRET=
FACEBOOK_CALLBACK_URL=             # https://www.votre-domaine.bj/compte/auth/facebook/callback

# --- Divers (valeurs par défaut correctes ; ne les ajouter que si nécessaire) -------------
# BCRYPT_ROUNDS=10
# COOKIE_CONSENT_ENABLED=true
```

Les anciennes clés du thème d'origine (PayPal, Stripe, SSLCommerz, Razorpay, Mollie, Paystack, Instamojo, virement) **ne sont pas utilisées** par le site : ne les renseignez pas. Les écrans d'administration « Moyens de paiement » et « Réglages généraux » qui les affichent réécrivent `.env` ; si vous les utilisez, relancez ensuite `php artisan config:cache` (section 8).

Protégez le fichier : `chmod 640 .env`. Générez la clé **une seule fois** :

```bash
php artisan key:generate           # seulement si APP_KEY est vide
```

Changer `APP_KEY` plus tard déconnecte tous les utilisateurs et rend illisibles les données chiffrées.

---

## 5. HTTPS obligatoire

HTTPS n'est pas une option :

- la **caisse hors ligne** (PWA) repose sur un Service Worker, que les navigateurs refusent hors HTTPS ;
- les **cookies de session sécurisés** (`SESSION_SECURE_COOKIE=true`) ne sont envoyés qu'en HTTPS ;
- FedaPay et KKiaPay exigent des URL de retour et de webhook en HTTPS ;
- le **HSTS** impose HTTPS aux navigateurs.

Étapes : installer un certificat (cPanel : *SSL/TLS Status* > *Run AutoSSL* ; VPS : `sudo certbot --nginx -d www.votre-domaine.bj -d votre-domaine.bj`), vérifier que `https://votre-domaine` s'ouvre sans alerte, puis :

1. dans `public/.htaccess`, décommenter les deux lignes de **redirection http vers https** (Apache) ; sous Nginx, c'est le bloc `listen 80` de la section 2 ;
2. vérifier `APP_URL=https://...` et `SESSION_SECURE_COOKIE=true` dans `.env`, puis relancer les caches (section 8) ;
3. **seulement après plusieurs jours sans problème**, décommenter la ligne **HSTS** (`Strict-Transport-Security`) de `public/.htaccess` (ou de la configuration Nginx). Le navigateur refusera ensuite tout accès en http pendant un an : un certificat expiré rendrait alors le site inaccessible.

---

## 6. Reconstruire les bundles front (seulement si les sources changent)

Node.js n'est utile que si un fichier source (`css/styles.css`, `css/adjia.css`, `js/main.js`...) a été modifié. Sur le poste de développement :

```bash
npm ci
npm run build:front
```

puis envoyer `public/frontend/amerce/css/front.min.css` et `public/frontend/amerce/js/front.min.js` sur le serveur. La commande de contrôle avertit si un bundle est plus ancien que ses sources (« relancer `npm run build:front` »). Après un clonage Git, les dates des fichiers sont celles du clonage : si l'avertissement apparaît alors que rien n'a changé, `touch public/frontend/amerce/css/front.min.css public/frontend/amerce/js/front.min.js` le fait disparaître.

---

## 7. Base de données et données de référence

Choisissez le cas qui vous correspond.

### Cas A : le site existant garde sa base de production (cas normal)

Les nouvelles tables sont ajoutées à la base existante par les migrations, les anciennes ne sont pas supprimées.

```bash
cd /home/UTILISATEUR/adjia

# 1. SAUVEGARDE OBLIGATOIRE (section 15) : ne continuez pas sans elle.
mysqldump --single-transaction --routines -u UTILISATEUR -p NOM_BASE | gzip > ~/sauvegardes/avant-mise-en-production-$(date +%F-%H%M).sql.gz

# 2. Schéma : ajoute les tables des nouveaux modules (caisse, comptabilité, stock...).
php artisan migrate --status          # voir ce qui va être appliqué
php artisan migrate --force

# 3. Données : simulation d'abord, puis exécution.
php artisan adjia:deployer-donnees --dry-run
php artisan adjia:deployer-donnees --sauvegarde-faite
```

### Cas B : nouvelle base vide

Le thème d'origine a besoin de ses données (menus, pages, comptes...) que les migrations seules ne créent pas. **Importez d'abord une copie de la base de production** (`mysql -u UTILISATEUR -p NOM_BASE < copie-production.sql`), puis suivez le cas A. **N'utilisez jamais `php artisan db:seed` (DatabaseSeeder)** : il recrée des comptes de démonstration avec des mots de passe connus.

### Ce que fait `adjia:deployer-donnees`

La commande appelle `ProductionRolloutSeeder` : 14 étapes dans l'ordre des dépendances, **idempotentes** (les relancer ne change rien et ne crée aucun doublon ; c'est vérifié par un test automatique).

**Famille « référence »** (sans risque, rejouable à chaque mise à jour) :

| # | Seeder | Effet |
|---|---|---|
| 1 | `StockDefaultsSeeder` | unités (feuille, m², m, kg, L, pièce, rouleau) et emplacements Atelier et Magasin, s'ils manquent. Avant la caisse. |
| 2 | `StockPermissionsSeeder` | permissions `stock-*` et `achats-*` pour le rôle Super Admin |
| 3 | `ChatPermissionsSeeder` | permissions `chat-*` |
| 4 | `CrmPermissionsSeeder` | permissions `crm-*` |
| 5 | `FacturationPermissionsSeeder` | permissions de facturation |
| 6 | `CaissePermissionsSeeder` | permissions `caisse-*` et points de vente Atelier et Boutique (rattachés aux emplacements de l'étape 1) |
| 7 | `ComptaPermissionsSeeder` | permissions `compta-*` |
| 8 | `ComptaPlanComptableSeeder` | importe le plan comptable SYSCOHADA du client (`database/data/syscohada_plan_comptable.csv`) ; les sous-comptes personnalisés sont conservés. Avant l'étape 9. |
| 9 | `ComptaDefaultsSeeder` | journaux (VE, AC, BQ, CA, MM, OD, AN) et correspondances de comptes par défaut, sans toucher à celles déjà personnalisées |
| 10 | `LocalPaymentPlatformsSeeder` | moyens de paiement FedaPay, KKiaPay, WhatsApp, s'ils manquent |
| 11 | `ChatKbSeeder` | base de connaissances de l'assistant (articles « à valider » ; un article modifié n'est jamais écrasé) |

**Famille « contenu »** (ces étapes **remettent des valeurs de référence** : elles ne s'exécutent qu'**une seule fois**, la date est mémorisée dans le réglage `rollout_contenu_applique`) :

| # | Seeder | Effet |
|---|---|---|
| 12 | `AdjiaContentSeeder` | **remet** les réglages du site (nom, titres, téléphone d'appel, WhatsApp, e-mail, adresse, textes de newsletter, délai de livraison), la devise par défaut XOF (FCFA) en **supprimant les autres devises** (seules XOF, EUR et USD restent), les balises SEO des pages, les noms de menus et neuf FAQ. Crée aussi les 10 formations du tableau officiel (prix et durées affichés, voir docs/FORMATIONS.md ; sur un site déjà en ligne : `db:seed --class=FormationsSeeder`) et les 15 réalisations de base (13 vidéos, 2 photos) **absentes**, sans modifier les existantes (`FormationsSeeder`, `RealisationsSeeder`). |
| 12 bis | `AdjiaLogoSeeder` | **remet** les réglages `main_logo`, `footer_logo` et `favicon` sur le nouveau logo (copie de `public/frontend/amerce/images/logo/` vers `public/uploaded_files/`) ; les icônes de la caisse, l'icône tactile et `favicon.ico` sont des fichiers statiques du dépôt |
| 13 | `FrenchContentSyncSeeder` | recopie les colonnes `en_*` (le vrai texte français saisi par le client) vers `fr_*` pour les pages À propos, accueil, sliders, bannières et histoire de l'entreprise ; vide le texte arabe résiduel |
| 14 | `AdjiaCatalogRebuildSeeder` | reconstruit le catalogue (catégories et produits) : **voir la section 7 bis, à faire valider par le client avant l'exécution** |

Une seconde exécution ignore donc les étapes 12 à 14 (le message « ignoré : déjà appliqué » s'affiche) et **les retouches faites ensuite dans l'administration (prix, textes, réglages) survivent**. Pour rejouer volontairement le contenu : `php artisan adjia:deployer-donnees --forcer-contenu --sauvegarde-faite` (écrase les prix du catalogue et les réglages ci-dessus).

La commande **refuse de s'exécuter sans confirmation de sauvegarde** : elle pose la question ou exige `--sauvegarde-faite`.

### Seeders qui ne doivent JAMAIS tourner en production

La commande les liste à chaque exécution :

| Seeder | Pourquoi |
|---|---|
| `StockDemoSeeder`, `CrmDemoSeeder` | données fictives (articles, fournisseurs, 40 clients, opportunités) ; ils refusent de tourner hors des environnements `local` et `testing` |
| `RemoveDemoSocialProofSeeder` | **supprime** des témoignages et des avis. Il refuse volontairement de tourner hors `local` et `testing` pour qu'un avis réel ne soit jamais effacé par accident (sa liste est basée sur le texte arabe et les noms « William Smith » et « Roger Rover »). En production, les faux témoignages et les avis de ces comptes se suppriment **depuis l'administration**, après vérification un par un (la commande de contrôle signale les comptes de démonstration et le texte arabe). |
| `DatabaseSeeder`, `UserTableSeeder`, `AdminTableSeeder` | recréent les comptes du thème (`admin@gmail.com`, `user1` à `user4`, `superadmin@gmail.com`) avec des mots de passe publics connus |
| `RolesTableSeeder`, `ProductTableSeeder`, `PaymentPlatformsTableSeeder` | rôles, produits et passerelles de démonstration du thème d'origine |

---

## 7 bis. Effet sur le catalogue : à faire valider par le client AVANT de l'appliquer

L'étape 14 (`AdjiaCatalogRebuildSeeder`) change **ce que les visiteurs voient dans la boutique**. Rien n'est supprimé : tout peut être restauré depuis la sauvegarde. Voici ce qui se produit, pour la base de production importée (102 produits au départ, dont 10 actifs).

| Opération | Nombre | Détail |
|---|---|---|
| Catégories | 12 | toutes **actives**, renommées en français avec leur description et leur visuel (`categorie_adjia_0X.jpg`), identifiants 1, 5, 6, 7, 8, 9, 11, 12, 13, 14, 15 et 16. Les noms et slugs (adresses `/categorie/...`) changent : les anciennes adresses ne mènent plus aux mêmes pages. |
| Marques | toutes | les noms français des marques (« occasions » cadeaux) reprennent les noms anglais d'origine ; les 7 marques « occasions » (anniversaire, personnalisés, mariage, Saint-Valentin, décoration, enseignes, trophées) sont créées si elles manquent |
| Produits hérités **reclassés, retitrés, réécrits et réactivés** | 73 | nouveau titre français (70 caractères au plus), nouveau slug, description rédigée (accroche, arguments, parcours en trois étapes, appel WhatsApp), méta SEO, catégorie selon les règles de `docs/CATALOGUE.md`, marque, photos retenues, **Status = 1 (visibles)**. Répartition : catégorie 1 : 5, 5 : 10, 6 : 1, 7 : 8, 9 : 4, 11 : 16, 12 : 5, 13 : 4, 14 : 12, 15 : 8 |
| Prix de ces 73 produits | 73 | **remis au prix de référence** du fichier `database/data/adjia_catalogue_snapshot.php` (ce sont les prix de l'import ; aucun prix n'est inventé). **57 produits portent le prix provisoire de 10 000 FCFA** de l'import : ils s'affichent « **à partir de** » avec la mention « Tarif sur devis, confirmé sur WhatsApp avant fabrication ». **Le client doit confirmer ces prix** (liste en section 5 de `docs/CATALOGUE.md`). |
| Produits ADJIA ajoutés | 18 | enseignes et trophées rédigés à la main, avec leurs photos (`<slug>-N.jpg`, à envoyer, section 9) |
| Produits déjà actifs, réécrits | 10 | nouveau texte, marque et catégorie cohérentes ; leur prix et leurs photos sont conservés |
| **Doublons désactivés** | 19 | `Status = 0` (masqués et absents du sitemap, **jamais supprimés**) : identifiants 7, 11, 20, 28, 31, 33, 38, 39, 40, 45, 46, 48, 53, 56, 59, 65, 67, 73 et 89 (même photo principale qu'un autre produit, ou variante quasi identique). Ils gardent leur ancien titre. |
| Stock | | « fabrication sur commande » : quantité 999 sur les produits réécrits, pour ne jamais afficher « rupture » |
| Étiquettes | 2 | `NEW` devient « Nouveau », `HOT` devient « Populaire » |

**Résultat attendu :** 123 produits en base, **104 actifs** (au lieu de 10), 19 inactifs, 12 catégories actives.

**À valider avec le client avant d'appliquer :**

1. les 12 catégories (noms et descriptions) et leurs nouvelles adresses ;
2. la liste des 19 doublons masqués (en comparant leurs photos dans l'administration) ;
3. les titres et descriptions des 73 produits réactivés (échantillon, ou l'ensemble sur la copie locale) ;
4. surtout les **prix** : les 57 « à partir de 10 000 FCFA » sont provisoires ;
5. les 21 nouveaux produits ADJIA (dont 3 « sur demande » à prix 0) (prix indiqués dans `database/data/adjia_products.php`).

Pour montrer le résultat avant la production : charger la copie de la base de production sur un serveur de test, appliquer l'étape 14 et faire visiter la boutique. Pour restaurer **uniquement** le catalogue après coup, sauvegardez au préalable ces tables et réimportez-les en cas de refus :

```bash
mysqldump -u UTILISATEUR -p NOM_BASE products categories brands item_tags > avant-catalogue.sql
```

(Sans importer `item_tags` ni les autres tables, les commandes déjà passées ne sont pas affectées.)

---

## 8. Lien, verrou de l'installeur, permissions, caches

```bash
cd /home/UTILISATEUR/adjia

php artisan storage:link              # crée public/storage

# Verrou de l'installeur web : SANS ce fichier, la page d'accueil renvoie vers /install
# et l'installeur du thème reste ouvert. Le fichier est exclu de Git : à créer sur chaque serveur.
touch storage/installed

# Droits : le serveur web doit pouvoir écrire dans storage/ et bootstrap/cache/
chmod -R 775 storage bootstrap/cache
chown -R UTILISATEUR:GROUPE_WEB storage bootstrap/cache   # VPS : GROUPE_WEB = www-data ; cPanel : généralement inutile

# Caches (accélèrent le site : à relancer après chaque modification de .env ou de config/)
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Le projet est compatible avec ces trois commandes : aucune route n'utilise de closure (une redirection 301 passe par `LegacyRedirectController`) et `env()` n'est lu que dans `config/` (un test automatique le vérifie). Pour revenir en mode développement : `php artisan config:clear && php artisan route:clear && php artisan view:clear`.

Lancer ensuite le contrôle :

```bash
php artisan adjia:verifier-production
```

Il doit se terminer sans `BLOQUANT` (code de sortie 0). Traitez les avertissements restants un à un (passerelles, IFU, courrier...) avant l'ouverture.

---

## 9. Téléverser les fichiers non versionnés

Le dossier `public/uploaded_files/` est **exclu de Git** (`.gitignore`) : les images et vidéos ne voyagent pas avec le code. Sans elles, le site s'affiche avec des images cassées. La commande de contrôle liste les images de produits actifs et les médias d'atelier manquants.

Contenu à envoyer depuis le poste de développement (121 Mo au total) :

| Dossier | Contenu | Remarque |
|---|---|---|
| `public/uploaded_files/product_image/` | 555 fichiers dont **40 nouvelles images** `<slug-du-produit>-vN.jpg` extraites des vidéos et photos de décembre 2026 (en plus des `<slug-du-produit>-N.jpg`), plus le dossier `digital_items/` | **indispensable** : sans eux, 18 produits ADJIA n'ont pas de photo |
| `public/uploaded_files/category/` | `categorie_adjia_01.jpg` à `categorie_adjia_08.jpg` | visuels des 12 catégories |
| `public/uploaded_files/atelier/` | 8 photos `atelier-adjia-*.jpg` (6 d'origine, dont 4 retirées de la page Réalisations mais utilisées ailleurs, + 2 nouvelles) | page « Nos réalisations » et accueil |
| `public/uploaded_files/atelier/videos/web/` | 42 versions web allégées `atelier-adjia-realisation-01` à `42` (`.mp4`, environ 75 Mo) | lues par la page « Nos réalisations » (les numéros 14 à 42 datent de décembre 2026) |
| `public/uploaded_files/atelier/videos/posters/` | 42 affiches `.jpg` | image affichée avant la lecture |
| `public/uploaded_files/atelier/videos/` (racine) | 13 originaux (`.mp4`, une `.mov`) | facultatifs : seules les versions `web/` sont lues |
| `public/uploaded_files/formations/` et `realisations/` | dossiers vides à créer | ensuite alimentés par l'administration (images de formations, nouveaux médias de réalisations) |
| autres sous-dossiers (`about_us_page`, `slider`, `banner`, `brand`, `blog`, `logo`, `favicon`, `testimonial`, `promotion`, `imgae_gallery`, `payment-gateway`, ...) | images du site actuel | déjà présentes sur le serveur de production actuel ; renvoyer seulement ce qui manque |

`public/media/` (miniatures WebP) est **généré automatiquement** et exclu de Git : ne pas l'envoyer, le site le recrée à la demande.

Envoi avec `rsync` (sans jamais supprimer ce qui existe : pas d'option `--delete`) :

```bash
# Depuis le poste de développement. -n = simulation : retirer -n pour envoyer vraiment.
rsync -avzn --progress --ignore-existing \
  public/uploaded_files/ UTILISATEUR@serveur:/home/UTILISATEUR/adjia/public/uploaded_files/
```

Avec `scp` (si `rsync` est absent, par exemple sous Windows sans WSL) :

```bash
scp -r public/uploaded_files/atelier public/uploaded_files/category \
  UTILISATEUR@serveur:/home/UTILISATEUR/adjia/public/uploaded_files/
scp public/uploaded_files/product_image/*-[0-9].jpg \
  UTILISATEUR@serveur:/home/UTILISATEUR/adjia/public/uploaded_files/product_image/
```

Sous cPanel : *Gestionnaire de fichiers* > *Téléverser* (archive `.zip` puis *Extraire*) ou un client SFTP (FileZilla). Après l'envoi, vérifier les droits (`chmod -R 755 public/uploaded_files`, fichiers en 644) et relancer `php artisan adjia:verifier-production` : les rubriques « Images des produits actifs » et « Vidéos, affiches et photos d'atelier » doivent être `OK`.

---

## 10. Courrier sortant et test d'envoi

1. Créer une boîte dédiée (ex. `ne-pas-repondre@votre-domaine.bj`) chez l'hébergeur ou chez un service d'envoi (Brevo, Mailgun, etc.) et relever : serveur SMTP, port (587 + TLS en général), identifiant, mot de passe.
2. Renseigner `MAIL_*` dans `.env` (section 4), puis `php artisan config:cache`.
3. Pour que les messages n'arrivent pas en spam, ajouter dans la zone DNS du domaine les enregistrements **SPF**, **DKIM** et **DMARC** fournis par le service d'envoi.
4. **Tester l'envoi** :

```bash
php artisan tinker
>>> Mail::raw('Test ADJIA : si vous lisez ceci, le courrier fonctionne.', fn ($m) => $m->to('votre.adresse@exemple.com')->subject('Test ADJIA'));
>>> exit
```

Aucune erreur affichée et un message reçu = succès. Vérifier aussi, sur le site, l'accusé de réception du formulaire de contact. Les échecs d'envoi sont consignés dans `storage/logs/`.
5. Renseigner l'**adresse de réception des alertes de stock** (Administration > Achats & stock > Réglages du stock) : sans elle, aucune alerte n'est envoyée. L'e-mail de contact du site (Réglages généraux) reçoit les messages du formulaire.

---

## 11. Tâches planifiées (cron)

Une seule ligne de cron suffit : elle réveille le planificateur de Laravel chaque minute, et celui-ci lance les tâches ci-dessous au bon moment.

```cron
* * * * * cd /home/UTILISATEUR/adjia && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

cPanel : *Tâches Cron* > *Ajouter* (chaque minute). Le chemin de PHP s'obtient avec `which php` (sous cPanel, souvent `/usr/local/bin/ea-php83`). VPS : `crontab -e` pour l'utilisateur du site.

| Commande planifiée | Fréquence | Rôle |
|---|---|---|
| `adjia:heartbeat` | chaque minute | écrit un horodatage en cache : la commande de contrôle avertit si le dernier battement a plus de 5 minutes ou n'existe pas |
| `adjia:relance-paniers` | toutes les 15 minutes | relances de paniers abandonnés (1 h, 24 h, 72 h) pour les clients consentants, et relances CRM WhatsApp |
| `adjia:demandes-avis` | chaque heure | demande d'avis aux clients dont la commande est livrée depuis quelques jours |
| `facturation:expirer-devis` | chaque jour à 01 h 00 | passe en « expiré » les devis envoyés dont la validité est dépassée |
| `compta:generer` | chaque jour à 02 h 30 | rattrape les documents non comptabilisés et retente les écritures en brouillon (sans doublon) |
| `chat:purger` | chaque jour à 03 h 15 | supprime les conversations de l'assistant inactives (90 jours par défaut, réglable) |
| `stock:alertes` | chaque jour à 07 h 30 | e-mail récapitulatif : stock bas, prix fournisseur expirés, bons de commande en retard |

Sans cron, **rien de tout cela ne part** (relances, avis, alertes, purge RGPD). Les heures sont celles du fuseau réglé dans `config/app.php` (`Africa/Porto-Novo`).

Commande manuelle pour un essai : `php artisan schedule:run` ; liste des tâches : `php artisan schedule:list`. Autres commandes utiles, **non planifiées** : `crm:importer-contacts` (importe contacts, abonnés et comptes en clients CRM : essayer d'abord avec `--dry-run`).

---

## 12. File d'attente

Par défaut `QUEUE_CONNECTION=sync` : les e-mails partent immédiatement pendant la requête, il n'y a **aucun processus à surveiller**. C'est le choix recommandé tant que le volume reste modeste (inconvénient : une commande peut ralentir de quelques secondes si le serveur de courrier est lent).

Pour passer en `database` (envois en arrière-plan) :

```bash
# .env : QUEUE_CONNECTION=database
php artisan queue:table && php artisan migrate --force     # une seule fois, si la table jobs n'existe pas
php artisan config:cache
```

puis garder un worker en vie avec **Supervisor** (VPS) : `/etc/supervisor/conf.d/adjia-worker.conf`

```ini
[program:adjia-worker]
command=php /var/www/adjia/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/adjia
user=www-data
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stdout_logfile=/var/www/adjia/storage/logs/worker.log
```

`sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start adjia-worker`. Après chaque mise à jour du code : `php artisan queue:restart`. Sur un mutualisé sans Supervisor, **restez en `sync`**.

---

## 13. Webhooks de paiement et URL à déclarer

À déclarer dans les tableaux de bord des prestataires, avec le **vrai domaine en HTTPS** :

| Prestataire | Où | URL | Secret à reporter dans `.env` |
|---|---|---|---|
| FedaPay | Tableau de bord > Webhooks, événement `transaction.approved` | `https://VOTRE-DOMAINE/webhooks/fedapay` | `FEDAPAY_WEBHOOK_SECRET` |
| KKiaPay | Tableau de bord > Développeurs > Webhook | `https://VOTRE-DOMAINE/webhooks/kkiapay` | `KKIAPAY_SECRET` (même valeur des deux côtés) |

L'URL de retour FedaPay (`/paiement/fedapay/retour/{commande}`) est construite à partir de `APP_URL` : elle doit être en HTTPS. Si la connexion Google ou Facebook est utilisée, déclarer aussi `https://VOTRE-DOMAINE/compte/auth/google/callback` et `.../compte/auth/facebook/callback`.

Avant d'ouvrir : clés **live** dans `.env` (`FEDAPAY_ENV=live`, `KKIAPAY_SANDBOX=false`), `php artisan config:cache`, un paiement réel de faible montant vérifié de bout en bout (commande passée en « payé », webhook reçu), puis rejouer le webhook depuis le tableau de bord : la commande ne doit pas changer. Détails dans `docs/PAYMENTS.md` (liste de contrôle de la mise en production).

---

## 14. Comptes à traiter

La base importée de production contient des comptes de démonstration du thème (adresses `admin@gmail.com`, `superadmin@gmail.com`, `user1@gmail.com` à `user4@gmail.com`, noms « John Doe », « William Smith » et « Roger Rover », et la table `admins` du thème, qui ne sert pas à la connexion). **Décision du client : on les supprime et on crée un compte administrateur.** Les commandes ci-dessous désignent les comptes par identifiant interne, sans jamais afficher d'adresse ni de mot de passe. À faire **avant l'ouverture**, dans cet ordre :

1. **Sauvegarder la base** (`mysqldump`, voir la section 15).
2. **Créer votre administrateur** (rôle Super Admin, toutes les permissions des modules) : `php artisan adjia:creer-admin votre-adresse@exemple.bj --nom="Prénom Nom"`. Le mot de passe n'est **jamais** passé en argument (historique du shell) : il est saisi deux fois en masqué (12 caractères minimum, majuscule, minuscule, chiffre, symbole, pas un mot de passe courant), ou généré avec `--generer` (affiché une seule fois, à noter dans un gestionnaire de mots de passe puis à changer). Sans terminal interactif, `--generer` est obligatoire. Pour promouvoir un compte existant : `--promouvoir` (son mot de passe est conservé). L'action est inscrite dans le journal Laravel sans aucun secret.
3. **Se connecter avec ce compte** à l'administration et vérifier l'accès aux modules.
4. **Lister les comptes de démonstration** (lecture seule) : `php artisan adjia:comptes-demo`.
5. **Les supprimer** : `php artisan adjia:supprimer-comptes-demo --dry-run` (simulation), puis `php artisan adjia:supprimer-comptes-demo --confirmer`. La suppression se fait dans une transaction, avec leurs données liées (favoris, comparaisons, avis, commentaires, jetons d'accès, rôles et permissions). Garde-fous : elle est refusée si elle supprimerait le **dernier administrateur actif** (d'où l'étape 2), et un compte ayant des **commandes, devis, factures pro forma ou ventes** (ou un historique lié : articles, comptabilité, clients CRM) n'est jamais effacé : il est listé avec son motif et ignoré. Pour ceux-là, changer l'adresse et le mot de passe, ou mettre `status` à 0.
6. **Relancer le contrôle** : `php artisan adjia:verifier-production` (les contrôles « Compte administrateur de démonstration » et « Comptes clients de démonstration » doivent passer au vert).

Les autres points :

- [ ] **Administrateurs : mot de passe robuste** pour chaque compte (profil admin). La commande de contrôle teste les mots de passe les plus courants sur les comptes administrateurs et signale en `BLOQUANT` les comptes concernés (identifiant interne seulement).
- [ ] Vérifier que le **gérant** a bien le rôle **Super Admin** (les permissions des modules lui sont attribuées par les seeders) et créer les comptes des collaborateurs avec des rôles limités (caissier, comptable, magasinier).
- [ ] Supprimer les **faux témoignages** (texte arabe) et les **avis** des comptes de démonstration, depuis l'administration (voir la section 7, `RemoveDemoSocialProofSeeder`).

---

## 15. Sauvegardes et restauration

**Quoi sauvegarder :** (1) la base de données, (2) `public/uploaded_files/`, (3) le fichier `.env` (dans un coffre-fort de mots de passe, jamais dans Git). Le code se retrouve dans Git.

Sauvegarde quotidienne (cron, VPS ou cPanel) :

```bash
# ~/bin/sauvegarde-adjia.sh  (chmod +x)
#!/bin/bash
set -e
DEST=~/sauvegardes
DATE=$(date +%F)
mkdir -p "$DEST"
mysqldump --single-transaction --routines --default-character-set=utf8mb4 -u UTILISATEUR -p'MOT_DE_PASSE' NOM_BASE | gzip > "$DEST/base-$DATE.sql.gz"
tar -czf "$DEST/uploaded_files-$DATE.tar.gz" -C ~/adjia/public uploaded_files
find "$DEST" -type f -mtime +14 -delete        # garde 14 jours
```

```cron
30 3 * * * /home/UTILISATEUR/bin/sauvegarde-adjia.sh
```

(Le mot de passe en clair dans le script est un compromis : réservez le script à l'utilisateur, `chmod 700`, ou utilisez un fichier `~/.my.cnf`.) **Copiez régulièrement les sauvegardes hors du serveur** (autre machine, stockage en ligne) : une sauvegarde qui disparaît avec le serveur ne sert à rien. Sous cPanel : *Sauvegarde* peut compléter ce dispositif.

**Restauration :**

```bash
php artisan down
gunzip < ~/sauvegardes/base-AAAA-MM-JJ.sql.gz | mysql -u UTILISATEUR -p NOM_BASE
tar -xzf ~/sauvegardes/uploaded_files-AAAA-MM-JJ.tar.gz -C ~/adjia/public
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

**Testez une restauration** sur un serveur de test au moins une fois par trimestre.

---

## 16. Mises à jour futures (déploiement sans interruption)

**Procédure simple (mutualisé ou petit VPS)** : une courte coupure contrôlée.

```bash
cd ~/adjia
# 1. Sauvegarde (section 15), puis :
php artisan down --retry=60              # page « maintenance » pour les visiteurs
git pull                                  # ou envoi des nouveaux fichiers
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan adjia:deployer-donnees --sauvegarde-faite     # ignore le contenu déjà appliqué : les prix et textes modifiés survivent
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart                 # seulement si QUEUE_CONNECTION=database
php artisan up
php artisan adjia:verifier-production
```

**Sans interruption (VPS)** : dossiers de versions et lien symbolique.

```
/var/www/adjia/
├── releases/20261120-1030/   <- une copie complète du code par version
├── releases/20261201-0900/
├── shared/.env               <- liés dans chaque version
├── shared/storage/
├── shared/uploaded_files/
└── current -> releases/20261201-0900     <- Nginx : root /var/www/adjia/current/public
```

Pour une nouvelle version : créer `releases/NOUVELLE`, y cloner le code, `composer install --no-dev --optimize-autoloader`, lier `.env`, `storage` et `public/uploaded_files` vers `shared/`, lancer `php artisan migrate --force` (les migrations doivent rester compatibles avec la version en ligne), les trois caches, puis **basculer** : `ln -sfn releases/NOUVELLE current` et recharger PHP-FPM (`sudo systemctl reload php8.3-fpm`, pour vider OPcache). Les visiteurs ne voient aucune coupure.

---

## 17. Rotation OBLIGATOIRE des anciennes clés ayant fuité

L'historique Git du projet a contenu des clés de services tiers. **Supprimer la clé du code ne suffit pas : toute personne ayant eu accès à l'historique peut encore la lire. Elles doivent être révoquées et remplacées** chez chaque prestataire, même si le service n'est plus utilisé. Aucune valeur n'est reproduite ici.

| Service | Action |
|---|---|
| **PayPal** (identifiant client et secret) | Tableau de bord développeur PayPal : supprimer l'application concernée ou régénérer le secret |
| **Stripe** (clés publique et secrète, live et test) | Tableau de bord Stripe > Développeurs > Clés API : faire tourner (« roll ») la clé secrète, révoquer les anciennes |
| **Google** (identifiant et secret client OAuth, éventuelles clés d'API) | Google Cloud Console > API et services > Identifiants : réinitialiser le secret client, supprimer les clés inutiles |
| **SSLCommerz** (identifiant et mot de passe de boutique) | Espace marchand SSLCommerz : changer le mot de passe de boutique ou fermer l'accès |

Complément : si un ancien fichier `.env` a été versionné, générer une **nouvelle `APP_KEY`** (déconnecte les utilisateurs une fois), changer le mot de passe de la base et du courrier. Vérifier qu'aucune ancienne clé ne figure dans le `.env` de production. La commande de contrôle vérifie déjà que `.env.example` ne contient aucune valeur secrète. Purger l'historique Git (`git filter-repo`) est utile pour limiter l'exposition **mais ne remplace pas la rotation**.

---

## 18. Vie privée et RGPD

À faire valider par un juriste (au Bénin, le Code du numérique et l'autorité de protection des données personnelles s'appliquent) ; le projet fournit les mécanismes suivants.

| Donnée | Mécanisme |
|---|---|
| Conversations de l'assistant de chat | supprimées après **90 jours d'inactivité** par `chat:purger` (réglable de 1 à 3650 jours : Administration > Marketing et SEO > Assistant de chat > Paramètres). Les coordonnées ne sont demandées que pour être rappelé, avec une **case de consentement** ; elles alimentent le CRM. Le cron est donc obligatoire. |
| Relances de paniers abandonnés | **case non cochée par défaut** : sans consentement, rien n'est enregistré ; 3 e-mails au plus ; lien de **désinscription** signé dans chaque e-mail commercial (liste `email_optouts`) |
| Newsletter et CRM | consentement newsletter explicite ; fiches clients avec suppression douce |
| Cookies | bandeau de consentement (`spatie/laravel-cookie-consent`, `COOKIE_CONSENT_ENABLED`) |
| Documents comptables | conservation légale : ne pas purger (factures, écritures) |

À faire : mettre à jour la page « Politique de confidentialité » (Administration > Entreprise) avec les durées réelles et le contact de l'organisme ; définir qui traite les demandes d'accès ou d'effacement (recherche du client dans le CRM, effacement ou anonymisation de sa fiche, de ses conversations et de ses relances) ; éviter d'envoyer des exports de clients par e-mail non chiffré.

---

## 19. Supervision

- **Journaux Laravel** : `storage/logs/laravel-AAAA-MM-JJ.log` (avec `LOG_CHANNEL=daily`). `tail -n 100 storage/logs/laravel-$(date +%F).log` pour les dernières erreurs. Mots-clés utiles : `paiement.rejete`, `fedapay.webhook_signature_invalide`, `kkiapay.webhook_secret_invalide`.
- **Espace disque** : `df -h` et `du -sh ~/adjia/storage ~/adjia/public/uploaded_files ~/sauvegardes`. Les vidéos et les sauvegardes sont les plus gros consommateurs ; alerte à 80 % d'occupation.
- **Disponibilité** : une sonde externe gratuite (UptimeRobot, Better Stack) sur `https://VOTRE-DOMAINE/robots.txt` et sur la page d'accueil, avec alerte par e-mail ou WhatsApp.
- **Contrôle quotidien** : `php artisan adjia:verifier-production --json` dans un cron, avec envoi du résultat si le code de sortie est non nul. Il détecte un cron arrêté, un cache perdu ou un fichier sensible déposé par erreur.
- **Après chaque incident de paiement** : consulter le tableau de bord du prestataire et rejouer le webhook.

---

## 20. Plan de retour arrière

Avant chaque mise en production : sauvegarde de la base (point d'arrêt daté), copie de l'ancien code (version précédente ou tag Git), `.env` précédent conservé.

| Problème | Retour arrière |
|---|---|
| Le code nouveau est défaillant, la base n'a pas changé | remettre l'ancien code (`git checkout ANCIEN_TAG` + `composer install --no-dev --optimize-autoloader`, ou rebasculer `current` vers la version précédente), puis les trois caches |
| Une migration a échoué ou le site est cassé après `migrate` | **restaurer la sauvegarde** de la base prise juste avant (section 15) puis remettre l'ancien code. Ne comptez pas sur `migrate:rollback` : sur une base de production, il peut détruire des données. |
| Le catalogue ou les réglages appliqués par `adjia:deployer-donnees` sont refusés | réimporter la sauvegarde ciblée (`products categories brands item_tags` pour le catalogue, `settings currencies seo_settings menus faqs` pour le contenu), ou la sauvegarde complète |
| Un paiement en ligne se comporte mal | repasser `FEDAPAY_ENV` et `KKIAPAY_SANDBOX` en mode essai, ou désactiver le moyen dans l'administration (Moyens de paiement) : le site reste utilisable via WhatsApp |
| Fichiers envoyés par erreur | l'envoi est additif (jamais de `--delete`) : retirer seulement les fichiers en trop |

Les fichiers de `uploaded_files` ne sont jamais écrasés par un déploiement : le retour arrière du code n'y touche pas.

---

## 21. Liste de contrôle de lancement

Cochez chaque case, dans l'ordre.

**Préparation**
- [ ] Rotation des clés PayPal, Stripe, Google et SSLCommerz faite (section 17)
- [ ] Le client a validé l'effet sur le catalogue : catégories, doublons masqués, titres, **prix à confirmer** (section 7 bis)
- [ ] Sauvegarde complète de la base ET de `public/uploaded_files`, copie conservée hors du serveur, restauration testée une fois
- [ ] PHP 8.2+ avec toutes les extensions ; `DocumentRoot` = `public/`

**Installation**
- [ ] `composer install --no-dev --optimize-autoloader` exécuté
- [ ] `.env` de production renseigné (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en https, `APP_DEMO=false`), `APP_KEY` généré, `chmod 640 .env`
- [ ] Certificat HTTPS actif, redirection http vers https active
- [ ] `php artisan migrate --force` réussi
- [ ] `php artisan adjia:deployer-donnees --dry-run` relu, puis `php artisan adjia:deployer-donnees --sauvegarde-faite` exécuté
- [ ] `php artisan storage:link` fait, `touch storage/installed` fait, droits de `storage` et `bootstrap/cache` corrects
- [ ] Fichiers de `public/uploaded_files` envoyés (produits, catégories, atelier, vidéos, affiches)
- [ ] `php artisan config:cache`, `route:cache` et `view:cache` exécutés

**Configuration**
- [ ] Courrier sortant configuré et **test d'envoi reçu** (SPF/DKIM/DMARC ajoutés)
- [ ] FedaPay : clés live, `FEDAPAY_ENV=live`, webhook déclaré (`/webhooks/fedapay`) avec son secret
- [ ] KKiaPay : clés live, `KKIAPAY_SANDBOX=false`, webhook déclaré (`/webhooks/kkiapay`) avec le même secret
- [ ] Un paiement réel de faible montant vérifié de bout en bout
- [ ] Facturation pro forma : mention des factures pro forma, mentions légales, logo, coordonnées bancaires et Mobile Money saisis (Administration > Facturation pro forma > Paramètres) ; **décision « pro forma au lieu de la facture normalisée e-MECeF » confirmée avec le comptable** (une facture pro forma n'est ni une pièce comptable ni fiscale)
- [ ] Adresse de réception des alertes de stock renseignée ; réglages de contact (appel, WhatsApp, e-mail, adresse) vérifiés
- [ ] Cron `* * * * * php artisan schedule:run` installé
- [ ] Clé IA facultative : décidée (présente ou volontairement absente)

**Comptes et données**
- [ ] Mot de passe de chaque administrateur changé
- [ ] Administrateur créé (`adjia:creer-admin`), comptes de démonstration supprimés (`adjia:supprimer-comptes-demo`) ou neutralisés ; faux témoignages et avis de démonstration supprimés
- [ ] Comptes des collaborateurs créés avec les bons rôles
- [ ] Page « Politique de confidentialité » à jour

**Contrôle final**
- [ ] `php artisan adjia:verifier-production` : **aucun BLOQUANT**
- [ ] `php artisan adjia:verifier-production --strict` : aucun avertissement non expliqué (ou avertissements acceptés par écrit)
- [ ] Parcours réel : accueil, boutique, fiche produit, panier, commande par WhatsApp, commande en ligne, contact, formulaire de devis, connexion admin
- [ ] Caisse : ouverte en HTTPS, installée comme application, une vente hors ligne synchronisée
- [ ] Sonde de disponibilité en place, sauvegarde quotidienne programmée
- [ ] Plan de retour arrière relu par la personne qui déploie

## Trois enseignes extérieures : prix de départ, délais, photos (décembre 2026)

- Migration `add_prix_a_partir_de_to_products` : colonne `products.prix_a_partir_de` (entier, nul par défaut). Un produit sur demande (`Price = 0`) avec ce prix s'affiche « À partir de N FCFA » sans devenir achetable ; `Product::hasStartingPrice()`, `startingPriceLabel()` et `startingPriceOffer()` (AggregateOffer JSON-LD) l'exposent, le composant `<x-front.product-price :product="$p" />` l'affiche.
- `php artisan db:seed --class=EnseignesModelesSeeder --force` : 200 000 / 170 000 / 150 000 FCFA (lumineuse 3D, creusée lumineuse, 3D non lumineuse) et galerie de 5 images (photos de réalisations en tête). Il copie les posters de `public/uploaded_files/atelier/videos/posters` vers `public/uploaded_files/product_image/*-modele-N.jpg` : ces dossiers ne sont pas versionnés, il faut donc avoir envoyé les posters sur le serveur avant.
- Délai de livraison : `Product::deliveryEstimate()` renvoie « 7 à 14 jours » pour les enseignes (catégorie « Enseigne… » ou adresse commençant par `enseigne`) et « 2 à 5 jours » pour tout le reste. Le réglage `estimating_delivery` n'est plus utilisé par la fiche produit ; il reste un repli (chat, administration).

## Réalisations liées aux produits (décembre 2026)

- Migration `create_product_realisation_table` : table pivot `product_realisation` (produit, réalisation, ordre), suppression en cascade. `Product::realisations()` (tous les liens, dans l'ordre) et `Product::realisationsLiees()` (vidéos publiées seulement) ; inverse `Realisation::produits()`. Un produit sans vidéo liée n'affiche aucune section.
- `php artisan db:seed --class=ProduitsRealisationsSeeder --force` : relie 20 produits (enseignes extérieures et intérieures, drapeaux, plaques et signalétique, roll-up, figurine, trophées) aux vidéos de la même famille, 6 maximum par produit. Les produits sont retrouvés par leur adresse et les vidéos par le numéro du fichier (`atelier-adjia-realisation-NN.mp4`) ; une vidéo ou un produit absent est ignoré. Relançable : un produit qui a déjà au moins un lien n'est jamais touché, donc les liens ajoutés, retirés ou réordonnés dans l'administration sont conservés. À lancer après `RealisationsNouveautesSeeder` et le catalogue (étape de `ProductionRolloutSeeder`).
- `EnseignesModelesSeeder` réécrit aussi la description des trois enseignes extérieures : elle ne dit plus « prix sur demande », le prix de départ s'affichant à part.
