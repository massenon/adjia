<?php

namespace App\Support\Crm;

/**
 * Colonnes et règles communes à l'import et à l'export CSV des clients.
 */
class Csv
{
    public const SEPARATEUR = ';';

    /** En-têtes du modèle d'import (clé de champ => libellé français). */
    public const COLONNES_IMPORT = [
        'nom' => 'Nom',
        'entreprise' => 'Entreprise',
        'telephone' => 'Téléphone',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-mail',
        'adresse' => 'Adresse',
        'ville' => 'Ville',
        'source' => 'Source',
        'statut' => 'Statut',
        'etiquettes' => 'Étiquettes',
        'notes' => 'Notes',
        'consentement_newsletter' => 'Consentement newsletter',
    ];

    /**
     * Neutralise l'injection de formules (Excel, LibreOffice) : une cellule commençant par
     * = + - @ (ou tabulation / retour chariot) est préfixée par une apostrophe.
     * Les numéros de téléphone internationaux (« +229 01 ... ») restent inchangés : ils ne contiennent que des chiffres.
     */
    public static function cellule($valeur): string
    {
        $texte = (string) $valeur;
        if ($texte !== '' && preg_match('/^[=+\-@\t\r]/', $texte) && ! preg_match('/^\+[0-9 ]+$/', $texte)) {
            return "'" . $texte;
        }

        return $texte;
    }

    /** Clé de comparaison tolérante : sans accents, minuscules, lettres et chiffres uniquement. */
    public static function cle(string $texte): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(\Illuminate\Support\Str::ascii($texte)));
    }
}
