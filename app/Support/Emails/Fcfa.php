<?php

namespace App\Support\Emails;

class Fcfa
{
    public static function format($amount): string
    {
        // Espace insécable : le montant ne se coupe pas en fin de ligne.
        return number_format((float) $amount, 0, ',', "\u{202F}") . "\u{00A0}FCFA";
    }
}
