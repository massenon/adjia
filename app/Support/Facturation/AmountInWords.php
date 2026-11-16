<?php

namespace App\Support\Facturation;

/**
 * Montant en lettres, en français (orthographe de 1990 non retenue : traits d'union classiques ; « quatre-vingts »,
 * « cent » et « vingt » prennent un s seulement quand ils terminent le nombre ; « mille » est invariable).
 */
class AmountInWords
{
    private const UNITES = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze',
        'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];

    private const DIZAINES = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    private const ECHELLES = [
        1000000000 => ['milliard', 'milliards'],
        1000000 => ['million', 'millions'],
    ];

    public static function francs(int $montant): string
    {
        $mots = ($montant < 0 ? 'moins ' : '') . self::nombre(abs($montant));
        $unite = abs($montant) >= 1000000 && abs($montant) % 1000000 === 0 ? 'de francs CFA' : (abs($montant) > 1 ? 'francs CFA' : 'franc CFA');

        return $mots . ' ' . $unite;
    }

    public static function nombre(int $n): string
    {
        if ($n < 1000) {
            return self::moinsDeMille($n, true);
        }
        foreach (self::ECHELLES as $valeur => [$singulier, $pluriel]) {
            if ($n >= $valeur) {
                $quotient = intdiv($n, $valeur);
                $reste = $n % $valeur;
                $texte = self::nombre($quotient) . ' ' . ($quotient > 1 ? $pluriel : $singulier);

                return $reste > 0 ? $texte . ' ' . self::nombre($reste) : $texte;
            }
        }
        $milliers = intdiv($n, 1000);
        $reste = $n % 1000;
        $texte = ($milliers === 1 ? 'mille' : self::moinsDeMille($milliers, false) . ' mille');

        return $reste > 0 ? $texte . ' ' . self::moinsDeMille($reste, true) : $texte;
    }

    /** $final : le nombre termine l'expression (accord de « vingts » et « cents »). */
    private static function moinsDeMille(int $n, bool $final): string
    {
        if ($n === 0) {
            return $final ? self::UNITES[0] : '';
        }
        if ($n < 100) {
            return self::moinsDeCent($n, $final);
        }
        $centaines = intdiv($n, 100);
        $reste = $n % 100;
        $texte = $centaines === 1 ? 'cent' : self::UNITES[$centaines] . ' cent';
        if ($reste === 0) {
            return $centaines > 1 && $final ? $texte . 's' : $texte;
        }

        return $texte . ' ' . self::moinsDeCent($reste, $final);
    }

    private static function moinsDeCent(int $n, bool $final): string
    {
        if ($n < 20) {
            return self::UNITES[$n];
        }
        $d = intdiv($n, 10);
        $u = $n % 10;
        if ($d === 7 || $d === 9) {
            $base = $d === 7 ? 'soixante' : 'quatre-vingt';
            $reste = 10 + $u;
            if ($d === 7 && $u === 1) {
                return 'soixante et onze';
            }

            return $base . '-' . self::UNITES[$reste];
        }
        if ($d === 8) {
            return $u === 0 ? ($final ? 'quatre-vingts' : 'quatre-vingt') : 'quatre-vingt-' . self::UNITES[$u];
        }
        $dizaine = self::DIZAINES[$d];
        if ($u === 0) {
            return $dizaine;
        }

        return $u === 1 ? $dizaine . ' et un' : $dizaine . '-' . self::UNITES[$u];
    }
}
