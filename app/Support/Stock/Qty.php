<?php

namespace App\Support\Stock;

use InvalidArgumentException;

/**
 * Arithmétique des quantités (DECIMAL(14,3)) avec bcmath, sans nombre à virgule flottante.
 * Toutes les valeurs sont des chaînes décimales à 3 décimales.
 */
class Qty
{
    public const ECHELLE = 3;

    /** Normalise « 12,5 », 12.5 ou « 12 » en « 12.500 ». Refuse tout ce qui n'est pas un nombre décimal. */
    public static function norm($valeur): string
    {
        $texte = trim(str_replace([',', "\u{202F}", "\u{00A0}", ' '], ['.', '', '', ''], is_float($valeur) ? sprintf('%.6F', $valeur) : (string) $valeur));
        if (! preg_match('/^-?\d{1,11}(\.\d+)?$/', $texte)) {
            throw new InvalidArgumentException('Quantité invalide.');
        }

        return self::arrondir($texte);
    }

    /** Arrondi au demi supérieur (en valeur absolue) à 3 décimales. */
    public static function arrondir(string $valeur, int $echelle = self::ECHELLE): string
    {
        $demi = '0.' . str_repeat('0', $echelle) . '5';

        return bcadd($valeur, str_starts_with($valeur, '-') ? '-' . $demi : $demi, $echelle);
    }

    public static function add(string $a, string $b): string
    {
        return bcadd($a, $b, self::ECHELLE);
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, self::ECHELLE);
    }

    /** Produit arrondi à 3 décimales. */
    public static function mul(string $a, string $b): string
    {
        return self::arrondir(bcmul($a, $b, 8));
    }

    /** Quotient arrondi à 3 décimales. */
    public static function div(string $a, string $b): string
    {
        return self::arrondir(bcdiv($a, $b, 8));
    }

    public static function cmp(string $a, string $b): int
    {
        return bccomp($a, $b, self::ECHELLE);
    }

    public static function estPositif(string $a): bool
    {
        return self::cmp($a, '0') > 0;
    }

    public static function estNegatif(string $a): bool
    {
        return self::cmp($a, '0') < 0;
    }

    public static function neg(string $a): string
    {
        return bcmul($a, '-1', self::ECHELLE);
    }

    public static function max(string $a, string $b): string
    {
        return self::cmp($a, $b) >= 0 ? $a : $b;
    }

    /** Montant entier en FCFA : quantité × prix unitaire, arrondi au franc (demi supérieur). */
    public static function valeur(string $quantite, int $prix): int
    {
        $produit = bcmul($quantite, (string) $prix, 6);

        return (int) bcadd($produit, str_starts_with($produit, '-') ? '-0.5' : '0.5', 0);
    }

    /** Affichage français sans zéros inutiles : « 12,5 ». */
    public static function format(string|float|null $valeur): string
    {
        $texte = (string) ($valeur ?? '0');
        if (str_contains($texte, '.')) {
            $texte = rtrim(rtrim($texte, '0'), '.');
        }

        return str_replace('.', ',', $texte === '' || $texte === '-0' ? '0' : $texte);
    }
}
