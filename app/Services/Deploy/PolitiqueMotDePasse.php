<?php

namespace App\Services\Deploy;

use App\Services\Deploy\Controles\SecuriteControles;

/** Règles de robustesse d'un mot de passe administrateur et génération aléatoire forte. Rien n'est jamais journalisé. */
class PolitiqueMotDePasse
{
    public const LONGUEUR_MINIMALE = 12;

    private const SYMBOLES = '!@#$%^&*()-_=+[]{}?';

    /** @return string[] messages d'erreur (vide si le mot de passe est accepté) */
    public function erreurs(string $motDePasse): array
    {
        $erreurs = [];
        if (mb_strlen($motDePasse) < self::LONGUEUR_MINIMALE) {
            $erreurs[] = 'Au moins ' . self::LONGUEUR_MINIMALE . ' caractères.';
        }
        if (! preg_match('/\p{Lu}/u', $motDePasse)) {
            $erreurs[] = 'Au moins une majuscule.';
        }
        if (! preg_match('/\p{Ll}/u', $motDePasse)) {
            $erreurs[] = 'Au moins une minuscule.';
        }
        if (! preg_match('/\d/', $motDePasse)) {
            $erreurs[] = 'Au moins un chiffre.';
        }
        if (! preg_match('/[^\p{L}\d]/u', $motDePasse)) {
            $erreurs[] = 'Au moins un symbole.';
        }
        if (in_array(mb_strtolower($motDePasse), SecuriteControles::MOTS_DE_PASSE_FAIBLES, true)) {
            $erreurs[] = 'Mot de passe trop courant.';
        }

        return $erreurs;
    }

    /** Mot de passe aléatoire (CSPRNG) contenant au moins un caractère de chaque famille. */
    public function generer(int $longueur = 20): string
    {
        $familles = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', self::SYMBOLES];
        $caracteres = array_map(fn (string $f) => $f[random_int(0, strlen($f) - 1)], $familles);
        $tout = implode('', $familles);
        while (count($caracteres) < $longueur) {
            $caracteres[] = $tout[random_int(0, strlen($tout) - 1)];
        }
        for ($i = count($caracteres) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$caracteres[$i], $caracteres[$j]] = [$caracteres[$j], $caracteres[$i]];
        }

        return implode('', $caracteres);
    }
}
