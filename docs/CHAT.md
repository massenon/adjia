# Assistant de chat

Un petit assistant de discussion, en bas à gauche du site (bouton « Une question ? »), répond aux questions des visiteurs sur les devis, la commande, la commande par WhatsApp, le paiement, la livraison, les produits et les formations. Il fonctionne **sans abonnement ni clé** : par défaut, il cherche la réponse dans la **base de connaissances** que vous administrez. Un mode IA (Claude) est possible en option.

## Ce que fait l'assistant

- Répond à partir de la base de connaissances, des FAQ, des produits actifs, des catégories et des formations publiées. Il comprend les fautes de frappe et les accents (« combien pour une enseigne », « comment payer par watsapp », « suivre commande »).
- **N'invente jamais** : si la meilleure réponse est trop incertaine (score de confiance sous le seuil, 0,5 par défaut), il dit qu'il préfère ne pas se tromper et propose un devis, WhatsApp ou un rappel.
- Montre des fiches produit (photo, prix « Dès » respecté) avec « Commander via WhatsApp » et « Demander un devis ». Les boutons ouvrent la fenêtre de devis existante et le lien WhatsApp existant (numéro du réglage « whatsapp »).
- **Suivi de commande** : uniquement si le visiteur donne le numéro de commande **et** le téléphone (ou l'e-mail) utilisés. Dans tous les autres cas, la réponse est la même (« je ne trouve aucune commande ») et le nombre d'essais est limité. Seuls le statut, l'état du paiement, la date, le total et le nombre d'articles sont affichés.
- **Transfert vers une personne** : « Continuer sur WhatsApp » (message prérempli avec les dernières questions, sans autre donnée) ou « Être rappelé » (crée dans le CRM un client, une interaction avec le résumé de la conversation et une relance WhatsApp à faire, une seule fois même si le formulaire est renvoyé).
- Le visiteur peut noter chaque réponse (« Utile » / « Pas utile ») et effacer sa conversation.

## Où gérer l'assistant

Administration > **Marketing et SEO > Assistant de chat**. Cinq onglets :

| Onglet | À quoi il sert |
|---|---|
| Conversations | Lire les échanges, changer le statut (ouverte, transférée, résolue, abandonnée), ajouter des notes et des étiquettes, ouvrir le client CRM, répondre sur WhatsApp, supprimer une conversation. |
| Base de connaissances | Créer, modifier, dupliquer, publier ou dépublier les articles ; tester une question ; importer/exporter en CSV. |
| Questions sans réponse | Les questions auxquelles l'assistant n'a pas su répondre (90 derniers jours), regroupées par ressemblance. Le bouton « Créer un article » prépare un article à partir de la question. |
| Statistiques | Conversations, taux de résolution, taux de transfert, questions fréquentes, votes, messages par jour, coût estimé du mode IA. Rien n'est estimé quand il n'y a pas de données. |
| Paramètres | Activer/désactiver, mode, modèle, quota IA, seuil de confiance, message d'accueil, durée de conservation. |

Droits (rôle Super Admin par défaut) : `chat-list`, `chat-kb-create`, `chat-kb-edit`, `chat-kb-delete`, `chat-kb-import`, `chat-kb-export`, `chat-conversation-edit`, `chat-conversation-delete`, `chat-settings`.

## Enrichir la base de connaissances

Un article contient : un titre, une **question type** et des **variantes** (une par ligne : les autres façons de poser la question), une **réponse courte** en français clair, des détails facultatifs, des **mots-clés**, des **boutons** (devis, WhatsApp, lien vers une page du site, suivi de commande, rappel, WhatsApp avec résumé), un statut (publié ou brouillon), une priorité de 1 à 10 et une date de relecture.

Conseils :
- Une réponse = une idée, 2 à 5 phrases. Écrivez comme vous parleriez à un client.
- Ajoutez les mots que les clients emploient vraiment dans les variantes et les mots-clés (« watsapp », « tarif », « combien »).
- N'écrivez jamais un numéro de téléphone, une adresse ou un délai « en dur » : utilisez les variables `{{whatsapp}}`, `{{telephone}}`, `{{adresse}}`, `{{email}}`, `{{delai_livraison}}`. Elles sont remplacées par les réglages du site à chaque affichage.
- Si vous ne connaissez pas l'information (prix, garantie, horaires), ne l'inventez pas : renvoyez vers un devis ou WhatsApp.
- Utilisez « Tester une question » après chaque modification : vous voyez la réponse, les boutons et le score de chaque résultat.
- Les liens des boutons sont des chemins du site (`/boutique`), jamais des adresses externes.
- Les modifications des produits, catégories et formations sont prises en compte dans les 10 minutes ; celles de la base de connaissances, immédiatement.

**Les articles de départ sont à relire.** Ils ont été rédigés à partir de ce qui existe déjà sur le site (FAQ, formulaire de devis, modes de paiement, réglages) et sont tous marqués « à valider » (filtre « À valider »). Relisez-les, corrigez-les si besoin, puis cliquez sur « Marquer relu ».

### Import / export CSV

Séparateur « ; », UTF-8. Téléchargez le modèle dans « Importer (CSV) ». Colonnes obligatoires : titre, question, réponse. Boutons : `devis | whatsapp | suivi | rappel | transfert | lien:/boutique:Voir la boutique`. Si une ligne est invalide, **rien** n'est importé et le message indique la ligne. Les articles importés sont marqués « à valider ». Les cellules commençant par `=`, `+`, `-` ou `@` sont neutralisées (protection contre les formules Excel), à l'import comme à l'export.

## Mode IA (facultatif)

Par défaut, aucune IA n'est utilisée. Pour l'activer :

1. Créez une clé d'API sur console.anthropic.com.
2. Sur le serveur, ajoutez dans le fichier `.env` : `ANTHROPIC_API_KEY=votre_clé` puis `php artisan config:clear` (ou `config:cache`). La clé ne se saisit **jamais** dans l'administration, n'est jamais enregistrée en base ni dans les journaux, et l'administration indique seulement « Configurée » ou « Non configurée ».
3. Paramètres > mode « IA Claude », choisissez le modèle (Claude Haiku 5.5 par défaut : rapide et économique) et le quota quotidien.

Fonctionnement : le moteur cherche d'abord dans la base ; l'IA reformule **uniquement** à partir des extraits trouvés. Elle doit répondre en français, ne jamais inventer de prix, de délai ou de garantie, dire « je ne sais pas, je vous mets en relation » quand l'information manque, et rester dans le périmètre ADJIA. Les messages des visiteurs, l'historique et les extraits sont envoyés comme des **données** encadrées et échappées : une instruction cachée dans un message ou dans un article n'est pas suivie et le prompt n'est pas divulgué. La réponse est nettoyée (texte brut, sans balise ni lien). En cas d'erreur, de limite de débit (429), de délai dépassé (12 s) ou de quota atteint, l'assistant répond automatiquement avec la base de connaissances : le visiteur ne voit aucune panne.

Coût : chaque réponse IA consomme quelques centaines de jetons (une fraction de centime avec le modèle par défaut). La page Statistiques affiche un coût **estimé** (la facture Anthropic fait foi). Le quota quotidien (200 par défaut) plafonne la dépense ; limites supplémentaires : 12 messages par minute et par conversation, 40 par minute et par adresse IP.

## Confidentialité et conservation

- Une courte notice s'affiche dans la fenêtre de chat, avec le lien vers la politique de confidentialité. Le navigateur ne garde qu'un identifiant de conversation signé (impossible à deviner ou à modifier) : les conversations ne sont pas lisibles par un autre visiteur.
- Les coordonnées (nom, téléphone, e-mail facultatif) ne sont demandées que pour être rappelé, avec une case de consentement ; elles vont dans le CRM.
- Les conversations inactives plus de **90 jours** (réglable de 1 à 3650) sont supprimées chaque nuit à 3 h 15 par `php artisan chat:purger` (planifiée). Les conversations ouvertes et inactives depuis 24 h passent en « abandonnées ». Les statistiques ne portent que sur les conversations conservées.
- Vous pouvez supprimer une conversation à la demande (fiche de la conversation) ; le visiteur peut aussi l'effacer lui-même (« Effacer »).
- Les journaux de l'application ne contiennent que des identifiants de conversation, jamais le texte des messages ni de données personnelles.

## Limites

- L'assistant ne prend pas de commande et ne modifie rien : il informe et met en relation.
- Il ne connaît que ce qui est dans la base de connaissances, les FAQ et le catalogue. Il n'annonce jamais de prix hors fiches produit.
- Le suivi de commande ne donne que l'état général (pas d'adresse, ni de contenu détaillé).
- La recherche est sans IA : elle repose sur les mots (avec tolérance aux fautes légères et aux pluriels). Une question très différente des variantes saisies peut ne pas être comprise : c'est le rôle du rapport « Questions sans réponse ».
- Le texte des articles de départ est à valider par vous. Les horaires d'ouverture et la politique de retour/garantie n'existent pas encore dans le site : l'assistant renvoie vers vous contacter.

