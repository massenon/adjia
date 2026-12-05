<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#986848">
    <title>Caisse | {{ $societe ?: config('app.name') }}</title>
    <link rel="manifest" href="{{ route('admin.caisse.manifest', [], false) }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('frontend/amerce/images/logo/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('frontend/amerce/images/logo/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/css/caisse.css') }}">
</head>
<body class="pos" id="pos-racine">
<a class="pos-skip" href="#pos-recherche">Aller à la recherche de produits</a>
<script type="application/json" id="pos-config">@json($config)</script>

<header class="pos-bar">
    <div class="pos-bar__marque">
        <strong>{{ $societe ?: 'Caisse' }}</strong>
        <span id="pos-pv" class="pos-bar__sous"></span>
    </div>
    <div class="pos-bar__centre">
        <span id="pos-conn" class="pos-conn pos-conn--en-ligne" role="status" aria-live="polite"><i class="fas fa-wifi" aria-hidden="true"></i> <span id="pos-conn-txt">En ligne</span></span>
        <button type="button" id="pos-sync" class="pos-btn pos-btn--ghost" title="Envoyer les ventes en attente (F10)"><i class="fas fa-rotate" aria-hidden="true"></i> Synchroniser <span id="pos-attente" class="pos-pastille" hidden>0</span></button>
    </div>
    <div class="pos-bar__droite">
        <span id="pos-session" class="pos-bar__sous"></span>
        <span id="pos-caissier" class="pos-bar__sous"></span>
        <button type="button" id="pos-verrou" class="pos-btn pos-btn--ghost" title="Verrouiller l’écran (Ctrl+L)" aria-label="Verrouiller l’écran"><i class="fas fa-lock" aria-hidden="true"></i></button>
        <button type="button" id="pos-menu" class="pos-btn pos-btn--ghost" aria-haspopup="dialog"><i class="fas fa-bars" aria-hidden="true"></i> Menu</button>
    </div>
</header>

<div id="pos-bandeau" class="pos-bandeau" role="alert" hidden></div>

<main class="pos-main">
    <section class="pos-catalogue" aria-labelledby="pos-t-catalogue">
        <h1 id="pos-t-catalogue" class="pos-sr">Catalogue</h1>
        <div class="pos-recherche">
            <label for="pos-recherche" class="pos-sr">Rechercher un produit par nom ou référence, ou scanner un code-barres</label>
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <input id="pos-recherche" type="search" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Nom, référence ou scan du code-barres (F2)" enterkeyhint="search">
        </div>
        <div id="pos-categories" class="pos-categories" role="group" aria-label="Catégories"></div>
        <div id="pos-grille" class="pos-grille" role="list" aria-label="Produits"></div>
        <p id="pos-vide" class="pos-vide" hidden>Aucun produit ne correspond. Utilisez « Ligne libre » pour un service ou une prestation sur devis.</p>
    </section>

    <aside class="pos-panier" aria-labelledby="pos-t-panier">
        <div class="pos-panier__tete">
            <h2 id="pos-t-panier">Panier</h2>
            <button type="button" id="pos-client" class="pos-btn pos-btn--ghost" title="Choisir un client (F4)"><i class="fas fa-user" aria-hidden="true"></i> <span id="pos-client-txt">Client comptoir</span></button>
        </div>
        <ul id="pos-lignes" class="pos-lignes" aria-live="polite"></ul>
        <p id="pos-panier-vide" class="pos-vide">Panier vide. Touchez un produit ou scannez un code.</p>
        <dl class="pos-totaux">
            <div id="t-remises" hidden><dt>Remises</dt><dd id="t-remises-v"></dd></div>
            <div id="t-ht" hidden><dt>Total HT</dt><dd id="t-ht-v"></dd></div>
            <div id="t-tva" hidden><dt>TVA</dt><dd id="t-tva-v"></dd></div>
            <div class="pos-totaux__ttc"><dt>Total à payer</dt><dd id="t-ttc-v">0 FCFA</dd></div>
        </dl>
        <div class="pos-actions">
            <button type="button" id="pos-libre" class="pos-btn"><i class="fas fa-pen" aria-hidden="true"></i> Ligne libre</button>
            <button type="button" id="pos-remise" class="pos-btn" title="Remise (F6)"><i class="fas fa-percent" aria-hidden="true"></i> Remise</button>
            <button type="button" id="pos-suspendre" class="pos-btn" title="Mettre en attente (F8)"><i class="fas fa-pause" aria-hidden="true"></i> Mettre en attente</button>
            <button type="button" id="pos-attente-liste" class="pos-btn"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i> Tickets en attente <span id="pos-susp-n" class="pos-pastille" hidden>0</span></button>
            <button type="button" id="pos-annuler" class="pos-btn pos-btn--danger"><i class="fas fa-trash" aria-hidden="true"></i> Annuler</button>
        </div>
        <button type="button" id="pos-payer" class="pos-btn pos-btn--primaire pos-btn--grand" disabled title="Payer (F9)"><i class="fas fa-cash-register" aria-hidden="true"></i> Payer (F9)</button>
    </aside>
