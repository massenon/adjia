<?php

namespace App\Support\Facturation;

/** Affichage des montants : « 1 250 000 FCFA » avec espace fine insécable (U+202F) entre les milliers. */
class Money
{
    public static function fcfa(int|string|null $montant): string
    {
        return self::nombre($montant) . "\u{00A0}FCFA";
    }

    public static function nombre(int|string|null $montant): string
    {
        $v = (int) $montant;

        return ($v < 0 ? '-' : '') . number_format(abs($v), 0, ',', "\u{202F}");
    }
}