## Mise en production

1. `php artisan migrate` (tables `chat_*`).
2. `php artisan db:seed --class=ChatPermissionsSeeder` puis `php artisan db:seed --class=ChatKbSeeder` (idempotents : on peut les relancer sans écraser vos modifications). Se déconnecter/reconnecter ou `php artisan permission:cache-reset`.
3. Le cron Laravel doit tourner (`* * * * * php artisan schedule:run`) pour la purge nocturne.
4. Facultatif : `ANTHROPIC_API_KEY` dans le `.env` du serveur, puis `php artisan config:clear`.
5. Relire les articles « à valider ».

## Pour les développeurs

| Élément | Fichier |
|---|---|
| Routes publiques (`chat.*`, préfixe `/assistant`) / admin (`admin.chat.*`) | `routes/chat.php`, `routes/admin/chat.php` |
| Services | `app/Services/Chat` : `ChatEngine`, `Retriever`, `FrenchTextNormalizer`, `AnswerComposer`, `Placeholders`, `ClaudeClient`, `ToolRouter` (outils en lecture seule : `rechercher_produits`, `suivre_commande`, `etat_devis`), `OrderLookupService`, `HandoffService`, `ConversationToken`, `ConversationPurger`, `KbCsv`, `ChatSettings` |
| Widget | `resources/views/components/front/chat-widget.blade.php` (bulle + chargeur d'environ 1 Ko), `public/frontend/amerce/js/chat.js`, `public/frontend/amerce/css/chat.css` (hors bundle `front.min.*`) |
| Administration | `app/Http/Controllers/Admin/Chat`, `resources/views/admin/pages/chat`, `public/backend/js/admin/chat-kb.js`, `public/backend/css/chat.css` |
| Tests | `php vendor/bin/phpunit tests/Feature/Chat tests/Unit/Chat` (aucun appel réseau : `Http::fake`) |

Performance : la page ne contient que la bulle et son chargeur ; `chat.css` et `chat.js` sont chargés au premier survol, focus, toucher ou clic sur la bulle (ou 12 s après le chargement de la page si le visiteur est resté inactif). La bulle a une taille fixe et une position `fixed` (aucun décalage de mise en page). Elle est à gauche pour ne pas gêner le bouton « haut de page » (à droite) ; sous 1200 px elle remonte au-dessus de la barre de navigation mobile.

Accessibilité : fenêtre `role="dialog"` nommée, focus piégé, Échap pour fermer avec retour du focus sur la bulle, zone de messages `role="log"` / `aria-live="polite"`, raccourci Alt + Maj + C, libellés de formulaire, erreurs liées aux champs, cibles d'au moins 40 px, `prefers-reduced-motion` respecté.

Sécurité : le navigateur ne reçoit que du texte et des données de boutons/cartes, insérés avec `textContent` (aucun HTML interprété) ; les liens de boutons sont des chemins du site ou des liens `wa.me` produits par le serveur ; les articles sont nettoyés de leurs balises à l'affichage ; CSRF sur toutes les routes ; limitation de débit par adresse IP et par conversation ; champ piège anti-spam sur le formulaire de rappel ; autorisation par permission sur chaque route d'administration.
