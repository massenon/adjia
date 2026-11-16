# Demande de devis gratuit (modale)

Tous les boutons « Demander un devis » du site ouvrent une modale Bootstrap accessible (focus piégé, Échap, `aria-labelledby`), au design Amerce (`.modal-log`, `.tf-field`).

## Composants

| Élément | Fichier |
|---|---|
| Modale (une seule, incluse dans le layout master) | `resources/views/components/front/quote-modal.blade.php` |
| Script (inclus dans le bundle `front.min.js`) | `public/frontend/amerce/js/quote.js` |
| Styles (`.modal-quote`) | fin de `public/frontend/amerce/css/adjia.css` |
| Route `POST /devis` (`devis.store`, `throttle:6,1`) | `routes/devis.php` |
| Validation | `app/Http/Requests/QuoteRequest.php` |
| Contrôleur | `app/Http/Controllers/Frontend/QuoteController.php` |
| CRM + historique | `app/Services/Crm/DevisService.php` |
| Accusé de réception | `app/Mail/DevisAccuseMail.php` (+ `emails/accuse-devis`), envoyé via `SafeMailer` |
| Liste des services | `config/adjia-services.php` (cinq services) + `App\Support\Quote\QuoteServices` (+ « Autre / produit du catalogue ») |
| Admin « Demandes de devis » (menu Marketing et SEO) | `routes/admin/devis.php`, `Admin/DevisController` |

## Ouvrir la modale

- Ajouter `data-quote-open` sur un lien ou un bouton. Facultatif : `data-quote-service="decoupe-cnc"` (identifiant du service, ou `autre`) et `data-quote-product="Nom du produit"` (affiché dans la modale et envoyé).
- Valeur par défaut d'une page : `@section('quote_service', 'impression')` dans la vue.
- Sans JavaScript, le lien garde son `href` (page contact).
- Repli : un lien dont le texte contient « devis » et qui pointe vers `/contact` ouvre aussi la modale. Les liens de `front/index.blade.php` (accueil) en profitent sans modification ; il reste préférable d'y ajouter `data-quote-open`.

## Champs et sécurité

- Nom, téléphone/WhatsApp et consentement obligatoires ; e-mail, dimensions/quantité, message et fichier facultatifs.
- Fichier : PDF, PNG, JPG, SVG, 5 Mo maximum. Le type est lu dans le contenu (finfo), l'extension annoncée doit correspondre, un SVG contenant script, `foreignObject`, attribut `on*` ou `javascript:` est refusé. Stockage dans `storage/app/devis` (hors public) sous un nom aléatoire de 40 caractères ; téléchargement admin uniquement (`Content-Type: application/octet-stream`, `nosniff`).
- Honeypot `website` (réponse 200 identique, rien n'est enregistré), CSRF, `throttle:6,1` par IP.

## Ce que crée une demande

1. Client CRM (retrouvé par e-mail ou téléphone/WhatsApp normalisé, sinon créé, source « site », étiquette « devis »).
2. Opportunité « Devis: <service> », étape « nouveau », montant 0 (convention du CRM : « 0 tant que le devis n'est pas chiffré » ; la colonne n'est pas nullable). Une seconde demande identique du même client dans les 24 h réutilise l'opportunité et ne crée pas de nouvelle relance.
3. Relance WhatsApp à J+1.
4. Une ligne `contactuses` (historique « Messages de contact »), une interaction CRM et une ligne `devis_demandes` (service, produit, dimensions, pièce jointe).
5. E-mail d'accusé de réception si une adresse est fournie.

Réponse JSON : `200 {message, whatsapp_url}` ou `422 {errors}`. `whatsapp_url` (`wa.me`, message pré-rempli avec le résumé) est construit avec le réglage `whatsapp` (repli sur `call_us`) ; le bouton « Continuer sur WhatsApp » n'apparaît que si un numéro existe.

## Tests

`php vendor/bin/phpunit tests/Feature/Quote` : validation 422, honeypot, mauvais type MIME et SVG piégé, fichier trop gros, stockage hors public, client/opportunité/relance/contact, idempotence, accusé e-mail, throttle, présence unique de la modale.