</main>

<div id="pos-toasts" class="pos-toasts" role="status" aria-live="polite"></div>

{{-- Écran verrouillé par le code PIN du caissier --}}
<div id="pos-verrouille" class="pos-verrouille" role="dialog" aria-modal="true" aria-labelledby="pin-t" hidden>
    <form id="pin-form" class="pos-carte" autocomplete="off">
        <h2 id="pin-t"><i class="fas fa-lock" aria-hidden="true"></i> Écran verrouillé</h2>
        <p>Caisse de <strong id="pin-nom"></strong>. Saisissez votre code PIN pour continuer.</p>
        <label for="pin-code">Code PIN</label>
        <input id="pin-code" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" required>
        <p id="pin-erreur" class="pos-erreur" role="alert" hidden></p>
        <button type="submit" class="pos-btn pos-btn--primaire pos-btn--grand">Déverrouiller</button>
    </form>
</div>

{{-- Ouverture de caisse --}}
<dialog id="d-ouverture" class="pos-dialog pos-dialog--xl" aria-labelledby="ouv-t">
    <form id="ouv-form" method="dialog" novalidate>
        <header><h2 id="ouv-t">Ouverture de caisse</h2></header>
        <div class="pos-dialog__corps pos-2col">
            <div>
                <div class="pos-champ"><label for="ouv-pv">Point de vente</label><select id="ouv-pv"></select></div>
                <div class="pos-champ"><label for="ouv-fond">Fond de caisse (FCFA)</label><input id="ouv-fond" inputmode="numeric" autocomplete="off" value="0" required><span class="pos-aide">Espèces présentes dans le tiroir à l’ouverture.</span></div>
                <div class="pos-champ"><label for="ouv-note">Note (facultatif)</label><input id="ouv-note" maxlength="500"></div>
                <p id="ouv-erreur" class="pos-erreur" role="alert" hidden></p>
            </div>
            <div class="pos-panneau">
                <h3>Avant de commencer</h3>
                <ul>
                    <li>Comptez les espèces du tiroir et saisissez le fond de caisse.</li>
                    <li>Un seul caissier peut ouvrir la caisse d’un point de vente à la fois.</li>
                    <li>L’ouverture demande une connexion Internet ; ensuite, vous pouvez vendre hors ligne.</li>
                </ul>
                <p id="ouv-etat" class="pos-aide"></p>
            </div>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Annuler</button><button type="submit" class="pos-btn pos-btn--primaire">Ouvrir la caisse</button></footer>
    </form>
</dialog>

{{-- Clôture de caisse --}}
<dialog id="d-cloture" class="pos-dialog pos-dialog--xl" aria-labelledby="clo-t">
    <form id="clo-form" method="dialog" novalidate>
        <header><h2 id="clo-t">Clôture de caisse</h2></header>
        <div class="pos-dialog__corps pos-2col">
            <div>
                <div class="pos-champ"><label for="clo-especes">Espèces comptées dans le tiroir (FCFA)</label><input id="clo-especes" inputmode="numeric" autocomplete="off" required><span class="pos-aide">Comptez tout le tiroir, fond de caisse compris. L’écart avec le montant attendu est calculé à la clôture.</span></div>
                <div class="pos-champ"><label for="clo-note">Note (facultatif)</label><input id="clo-note" maxlength="500"></div>
                <p id="clo-bloc" class="pos-erreur" role="alert" hidden></p>
                <p id="clo-erreur" class="pos-erreur" role="alert" hidden></p>
            </div>
            <div class="pos-panneau" id="clo-resume"><h3>Résumé de la session</h3><p class="pos-aide">Chargement…</p></div>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Annuler</button><button type="submit" id="clo-valider" class="pos-btn pos-btn--primaire">Clôturer la caisse</button></footer>
    </form>
