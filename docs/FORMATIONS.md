# Formations

La page publique `/formations` et les fiches `/formations/{slug}` lisent la table `formations`. Tout se gère depuis l'administration : **Contenu > Formations** (`/admin/formations`).

## Contenu par défaut : le tableau officiel du client

Le seeder `FormationsSeeder` (appelé par `AdjiaContentSeeder`) publie les **10 modules** du document « Formations professionnelles ADJIA » remis par le client (décembre 2026). Durées et prix sont ceux du document et **sont affichés sur le site** (liste, fiche, données structurées `Offer` en XOF, e-mail d'inscription).

| Module | Contenu principal | Durée | Prix |
|---|---|---|---|
| Enseigne extérieure | Lettres boîtiers, LED, aluminium, fabrication et pose chantier | 3 mois | 200 000 FCFA |
| Enseigne intérieure | Plaques, signalétique, stickers, décoration murale pro | 1 mois | 150 000 FCFA |
| Trophées personnalisés et photos de table | Découpe, gravure, finitions premium | 3 semaines | 120 000 FCFA |
| Tableaux personnalisés | Impression, cadres, décoration murale artistique | 3 semaines | 120 000 FCFA |
| Horloges murales personnalisées | Fabrication complète + mécanisme | 2 semaines | 100 000 FCFA |
| Machine CNC | Découpe bois, MDF, acrylique | 1 mois | 200 000 FCFA |
| Machine laser CO2 | Gravure et découpe plexiglas/bois | 3 semaines | 180 000 FCFA |
| Imprimante UV | Impression directe et maintenance | 1 mois | 220 000 FCFA |
| Formation complète ADJIA (tous les modules) | Programme global + pratique atelier + projets réels | 9 mois | 450 000 FCFA |
| Stage pratique intensif | Immersion atelier professionnelle | 2 semaines | 90 000 FCFA |

**Bonus offerts pour tous les modules** : formation marketing digital, comment trouver des clients, comment fixer ses prix, vendre sur TikTok, Facebook et WhatsApp Business, créer son propre business rentable. Ils s'affichent sur la page `/formations` et sur chaque fiche.

Rien n'est inventé au-delà du tableau : pas de programme jour par jour, pas d'effectif maximum, pas de liste de matériel, niveau « Tous niveaux ». Le lieu (atelier d'Abomey-Calavi) et l'attestation de fin de formation ADJIA (document interne, aucune certification officielle) étaient déjà annoncés sur le site. Programme détaillé, prérequis, image et sessions se complètent dans l'administration.

**Deux numéros d'appel** : le tableau indique +229 01 92 68 68 68, le site affichait +229 01 63 77 87 79. Les deux sont conservés : le premier reste le réglage `call_us`, le second est le réglage `call_us_2` (Réglages généraux > « Second numéro d'appel », facultatif), créé par `FormationsSeeder` s'il manque et jamais écrasé. Ils s'affichent dans l'en-tête, le menu mobile, le pied de page et la page Contact.

### Mise en production

`php artisan db:seed --class=FormationsSeeder --force` (après `php artisan migrate --force` : colonnes `duree_libelle` et `bonus`).

- Les 10 modules sont créés, ou mis à jour (titre, contenu, durée, prix, bonus) s'ils existent déjà ; publication, ordre, image, sessions et FAQ saisis dans l'administration sont conservés.
- Les cinq anciennes formations indicatives (`decoupe-gravure-laser-co2`, `impression-uv-grand-format`, `decoupe-fraisage-cnc`, `conception-fabrication-enseignes`, `personnalisation-objets-trophees`) sont **dépubliées** (jamais supprimées) : leurs anciennes adresses renvoient une erreur 404 et leurs demandes d'inscription restent dans le CRM.

## Gérer une formation

Droits requis : mêmes permissions que le reste du contenu (`cms-list` pour voir, `cms-create` pour créer ou dupliquer, `cms-edit` pour modifier, publier et ordonner, `cms-delete` pour supprimer). Le rôle Super Admin les possède.

- **Créer / modifier** : titre, adresse (slug, générée si vide), résumé, objectifs, public visé, prérequis, niveau (initiation / perfectionnement), programme détaillé, durée affichée (« 3 mois ») ou en jours et heures, bonus offerts, effectif maximum, lieu, matériel fourni, livrable, prix en FCFA, image, ordre d'affichage.
  - Objectifs, programme et matériel : **une ligne = un élément** (un jour ou un module par ligne pour le programme).
  - Image : JPG, PNG ou WebP, 2 Mo maximum ; elle est ré-encodée en JPEG et limitée à 1280 px de large (dossier `public/uploaded_files/formations`). Le champ image est facultatif.
  - Prix vide ou 0 : le site affiche « Sur demande » et n'émet aucune offre structurée.
  - **Sessions** : n'ajoutez que des dates réellement programmées (date de début, places, statut ouverte / complète / annulée). Seules les sessions ouvertes et à venir sont proposées dans le formulaire d'inscription ; sans session, le formulaire invite le visiteur à demander une date.
  - **FAQ** : questions et réponses propres à la formation (affichées en accordéon, avec le balisage JSON-LD FAQPage).
- **Publier / dépublier** : bouton dans la liste. Une formation non publiée n'apparaît ni sur `/formations`, ni dans le sitemap, et sa fiche renvoie une erreur 404.
- **Ordre** : flèches haut et bas dans la liste.
- **Dupliquer** : crée un brouillon (sans sessions, FAQ et image copiées) à relire avant publication.
- **Supprimer** : définitif (sessions, FAQ et inscriptions associées incluses).

Si aucune formation n'est publiée, la page `/formations` affiche cinq thèmes génériques sans prix ni durée, avec un lien vers le contact.

## Inscription et CRM

Chaque fiche contient un formulaire (nom, téléphone / WhatsApp, e-mail, session souhaitée facultative, message). Protections : champ piège invisible, limitation à 5 envois par minute et par adresse IP, validation côté serveur.

À chaque demande valide :

1. le client du CRM est retrouvé par e-mail ou par téléphone normalisé, sinon créé (source « site », statut « prospect », étiquette « formation ») : **jamais de doublon** ;
2. une opportunité « Formation: <titre> » est créée à l'étape « Nouveau », avec le prix de la formation comme montant ;
3. une relance WhatsApp est planifiée le lendemain (CRM > Relances) ;
4. une interaction est ajoutée à la fiche client ;
5. un e-mail d'accusé de réception (`FormationInscriptionMail`, modèle `emails/inscription-formation`) est envoyé au candidat.

Une seconde demande du même client pour la même formation ne crée ni opportunité, ni relance, ni e-mail. Les demandes sont conservées dans la table `formation_inscriptions`.

## SEO

- Réglages `seo_settings` de slug `formations` (titre, description, mots-clés) modifiables dans Marketing et SEO.
- JSON-LD : `Course` (avec `Offer` en XOF quand un prix est renseigné, et `CourseInstance` pour les sessions ouvertes) pour chaque formation publiée ; sinon `WebPage`. Toujours un `BreadcrumbList` et un `FAQPage`.
- `/formations` et chaque fiche publiée figurent dans le sitemap (cache d'une heure).

## Tests

```bash
php vendor/bin/phpunit tests/Feature/Formations
```

