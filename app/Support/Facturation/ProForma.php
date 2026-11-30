<?php

namespace App\Support\Facturation;

/**
 * Libellés de la facture pro forma. Le type technique interne reste « facture » (base, routes, permissions) : seuls les
 * textes visibles utilisent ces constantes. Une pro forma est un document commercial : ni facture normalisée (e-MECeF),
 * ni pièce comptable ou fiscale.
 */
final class ProForma
{
    public const LIBELLE = 'Facture pro forma';

    public const LIBELLE_PLURIEL = 'Factures pro forma';

    public const LIBELLE_AVOIR = 'Avoir sur facture pro forma';

    public const LIBELLE_AVOIR_PLURIEL = 'Avoirs sur factures pro forma';

    public const ACQUITTEE = 'Acquittée';

    public const PREFIXE = 'PRO';

    /** Mention par défaut, modifiable dans les paramètres de facturation (clé mention_pro_forma). */
    public const MENTION = 'Facture pro forma — document commercial, non valable comme facture normalisée (e-MECeF) ni comme pièce fiscale.';

    /** Bandeau de la comptabilité : les écritures issues des pro forma sont préliminaires. */
    public const BANDEAU_COMPTA = 'Écritures générées depuis des factures pro forma : préliminaires, sans valeur de pièce comptable ni fiscale. À confirmer avec votre comptable.';
}