</dialog>

{{-- Paiement (mixte possible) --}}
<dialog id="d-paiement" class="pos-dialog pos-dialog--xl" aria-labelledby="pay-t">
    <form id="pay-form" method="dialog" novalidate>
        <header><h2 id="pay-t">Paiement</h2></header>
        <div class="pos-dialog__corps pos-2col">
            <div>
                <p class="pos-grand-total">À payer : <strong id="pay-total">0 FCFA</strong></p>
                <fieldset class="pos-modes"><legend>Mode de paiement</legend><div id="pay-modes" role="radiogroup"></div></fieldset>
                <div class="pos-champ"><label for="pay-montant" id="pay-montant-l">Montant (FCFA)</label><input id="pay-montant" inputmode="numeric" autocomplete="off"></div>
                <div id="pay-rapide" class="pos-rapide" aria-label="Montants rapides"></div>
                <div class="pos-champ" id="pay-ref-c" hidden><label for="pay-ref">Référence de la transaction</label><input id="pay-ref" maxlength="120" autocomplete="off"></div>
                <fieldset class="pos-modes" id="pay-op-c" hidden><legend>Opérateur</legend>
                    <label class="pos-radio"><input type="radio" name="pay-op" value="mtn"> MTN</label>
                    <label class="pos-radio"><input type="radio" name="pay-op" value="moov"> Moov</label>
                </fieldset>
                <button type="button" id="pay-ajouter" class="pos-btn pos-btn--primaire">Ajouter ce paiement</button>
            </div>
            <div class="pos-panneau">
                <h3>Encaissé</h3>
                <ul id="pay-liste" class="pos-liste-pay"></ul>
                <dl class="pos-totaux pos-totaux--cmp">
                    <div><dt>Reste à payer</dt><dd id="pay-reste">0 FCFA</dd></div>
                    <div id="pay-rendu-c" hidden><dt>Monnaie à rendre</dt><dd id="pay-rendu" class="pos-rendu">0 FCFA</dd></div>
                </dl>
                <p id="pay-erreur" class="pos-erreur" role="alert" hidden></p>
            </div>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Retour au panier</button><button type="submit" id="pay-valider" class="pos-btn pos-btn--primaire" disabled>Valider la vente</button></footer>
    </form>
</dialog>

{{-- Vente enregistrée : ticket, WhatsApp, nouvelle vente --}}
<dialog id="d-succes" class="pos-dialog" aria-labelledby="suc-t">
    <header><h2 id="suc-t"><i class="fas fa-circle-check" aria-hidden="true"></i> Vente enregistrée</h2></header>
    <div class="pos-dialog__corps">
        <p id="suc-resume"></p>
        <p id="suc-rendu" class="pos-rendu" hidden></p>
        <p id="suc-avert" class="pos-erreur" hidden></p>
        <div class="pos-champ"><label for="suc-tel">Numéro WhatsApp du client (pour envoyer le reçu)</label><input id="suc-tel" type="tel" inputmode="tel" autocomplete="off" placeholder="+229 …"></div>
    </div>
    <footer>
        <button type="button" id="suc-imprimer" class="pos-btn"><i class="fas fa-print" aria-hidden="true"></i> Imprimer le ticket</button>
        <button type="button" id="suc-wa" class="pos-btn"><i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp</button>
        <button type="button" id="suc-nouvelle" class="pos-btn pos-btn--primaire">Nouvelle vente</button>
    </footer>
</dialog>

