# Module CRM (clients, opportunités, relances)

Module d'administration pour suivre les clients, le pipeline de ventes (devis vers ventes) et les relances. Interface 100 % française, montants en FCFA.

## Écrans

| URL (préfixe `/admin/crm`) | Nom de route | Rôle |
|---|---|---|
| `/tableau-de-bord` | `admin.crm.dashboard` | KPIs (nouveaux clients, pipeline, conversion, relances en retard) et graphiques Chart.js 4.4.1 |
| `/clients` | `admin.crm.clients.index` | Liste paginée côté serveur, recherche, onglets de statut avec compteurs, tri, export/import CSV, modale XL (2 colonnes) |
| `/opportunites` | `admin.crm.opportunites.index` | Pipeline Kanban (`?vue=liste` pour la liste), changement d'étape AJAX (liste déroulante ou glisser-déposer) |
| `/relances` | `admin.crm.relances.index` | Relances à traiter / en retard / du jour / à venir / faites |

Les routes sont dans `routes/admin/crm.php` (chargé par `RouteServiceProvider`), middlewares `auth`, `is_admin`, `en.locale`. Les écritures sont des requêtes AJAX (JSON) protégées par le jeton CSRF.

## Modèle de données

Tables et modèles (`App\Models\Crm`) :

- `crm_clients` (`Client`, suppression douce) : nom, entreprise, telephone, whatsapp, email, adresse, ville, source (`site|whatsapp|appel|boutique|recommandation|autre`), statut (`prospect|actif|inactif|perdu`), etiquettes (JSON), notes, responsable_id (users admin), consentement_newsletter, user_id (compte boutique, optionnel), derniere_interaction_at, valeur_totale (somme des opportunités gagnées). Index sur statut, source, telephone, email, derniere_interaction_at.
- `crm_opportunites` (`Opportunite`, suppression douce) : client_id, titre, montant (FCFA entier), etape (`nouveau|devis_envoye|negociation|gagne|perdu`), probabilite, date_cloture_prevue, cloture_le, order_id (commande optionnelle).
- `crm_interactions` (`Interaction`) : client_id, type (`appel|whatsapp|email|rdv|note`), resume, date_interaction, auteur_id.
- `crm_relances` (`Relance`) : client_id, opportunite_id (optionnel), canal (`whatsapp|appel|email`), echeance, statut (`a_faire|fait|annule`), message (vide = message modèle), fait_le.

Règles métier :

- Téléphones normalisés à l'enregistrement (`+` et chiffres ; `00` devient `+`). Les e-mails sont mis en minuscules. Doublons refusés en saisie manuelle (téléphone ou e-mail).
- Liens `tel:` et `wa.me` construits par `App\Support\Crm\PhoneNumber` ; un numéro local reçoit l'indicatif `config('crm.indicatif_pays')` (229). Le message WhatsApp modèle est `config('crm.message_whatsapp')`.
- Changer l'étape applique la probabilité par défaut de l'étape (20 / 40 / 70 / 100 / 0 %). Passer à `gagne` ou `perdu` renseigne `cloture_le` ; rouvrir l'opportunité l'efface. Une opportunité gagnée passe un prospect en `actif` et recalcule `valeur_totale`.
- Taux de conversion = opportunités gagnées / (gagnées + perdues) clôturées sur la période. Pipeline = étapes ouvertes (nouveau, devis envoyé, négociation) ; le montant pondéré multiplie par la probabilité.

## Flux

- Marquer une relance « Fait » (`RelanceService`) : verrouille la ligne, passe le statut à `fait`, crée une interaction du type du canal et met à jour la dernière interaction du client. Idempotent (un second clic ne crée rien).
- Les boutons « Relancer par WhatsApp » et « Appeler » ouvrent `wa.me` (message modèle ou message de la relance) et `tel:`.
- Synchronisation optionnelle (`ClientSynchroniseur`, branchée dans `AppServiceProvider`) : une commande boutique (`Order::created`) crée ou complète un client `boutique/actif` (recherche par compte puis e-mail) et note la commande dans l'historique ; une inscription newsletter (`Subscribe::created`) crée un prospect `site` avec consentement. Idempotent par e-mail ; une erreur de synchronisation est journalisée et ne bloque jamais la commande.

## Export CSV

`GET /admin/crm/clients/export` reprend les filtres de la liste (`q`, `statut`, `source`, `tri`, `sens`). Fichier UTF-8 avec BOM, séparateur `;`, en-têtes français. Les cellules commençant par `=`, `+`, `-`, `@`, tabulation ou retour chariot sont préfixées d'une apostrophe (protection contre l'injection de formules) ; seuls les numéros internationaux purement numériques (`+229 01 ...`) restent inchangés.

## Import CSV

Modèle téléchargeable : `GET /admin/crm/clients/import/modele`. Colonnes (l'ordre est libre, l'en-tête `Nom` est obligatoire, les colonnes inconnues sont ignorées) :

`Nom;Entreprise;Téléphone;WhatsApp;E-mail;Adresse;Ville;Source;Statut;Étiquettes;Notes;Consentement newsletter`

- Séparateur `;`, `,` ou tabulation détecté automatiquement ; UTF-8 (avec ou sans BOM) ou Windows-1252.
- `Source` et `Statut` : clé (`devis_envoye`) ou libellé (`Site web`, `Prospect`), insensible à la casse et aux accents ; défaut `autre` / `prospect`.
- `Étiquettes` : séparées par `,` ou `|`. `Consentement newsletter` : `Oui`/`Non` (ou 1/0).
- Limites : type CSV/texte, 2 Mo (`crm.import.taille_max_ko`), 2000 lignes (`crm.import.lignes_max`).
- Validation ligne par ligne avec les règles de saisie manuelle ; doublons détectés par téléphone puis e-mail (en base et dans le fichier) et ignorés. Création dans une transaction. L'option « Tout annuler si une ligne est en erreur » n'enregistre rien en cas d'erreur.
- Rapport : lignes lues, créés, ignorés (doublons) et erreurs, avec numéro de ligne (en-tête = ligne 1). Le responsable des clients importés est l'administrateur qui importe.

## Permissions (spatie)

Créées par `Database\Seeders\CrmPermissionsSeeder` (idempotent, attribue tout au rôle `Super Admin`) :

```
php artisan db:seed --class=CrmPermissionsSeeder
```

`crm-dashboard`, `crm-client-list|create|edit|delete|export|import`, `crm-opportunite-list|create|edit|delete`, `crm-relance-list|create|edit|delete`.

Correspondance : `edit` couvre aussi l'ajout d'interactions (client), le changement d'étape (opportunité) et marquer fait / annuler (relance). La recherche de clients des listes déroulantes accepte `crm-client-list` ou les permissions de création/édition d'opportunité et de relance. Le menu « CRM » du panneau n'affiche que les entrées autorisées. Ces permissions ne figurent pas dans l'écran de gestion des rôles s'il liste les permissions en dur : les attribuer par seeder ou tinker.

## Données de démonstration et tests

- `CrmDemoSeeder` (40 clients fictifs, domaine `exemple.test`, numéros `+22900...`) ne s'exécute qu'en environnement `local` ou `testing` : `php artisan db:seed --class=CrmDemoSeeder`.
- Tests : `tests/Feature/Crm/*`, base MySQL dédiée `adjia_refonte_test` (configurée dans `phpunit.xml`, jamais la base de développement ; le test refuse de tourner sur une base ne finissant pas par `_test`). Créer la base puis : `php artisan test --filter=Crm`.
