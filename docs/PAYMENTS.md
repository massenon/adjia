# Paiements et commande WhatsApp

Trois moyens de commande sont actifs par défaut au paiement (`/commande`) :

| Moyen | Clés requises | Fonctionnement |
|---|---|---|
| FedaPay | oui | La commande est enregistrée « en attente », puis le client est redirigé vers la page de paiement FedaPay (Mobile Money, carte). |
| KKiaPay | oui | La commande est enregistrée « en attente », puis le widget KKiaPay s'ouvre sur `/paiement/kkiapay/{n° de commande}`. |
| Commande par WhatsApp | non | La commande est enregistrée « en attente », puis le client est redirigé vers `wa.me/<numéro>?text=<récapitulatif>`. |

Le numéro WhatsApp vient du réglage `whatsapp` (table `settings`, repli sur `call_us`), jamais du code.
Les boutons « Commander via WhatsApp » de la fiche produit, du tiroir panier et de la page panier utilisent le même service
(`App\Http\Services\WhatsappOrderService`).

Tant que les clés d'une passerelle ne sont pas renseignées, la sélectionner au paiement affiche un message
« mode de paiement indisponible » et **aucune commande n'est créée**.

## Variables d'environnement (`.env`, jamais dans git)

```
FEDAPAY_PUBLIC_KEY=
FEDAPAY_SECRET_KEY=
FEDAPAY_ENV=sandbox          # sandbox ou live
FEDAPAY_WEBHOOK_SECRET=

KKIAPAY_PUBLIC_KEY=
KKIAPAY_PRIVATE_KEY=
KKIAPAY_SECRET=
KKIAPAY_SANDBOX=true         # true ou false
```

Après modification : `php artisan config:clear` (ou `config:cache` en production).

## URL à déclarer chez les prestataires

| Prestataire | Où | URL |
|---|---|---|
| FedaPay | Tableau de bord > Webhooks (événement `transaction.approved`) | `https://<domaine>/webhooks/fedapay` |
| KKiaPay | Tableau de bord > Développeurs > Webhook (renseigner le même secret que `KKIAPAY_SECRET`) | `https://<domaine>/webhooks/kkiapay` |

Les URL de retour (`/paiement/fedapay/retour/{commande}`, `/paiement/kkiapay/verification/{commande}`) sont générées par l'application.

## Règles de sécurité appliquées

- Le montant est toujours recalculé côté serveur (panier -> commande enregistrée) ; le client n'envoie jamais de montant.
- Une commande n'est marquée payée (`Payment_Status = PAYMENT_SUCCESS`) que si la transaction relue **auprès de l'API du prestataire** est payée,
  en `XOF`, au montant exact de la commande, et porte la référence de la commande (`App\Http\Services\Payments\PaymentConfirmation`).
- Idempotence : verrou de ligne + statut ; un webhook rejoué ne change rien ; une transaction déjà utilisée par une autre commande est refusée.
- FedaPay : signature `X-FEDAPAY-SIGNATURE` vérifiée avec `FEDAPAY_WEBHOOK_SECRET` (tolérance 5 min), puis transaction relue par l'API.
- KKiaPay : en-tête `x-kkiapay-secret` comparé à `KKIAPAY_SECRET`, puis transaction relue par `POST /api/v1/transactions/status`. Le contenu du webhook n'est jamais cru.
- Routes `/webhooks/*` exclues du CSRF (`VerifyCsrfToken::$except`) ; limitation de débit (60/min webhooks, 30/min retours).
- Pas d'IDOR : les retours navigateur exigent d'être connecté et propriétaire de la commande.
- Les journaux (`storage/logs`) contiennent n° de commande, mode, identifiant de transaction et raison de refus, jamais de clé ni de payload.

## Tests en sandbox

1. Créer un compte sandbox, renseigner les clés dans `.env` (`FEDAPAY_ENV=sandbox`, `KKIAPAY_SANDBOX=true`).
2. Exposer le site local (ex. tunnel HTTPS) pour recevoir les webhooks, et déclarer les URL ci-dessus.
3. Ajouter un article au panier, se connecter, choisir le mode puis payer.
   - FedaPay sandbox : utiliser les numéros Mobile Money et cartes de test indiqués dans la documentation FedaPay (docs.fedapay.com, rubrique « Tests »).
   - KKiaPay sandbox : numéros de test de la documentation KKiaPay (docs.kkiapay.me, rubrique « Test / Sandbox »).
4. Vérifier : la commande passe à `Payment_Status = 1` (payée) et la page « Commande confirmée » s'affiche.
5. Rejouer le webhook depuis le tableau de bord du prestataire : la commande ne change pas.

Les numéros et cartes de test évoluent : se référer à la documentation en ligne des prestataires.

## Tests automatisés

`php artisan test --filter=Payments` (aucun appel réseau : API simulées).
Les tests utilisent la base MySQL dédiée `adjia_refonte_test` (voir `phpunit.xml`) avec `DatabaseTransactions` : rien n'est conservé.
Préparation : `mysql -uroot -e "create database adjia_refonte_test"` puis `DB_DATABASE=adjia_refonte_test php artisan migrate`.

## Statut des passerelles

Sans afficher les clés : `php artisan tinker --execute="foreach (['fedapay','kkiapay','whatsapp'] as \$s) echo \$s.' : '.(resolve(config(\"services.\$s.class\"))->isConfigured() ? 'configurée' : 'non configurée').PHP_EOL;"`

## Checklist de mise en production

- [ ] Clés **live** dans le `.env` du serveur ; `FEDAPAY_ENV=live`, `KKIAPAY_SANDBOX=false`.
- [ ] `FEDAPAY_WEBHOOK_SECRET` et `KKIAPAY_SECRET` renseignés (sinon les webhooks sont refusés).
- [ ] URL de webhook déclarées en HTTPS chez FedaPay et KKiaPay.
- [ ] `APP_URL` en HTTPS (utilisé pour l'URL de retour FedaPay), `php artisan config:cache`.
- [ ] `php artisan migrate` exécuté (ajoute FedaPay, KKiaPay et WhatsApp à `payment_platforms`, sans doublon).
- [ ] Réglage `whatsapp` (admin > réglages) = `+229 63 77 87 79`.
- [ ] Un paiement réel de faible montant effectué et vérifié de bout en bout (commande payée, webhook reçu).
- [ ] Clés jamais committées ; ancien `.env.example` du dépôt contenant des clés Stripe/Google d'origine à révoquer et remplacer.
- [ ] Surveiller `storage/logs` (`paiement.rejete`, `fedapay.webhook_signature_invalide`, `kkiapay.webhook_secret_invalide`).