{{-- Client --}}
<dialog id="d-client" class="pos-dialog pos-dialog--xl" aria-labelledby="cli-t">
    <form id="cli-form" method="dialog" novalidate>
        <header><h2 id="cli-t">Client</h2></header>
        <div class="pos-dialog__corps pos-2col">
            <div>
                <div class="pos-champ"><label for="cli-q">Rechercher par nom ou téléphone</label><input id="cli-q" type="search" autocomplete="off"></div>
                <ul id="cli-liste" class="pos-liste-choix"></ul>
            </div>
            <div class="pos-panneau">
                <h3>Nouveau client</h3>
                <div class="pos-champ"><label for="cli-nom">Nom</label><input id="cli-nom" maxlength="150" autocomplete="off"></div>
                <div class="pos-champ"><label for="cli-tel">Téléphone</label><input id="cli-tel" type="tel" inputmode="tel" maxlength="30" autocomplete="off"></div>
                <button type="button" id="cli-creer" class="pos-btn pos-btn--primaire">Utiliser ce nouveau client</button>
                <p class="pos-aide">Le client est créé dans le CRM à la validation de la vente.</p>
                <button type="button" id="cli-comptoir" class="pos-btn">Client comptoir (anonyme)</button>
            </div>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Fermer</button></footer>
    </form>
</dialog>

{{-- Remise --}}
<dialog id="d-remise" class="pos-dialog" aria-labelledby="rem-t">
    <form id="rem-form" method="dialog" novalidate>
        <header><h2 id="rem-t">Remise</h2></header>
        <div class="pos-dialog__corps">
            <p id="rem-interdit" class="pos-erreur" hidden>Vous n’avez pas le droit d’accorder une remise.</p>
            <div id="rem-champs">
                <div class="pos-champ"><label for="rem-cible">Appliquer à</label><select id="rem-cible"></select></div>
                <div class="pos-champ"><label for="rem-type">Type</label><select id="rem-type"><option value="pct">Pourcentage (%)</option><option value="montant">Montant (FCFA, sur le total HT)</option></select></div>
                <div class="pos-champ"><label for="rem-valeur">Valeur</label><input id="rem-valeur" inputmode="decimal" autocomplete="off"><span class="pos-aide" id="rem-plafond"></span></div>
            </div>
            <p id="rem-erreur" class="pos-erreur" role="alert" hidden></p>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Annuler</button><button type="submit" id="rem-ok" class="pos-btn pos-btn--primaire">Appliquer</button></footer>
    </form>
</dialog>

{{-- Ligne libre --}}
<dialog id="d-libre" class="pos-dialog" aria-labelledby="lib-t">
    <form id="lib-form" method="dialog" novalidate>
        <header><h2 id="lib-t">Ligne libre</h2></header>
        <div class="pos-dialog__corps">
            <div class="pos-champ"><label for="lib-des">Désignation (service, main-d’œuvre, travail sur devis…)</label><input id="lib-des" maxlength="190" required autocomplete="off"></div>
            <div class="pos-champ"><label for="lib-prix">Prix unitaire (FCFA)</label><input id="lib-prix" inputmode="numeric" required autocomplete="off"></div>
            <div class="pos-champ"><label for="lib-qte">Quantité</label><input id="lib-qte" inputmode="decimal" value="1" required autocomplete="off"></div>
            <p id="lib-erreur" class="pos-erreur" role="alert" hidden></p>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Annuler</button><button type="submit" class="pos-btn pos-btn--primaire">Ajouter au panier</button></footer>
    </form>
</dialog>

