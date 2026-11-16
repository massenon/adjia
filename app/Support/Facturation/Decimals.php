<?php

namespace App\Support\Facturation;

use InvalidArgumentException;

/**
 * Arithmétique monétaire sans nombre à virgule flottante.
 *
 * Les quantités (3 décimales) et les pourcentages (2 décimales) saisis en texte sont convertis en entiers
 * « mis à l'échelle » ; les produits sont calculés avec bcmath puis arrondis au franc (demi supérieur,
 * symétrique pour les valeurs négatives : -2,5 devient -3).
 */
class Decimals
{
    /** « 12,5 » ou « 12.5 » devient 12500 pour $echelle = 3. Au-delà de l'échelle, arrondi au demi supérieur. */
    public static function scaled($valeur, int $echelle): int
    {
        $texte = trim(str_replace(',', '.', is_float($valeur) ? rtrim(rtrim(sprintf('%.8F', $valeur), '0'), '.') : (string) $valeur));
        if ($texte === '') {
            return 0;
        }
        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $texte, $m)) {
            throw new InvalidArgumentException('Valeur numérique invalide.');
        }
        $decimales = $m[3] ?? '';
        $entier = $m[2] . str_pad(substr($decimales, 0, $echelle), $echelle, '0');
        $resultat = (int) $entier;
        if (strlen($decimales) > $echelle && (int) $decimales[$echelle] >= 5) {
            $resultat++;
        }

        return $m[1] === '-' ? -$resultat : $resultat;
    }

    /** Entier mis à l'échelle vers un texte décimal (12500, 3 donne « 12.5 »), sans zéros inutiles. */
    public static function texte(int $valeur, int $echelle): string
    {
        $signe = $valeur < 0 ? '-' : '';
        $chiffres = str_pad((string) abs($valeur), $echelle + 1, '0', STR_PAD_LEFT);
        $entier = substr($chiffres, 0, -$echelle);
        $decimales = rtrim(substr($chiffres, -$echelle), '0');

        return $signe . $entier . ($decimales !== '' ? '.' . $decimales : '');
    }

    /** Division entière arrondie au demi supérieur (en valeur absolue), numérateur fourni en texte pour éviter tout dépassement. */
    public static function diviser(string $numerateur, string $denominateur): int
    {
        $negatif = str_starts_with($numerateur, '-');
        $n = ltrim($numerateur, '-');
        $quotient = bcdiv(bcadd(bcmul($n, '2'), $denominateur), bcmul($denominateur, '2'), 0);

        return (int) ($negatif ? '-' . $quotient : $quotient);
    }

    /** a × b ÷ diviseur, arrondi au franc. */
    public static function produit(int $a, int $b, int $diviseur): int
    {
        return self::diviser(bcmul((string) $a, (string) $b), (string) $diviseur);
    }
}
