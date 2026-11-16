<?php

namespace App\Services\Chat;

use Illuminate\Support\Str;

/**
 * Normalisation française pour la recherche : minuscules, accents retirés, ponctuation retirée, mots vides retirés,
 * synonymes courants ramenés à un mot canonique, racinisation légère (pluriels, terminaisons usuelles).
 */
class FrenchTextNormalizer
{
    private const MOTS_VIDES = [
        'le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'd', 'l', 'et', 'ou', 'a', 'au', 'aux', 'en', 'dans', 'pour', 'par', 'sur',
        'avec', 'sans', 'je', 'tu', 'il', 'elle', 'on', 'nous', 'vous', 'ils', 'elles', 'me', 'te', 'se', 'm', 't', 's', 'c', 'j', 'n', 'qu',
        'ce', 'cet', 'cette', 'ces', 'mon', 'ma', 'mes', 'ton', 'ta', 'tes', 'son', 'sa', 'ses', 'notre', 'votre', 'vos', 'nos', 'leur',
        'leurs', 'qui', 'que', 'quoi', 'dont', 'est', 'sont', 'etre', 'avoir', 'ai', 'as', 'avons', 'ont', 'suis', 'es', 'sommes', 'etes',
        'peut', 'peux', 'puis', 'veux', 'voudrais', 'souhaite', 'souhaiterais', 'aimerais', 'comment', 'pourquoi', 'quel', 'quelle', 'quels',
        'quelles', 'y', 'ne', 'pas', 'plus', 'bonjour', 'bonsoir', 'salut', 'svp', 'merci', 'plait', 'il', 'faut', 'faire', 'fait', 'si',
        'est-ce', 'cela', 'ca', 'ici', 'chez', 'tout', 'tous', 'toute', 'toutes', 'moi', 'toi', 'lui', 'eux', 'ai', 'veut', 'savoir', 'aussi',
    ];

    /** Mot replié => mot canonique. */
    private const SYNONYMES = [
        'payer' => 'paiement', 'payement' => 'paiement', 'payements' => 'paiement', 'paye' => 'paiement', 'payez' => 'paiement', 'regler' => 'paiement',
        'reglement' => 'paiement', 'reglements' => 'paiement', 'acompte' => 'paiement',
        'acheter' => 'commande', 'achat' => 'commande', 'achats' => 'commande', 'achete' => 'commande', 'passer' => 'commande',
        'suivre' => 'suivi', 'suivez' => 'suivi', 'tracker' => 'suivi', 'tracking' => 'suivi', 'statut' => 'suivi',
        'livrer' => 'livraison', 'livre' => 'livraison', 'livrez' => 'livraison', 'livrons' => 'livraison', 'expedier' => 'livraison',
        'expedition' => 'livraison', 'envoyer' => 'livraison', 'envoi' => 'livraison',
        'tarif' => 'prix', 'tarifs' => 'prix', 'cout' => 'prix', 'couts' => 'prix', 'coute' => 'prix', 'coutent' => 'prix', 'combien' => 'prix',
        'budget' => 'prix', 'cher' => 'prix', 'montant' => 'prix',
        'estimation' => 'devis', 'estimer' => 'devis', 'chiffrage' => 'devis', 'chiffrer' => 'devis', 'proposition' => 'devis',
        'wa' => 'whatsapp', 'whatsap' => 'whatsapp', 'watsapp' => 'whatsapp', 'whats' => 'whatsapp',
        'tel' => 'telephone', 'appeler' => 'telephone', 'appel' => 'telephone',
        'mail' => 'email', 'courriel' => 'email', 'mel' => 'email',
        'mobile' => 'mobilemoney', 'momo' => 'mobilemoney',
        'fichiers' => 'fichier', 'logo' => 'fichier', 'maquette' => 'fichier',
        'rappeler' => 'rappel', 'recontacter' => 'rappel',
        'humain' => 'conseiller', 'agent' => 'conseiller', 'personne' => 'conseiller', 'quelqu' => 'conseiller',
    ];

    private const SUFFIXES = [
        'issements', 'issement', 'ements', 'ement', 'ations', 'ation', 'ateurs', 'ateur', 'itions', 'ition', 'ments', 'ment',
        'euses', 'euse', 'ances', 'ance', 'iques', 'ique', 'ales', 'ale', 'eux', 'ions', 'ion', 'ent', 'ons', 'ez', 'er', 'es', 'e',
    ];

    /** Minuscules, sans accents, ponctuation remplacée par des espaces. */
    public function fold(string $texte): string
    {
        $texte = Str::of(Str::ascii(mb_strtolower($texte)))->replaceMatches('/[^a-z0-9]+/', ' ')->trim();

        return (string) $texte;
    }

    /** Mots significatifs, ramenés à leur forme canonique puis à leur racine. @return list<string> */
    public function tokens(string $texte): array
    {
        $jetons = [];
        foreach (explode(' ', $this->fold($texte)) as $mot) {
            if ($mot === '' || in_array($mot, self::MOTS_VIDES, true) || (strlen($mot) < 2 && ! ctype_digit($mot))) {
                continue;
            }
            $jetons[] = $this->stem(self::SYNONYMES[$mot] ?? $mot);
        }

        return $jetons;
    }

    public function stem(string $mot): string
    {
        if (strlen($mot) <= 3) {
            return $mot;
        }
        if (in_array(substr($mot, -1), ['s', 'x'], true) && strlen($mot) > 4) {
            $mot = substr($mot, 0, -1);
        }
        foreach (self::SUFFIXES as $suffixe) {
            if (str_ends_with($mot, $suffixe) && strlen($mot) - strlen($suffixe) >= 4) {
                return substr($mot, 0, -strlen($suffixe));
            }
        }

        return $mot;
    }

    /** Nettoyage d'un message saisi : contrôle retiré, espaces réduits, longueur bornée. */
    public function clean(string $texte, int $max): string
    {
        $texte = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texte) ?? '';
        $texte = trim(preg_replace('/[ \t]+/u', ' ', $texte) ?? '');

        return mb_substr($texte, 0, $max);
    }
}
