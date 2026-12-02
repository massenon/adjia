# Formations

La page publique `/formations` et les fiches `/formations/{slug}` lisent la table `formations`. Tout se gère depuis l'administration : **Contenu > Formations** (`/admin/formations`).

## Contenu proposé par défaut

Le seeder `FormationsSeeder` (appelé par `AdjiaContentSeeder`) crée cinq formations **publiées** alignées sur les services d'ADJIA. Ce sont des **propositions indicatives à ajuster** : contenu, durées et prix n'ont pas été validés par le client.

| Formation | Niveau | Durée | Prix indicatif |
|---|---|---|---|
| Découpe et gravure laser CO2 | Initiation | 3 jours, 18 h | 85 000 FCFA |
| Impression UV et grand format | Initiation | 2 jours, 12 h | 70 000 FCFA |
| Découpe et fraisage CNC | Perfectionnement | 5 jours, 30 h | 180 000 FCFA |
| Conception et fabrication d'enseignes | Perfectionnement | 5 jours, 35 h | 250 000 FCFA |
| Personnalisation d'objets et trophées | Initiation | 2 jours, 12 h | 60 000 FCFA |

Hypothèses communes : 6 participants maximum, lieu « Atelier ADJIA, Abomey-Calavi », matériel et matières d'exercice fournis, **attestation de fin de formation ADJIA** (document interne : aucune certification ni diplôme officiel n'est revendiqué).

### Justification des prix (ordre de grandeur, marché béninois)

- Initiation (2 à 3 jours, 60 000 à 85 000 FCFA) : dans la fourchette 50 000 à 100 000 FCFA ; le prix augmente avec la durée et la consommation de matières (laser, impression UV).
- Perfectionnement (5 jours, 180 000 à 250 000 FCFA) : dans la fourchette 150 000 à 300 000 FCFA ; temps machine plus long (CNC) et plus de matières et d'éclairage pour les enseignes.
- Les prix couvrent le temps du formateur, l'usage des machines, les matières d'exercice et l'attestation. Aucune étude de marché n'a été réalisée : **à confronter à vos coûts et à vos concurrents avant diffusion**.

Le seeder est idempotent : une formation dont le slug existe déjà n'est jamais modifiée ni republiée. Pour revenir aux textes d'origine, supprimez la formation puis relancez `php artisan db:seed --class=FormationsSeeder`.

## Gérer une formation

Droits requis : mêmes permissions que le reste du contenu (`cms-list` pour voir, `cms-create` pour créer ou dupliquer, `cms-edit` pour modifier, publier et ordonner, `cms-delete` pour supprimer). Le rôle Super Admin les possède.

- **Créer / modifier** : titre, adresse (slug, générée si vide), résumé, objectifs, public visé, prérequis, niveau (initiation / perfectionnement), programme détaillé, durée en jours et en heures, effectif maximum, lieu, matériel fourni, livrable, prix indicatif en FCFA, image, ordre d'affichage.
  - Objectifs, programme et matériel : **une ligne = un élément** (un jour ou un module par ligne pour le programme).
  - Image : JPG, PNG ou WebP, 2 Mo maximum ; elle est ré-encodée en JPEG et limitée à 1280 px de large (dossier `public/uploaded_files/formations`). Le champ image est facultatif.
  - Prix vide : aucun prix n'est affiché.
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
2. une opportunité « Formation: <titre> » est créée à l'étape « Nouveau », avec le prix indicatif comme montant ;
3. une relance WhatsApp est planifiée le lendemain (CRM > Relances) ;
4. une interaction est ajoutée à la fiche client ;
5. un e-mail d'accusé de réception (`FormationInscriptionMail`, modèle `emails/inscription-formation`) est envoyé au candidat.

Une seconde demande du même client pour la même formation ne crée ni opportunité, ni relance, ni e-mail. Les demandes sont conservées dans la table `formation_inscriptions`.

## SEO

- Réglages `seo_settings` de slug `formations` (titre, description, mots-clés) modifiables dans Marketing et SEO.
- JSON-LD : `Course` (avec `Offer` en XOF et `CourseInstance` pour les sessions ouvertes) pour chaque formation publiée ; sinon `WebPage`. Toujours un `BreadcrumbList` et un `FAQPage`.
- `/formations` et chaque fiche publiée figurent dans le sitemap (cache d'une heure).

## Tests

```bash
php vendor/bin/phpunit tests/Feature/Formations
```


## Prix

Le site n'affiche **aucun prix** de formation : chaque fiche, la liste, les données structurées et l'e-mail d'inscription indiquent « Sur demande ». Le champ « Prix interne » de l'administration reste disponible pour votre usage, mais il n'est jamais publié. Les montants du tableau ci-dessus sont des repères internes.
