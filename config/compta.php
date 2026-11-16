<?php

return [
    /*
    | Comptabilisation automatique des factures, avoirs, paiements, réceptions d'achat et mouvements de caisse.
    | COMPTA_AUTO=false la suspend (les documents ne sont pas perdus : `php artisan compta:generer` les rattrape).
    */
    'automatique' => env('COMPTA_AUTO', true),
];