{{-- Mouvement de caisse --}}
<dialog id="d-mouvement" class="pos-dialog pos-dialog--xl" aria-labelledby="mvt-t">
    <form id="mvt-form" method="dialog" novalidate>
        <header><h2 id="mvt-t">Mouvement de caisse</h2></header>
        <div class="pos-dialog__corps pos-2col">
            <div>
                <div class="pos-champ"><label for="mvt-type">Type</label><select id="mvt-type"><option value="depense">Dépense</option><option value="retrait">Retrait</option><option value="depot">Dépôt</option></select></div>
                <div class="pos-champ"><label for="mvt-montant">Montant (FCFA)</label><input id="mvt-montant" inputmode="numeric" autocomplete="off" required></div>
                <div class="pos-champ"><label for="mvt-motif">Motif</label><input id="mvt-motif" maxlength="255" required autocomplete="off"></div>
            </div>
            <div>
                <div class="pos-champ"><label for="mvt-just">Justificatif (n° de facture pro forma, de reçu…)</label><input id="mvt-just" maxlength="190" autocomplete="off"></div>
                <div class="pos-champ"><label for="mvt-fichier">Pièce jointe (JPG, PNG ou PDF, 2 Mo)</label><input id="mvt-fichier" type="file" accept=".jpg,.jpeg,.png,.pdf"></div>
                <p class="pos-aide">Nécessite une connexion Internet. Dépenses et retraits sont tracés dans le journal d’audit.</p>
                <p id="mvt-erreur" class="pos-erreur" role="alert" hidden></p>
            </div>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Annuler</button><button type="submit" class="pos-btn pos-btn--primaire">Enregistrer</button></footer>
    </form>
</dialog>

{{-- Tickets en attente --}}
<dialog id="d-attente" class="pos-dialog" aria-labelledby="att-t">
    <header><h2 id="att-t">Tickets en attente</h2></header>
    <div class="pos-dialog__corps"><ul id="att-liste" class="pos-liste-choix"></ul><p id="att-vide" class="pos-aide">Aucun ticket en attente.</p></div>
    <footer><button type="button" class="pos-btn" data-fermer>Fermer</button></footer>
</dialog>

{{-- Ventes de cet appareil (file de synchronisation) --}}
<dialog id="d-file" class="pos-dialog pos-dialog--xl" aria-labelledby="fil-t">
    <header><h2 id="fil-t">Ventes de cet appareil</h2></header>
    <div class="pos-dialog__corps">
        <p class="pos-aide">En attente : enregistrées sur l’appareil, pas encore envoyées. En erreur : refusées par le serveur, à corriger puis à renvoyer. Rien n’est supprimé tant que la vente n’est pas envoyée.</p>
        <ul id="fil-liste" class="pos-liste-choix"></ul><p id="fil-vide" class="pos-aide">Aucune vente enregistrée sur cet appareil.</p>
    </div>
    <footer><button type="button" id="fil-export" class="pos-btn"><i class="fas fa-download" aria-hidden="true"></i> Exporter (JSON)</button><button type="button" class="pos-btn" data-fermer>Fermer</button></footer>
</dialog>

{{-- Menu --}}
<dialog id="d-menu" class="pos-dialog" aria-labelledby="men-t">
    <header><h2 id="men-t">Menu de la caisse</h2></header>
    <div class="pos-dialog__corps pos-menu">
        <button type="button" class="pos-btn" id="m-file"><i class="fas fa-list" aria-hidden="true"></i> Ventes de cet appareil</button>
        <button type="button" class="pos-btn" id="m-mouvement"><i class="fas fa-money-bill-transfer" aria-hidden="true"></i> Mouvement de caisse</button>
        <button type="button" class="pos-btn" id="m-cloture"><i class="fas fa-lock" aria-hidden="true"></i> Clôturer la caisse</button>
        <button type="button" class="pos-btn" id="m-pin"><i class="fas fa-key" aria-hidden="true"></i> Mon code PIN</button>
        <a class="pos-btn" id="m-historique" href="#"><i class="fas fa-receipt" aria-hidden="true"></i> Historique et retours</a>
        <a class="pos-btn" id="m-admin" href="#"><i class="fas fa-gauge-high" aria-hidden="true"></i> Tableau de bord</a>
        <button type="button" class="pos-btn" id="m-aide"><i class="fas fa-keyboard" aria-hidden="true"></i> Raccourcis clavier</button>
        <button type="button" class="pos-btn pos-btn--danger" id="m-quitter"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Se déconnecter</button>
    </div>
    <footer><button type="button" class="pos-btn" data-fermer>Fermer</button></footer>
</dialog>

