# E-mails, relance de panier et commande invité

Tous les messages sont en français, vouvoiement, avec le logo et les coordonnées lus dans les réglages du site (`main_logo`, `call_us`, `whatsapp`, `email`, `address`, `state`, `country`). Couleur de marque : `#2F3BA2`.

## Messages

| Message | Classe (`app/Mail`) | Déclencheur | Désinscription |
|---|---|---|---|
| Confirmation de commande | `OrderConfirmationMail` | commande enregistrée au paiement (si une adresse e-mail est connue) | non (message de service) |
| Paiement reçu | `PaymentReceivedMail` | `Payment_Status` passe à « payé » (`OrderEmailObserver`) | non |
| En fabrication / expédiée / livrée | `OrderStatusMail` | `Order_Status` = 2, 3 ou 4 (changement par l'admin) | non |
| Relance panier 1, 2, 3 | `AbandonedCartMail` | commande `adjia:relance-paniers` | oui |
| Demande d'avis | `ReviewRequestMail` | commande `adjia:demandes-avis`, 3 jours après la livraison | oui |
| Bienvenue newsletter | `NewsletterWelcomeMail` | création d'un abonné | oui |
| Réponse au formulaire de contact | `ContactAutoReplyMail` | création d'un message de contact | non |

Chaque message a une vue HTML (`resources/views/emails/*.blade.php`, CSS en ligne, responsive, mode sombre toléré) et une version texte brut (`resources/views/emails/text/*`). Les textes sont dans ces vues. Les envois passent par `SafeMailer` : adresse invalide ou désinscrite ignorée, erreur d'envoi journalisée sans bloquer le client.

Aperçu avec données factices : **Admin > CRM > Aperçu des e-mails** (`/admin/emails/apercu`), versions HTML et texte, sans envoi.

## Relance de panier abandonné

1. Au paiement (`/commande`), une case **non cochée par défaut** demande le consentement : « rappel par e-mail ou WhatsApp si je ne termine pas ma commande ». Sans case cochée, rien n'est enregistré.
2. Si elle est cochée, le panier de la session est enregistré côté serveur (table `abandoned_carts`) dès que e-mail ou téléphone sont saisis, et à l'envoi du formulaire pour un paiement en ligne (FedaPay, KKiaPay) non terminé. Le navigateur n'envoie jamais le contenu ni les prix.
3. `php artisan adjia:relance-paniers`, planifiée **toutes les 15 minutes** :

| Étape | Délai depuis la dernière activité du panier | Contenu |
|---|---|---|
| 1 | 1 h | articles, total, bouton « Finaliser ma commande » |
| 2 | 24 h | aide (dimensions, couleurs, devis), WhatsApp pré-rempli |
| 3 | 72 h | dernier rappel, sans engagement |

Règles : une étape à la fois, au moins 12 h entre deux e-mails, **3 e-mails maximum**, arrêt dès qu'une commande du client est payée (ou si le client se désinscrit), panier clos après 10 jours. Au plus une fois par étape (le compteur est incrémenté sous verrou avant l'envoi : un envoi échoué n'est pas rejoué). Aucune remise ni urgence inventée.
4. Si un téléphone est connu, une relance CRM « WhatsApp » à traiter par l'équipe est créée (client trouvé ou créé par téléphone/e-mail, message pré-rempli). Elle est annulée si la commande est payée.
5. Le bouton de l'e-mail (`/panier/reprendre/{jeton}`) remet les articles dans le panier aux prix actuels du catalogue et ouvre `/commande`.
6. Commandes WhatsApp, virement ou paiement à la livraison : pas de relance e-mail (suivi humain via le CRM).

## Planification (cron)

```
* * * * * cd /chemin/du/site && php artisan schedule:run >> /dev/null 2>&1
```

Le planificateur lance `adjia:relance-paniers` (15 min) et `adjia:demandes-avis` (toutes les heures). Sans cron, rien ne part.

## File d'attente

Les mailables sont mis en file (`ShouldQueue`, file `default`). Avec `QUEUE_CONNECTION=sync` (réglage actuel) ils partent immédiatement, sans worker. Avec `database` ou `redis` : `php artisan queue:work` doit tourner en permanence (Supervisor). L'expéditeur est `MAIL_FROM_ADDRESS`, sinon l'e-mail des réglages du site ; renseigner `MAIL_*` dans `.env`.

## Désinscription

Les e-mails commerciaux contiennent un lien signé (`/emails/desinscription?e=...&signature=...`, en-tête `List-Unsubscribe`). La page demande une confirmation (un simple GET ne désinscrit pas), puis ajoute l'adresse à `email_optouts`, arrête les relances en cours et retire le consentement newsletter du CRM. Les e-mails de commande restent envoyés.

## Commande invité (`/commande`)

Un seul formulaire pour client connecté et invité : nom, téléphone, adresse de livraison (obligatoires), e-mail et ville facultatifs, pays (Bénin par défaut). Moyens : FedaPay, KKiaPay, WhatsApp. Le montant est recalculé côté serveur ; l'invité accède aux retours de paiement de sa propre commande via sa session (`guest_orders`). Commande et lignes sont créées dans une transaction : en cas d'erreur le panier est conservé. Messages d'erreur en français, résumé collant et barre de total sur mobile.

## Tests

`php artisan test --filter=Emails`, `--filter=Checkout` (base `adjia_refonte_test`, `Mail::fake()`, aucun appel réseau).