{{-- Code PIN personnel --}}
<dialog id="d-pin" class="pos-dialog" aria-labelledby="pind-t">
    <form id="pind-form" method="dialog" novalidate>
        <header><h2 id="pind-t">Mon code PIN</h2></header>
        <div class="pos-dialog__corps">
            <p class="pos-aide">Le code PIN (4 à 6 chiffres) verrouille l’écran entre deux clients. Il est enregistré sous forme chiffrée.</p>
            <div class="pos-champ"><label for="pind-pin">Nouveau code PIN</label><input id="pind-pin" type="password" inputmode="numeric" maxlength="6" autocomplete="new-password"></div>
            <div class="pos-champ"><label for="pind-conf">Confirmer le code PIN</label><input id="pind-conf" type="password" inputmode="numeric" maxlength="6" autocomplete="new-password"></div>
            <div class="pos-champ"><label for="pind-mdp">Votre mot de passe</label><input id="pind-mdp" type="password" autocomplete="current-password"></div>
            <p id="pind-erreur" class="pos-erreur" role="alert" hidden></p>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Annuler</button><button type="submit" class="pos-btn pos-btn--primaire">Enregistrer</button></footer>
    </form>
</dialog>

{{-- Session expirée : reconnexion sans quitter l'écran (la file de ventes est conservée) --}}
<dialog id="d-reauth" class="pos-dialog" aria-labelledby="rea-t">
    <form id="rea-form" method="dialog" novalidate>
        <header><h2 id="rea-t">Session expirée</h2></header>
        <div class="pos-dialog__corps">
            <p>Reconnectez-vous pour continuer. Vos ventes en attente sont conservées sur cet appareil.</p>
            <div class="pos-champ"><label for="rea-email">Adresse e-mail</label><input id="rea-email" type="email" autocomplete="username" required></div>
            <div class="pos-champ"><label for="rea-mdp">Mot de passe</label><input id="rea-mdp" type="password" autocomplete="current-password" required></div>
            <p id="rea-erreur" class="pos-erreur" role="alert" hidden></p>
        </div>
        <footer><button type="button" class="pos-btn" data-fermer>Plus tard</button><button type="submit" class="pos-btn pos-btn--primaire">Se reconnecter</button></footer>
    </form>
</dialog>

{{-- Raccourcis --}}
<dialog id="d-aide" class="pos-dialog" aria-labelledby="aid-t">
    <header><h2 id="aid-t">Raccourcis clavier</h2></header>
    <div class="pos-dialog__corps">
        <table class="pos-raccourcis"><tbody>
            <tr><th scope="row"><kbd>F2</kbd></th><td>Rechercher un produit (ou scanner un code-barres)</td></tr>
            <tr><th scope="row"><kbd>F4</kbd></th><td>Choisir un client</td></tr>
            <tr><th scope="row"><kbd>F6</kbd></th><td>Remise</td></tr>
            <tr><th scope="row"><kbd>F8</kbd></th><td>Mettre le ticket en attente</td></tr>
            <tr><th scope="row"><kbd>F9</kbd></th><td>Payer</td></tr>
            <tr><th scope="row"><kbd>F10</kbd></th><td>Synchroniser les ventes en attente</td></tr>
            <tr><th scope="row"><kbd>Ctrl</kbd> + <kbd>L</kbd></th><td>Verrouiller l’écran (code PIN)</td></tr>
            <tr><th scope="row"><kbd>Entrée</kbd></th><td>Dans la recherche : ajoute le produit scanné ou le premier résultat</td></tr>
            <tr><th scope="row"><kbd>Échap</kbd></th><td>Fermer la fenêtre ouverte, ou vider la recherche</td></tr>
        </tbody></table>
    </div>
    <footer><button type="button" class="pos-btn pos-btn--primaire" data-fermer>Fermer</button></footer>
</dialog>

<script src="{{ asset('backend/js/caisse/vendor/qrcode.js') }}"></script>
<script src="{{ asset('backend/js/caisse/cart.js') }}"></script>
<script src="{{ asset('backend/js/caisse/store.js') }}"></script>
<script src="{{ asset('backend/js/caisse/queue.js') }}"></script>
<script src="{{ asset('backend/js/caisse/catalogue.js') }}"></script>
<script src="{{ asset('backend/js/caisse/sync.js') }}"></script>
<script src="{{ asset('backend/js/caisse/ticket.js') }}"></script>
<script src="{{ asset('backend/js/caisse/pos.js') }}"></script>
</body>
</html>
