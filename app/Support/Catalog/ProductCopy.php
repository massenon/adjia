<?php

namespace App\Support\Catalog;

use Illuminate\Support\Str;

/**
 * Rédaction des fiches produit ADJIA, partagée par les seeders du catalogue.
 * Structure AIDA (accroche, intérêt, désir, action), arguments en FAB (caractéristique : bénéfice) et
 * parcours client en StoryBrand (le client est le héros, ADJIA le guide). Aucune preuve sociale inventée.
 */
class ProductCopy
{
    public const MADE_TO_ORDER_STOCK = 999;
    public const PLACEHOLDER_PRICE = 10000;
    public const META_MAX = 155;

    /** Description HTML : Attention (accroche) puis Intérêt/Désir (FAB) puis Action (parcours + appel à l'action). */
    public static function description(string $accroche, array $atouts, bool $surDemande = false): string
    {
        $items = '';
        foreach ($atouts as [$feature, $benefit]) {
            $items .= '<li><strong>' . e($feature) . '</strong> : ' . e($benefit) . '.</li>';
        }

        return '<p><strong>' . e($accroche) . '</strong></p>'
            . '<h3>Pourquoi vous allez l’adorer</h3><ul>' . $items . '</ul>'
            . '<h3>Comment ça se passe</h3><ol>'
            . '<li>Vous nous écrivez sur WhatsApp avec votre logo, votre texte ou votre idée.</li>'
            . '<li>Nous vous proposons un visuel et un devis clair.</li>'
            . '<li>Nous fabriquons dans notre atelier d’Abomey-Calavi, puis nous livrons.</li></ol>'
            . '<p><strong>Prêt à vous démarquer ?</strong> ' . ($surDemande ? 'Demandez votre devis gratuit sur le site ou sur WhatsApp' : 'Commandez en ligne ou demandez votre devis gratuit sur WhatsApp') . ' : nous vous répondons rapidement.</p>';
    }

    public static function infos(array $fiche): string
    {
        $items = '';
        foreach ($fiche as $label => $value) {
            $items .= '<li><strong>' . e($label) . ' :</strong> ' . e($value) . '</li>';
        }

        return '<ul>' . $items . '</ul><p>Produit fabriqué sur commande dans l’atelier ADJIA.</p>';
    }

    public static function livraison(): string
    {
        return '<p>Chaque commande est emballée avec soin avant livraison.</p>'
            . '<p>Livraison depuis Abomey-Calavi vers Cotonou et le reste du Bénin ; frais et délai précisés avant validation.</p>'
            . '<p>Pièce personnalisée : nous validons ensemble le visuel avant fabrication. En cas de défaut de fabrication, contactez-nous : nous trouvons une solution.</p>';
    }

    /** Méta description ≤ 155 caractères ; le prix n'y figure que s'il est validé (différent du prix provisoire). */
    public static function meta(string $nom, ?float $prix, bool $prixAConfirmer): string
    {
        $fin = ($prix && ! $prixAConfirmer ? ' ' . number_format($prix, 0, ',', ' ') . ' FCFA.' : '') . ' Fabriqué à Abomey-Calavi, devis gratuit sur WhatsApp.';
        $meta = rtrim($nom, '. ') . '.' . $fin;

        return Str::length($meta) <= self::META_MAX ? $meta : Str::limit(rtrim($nom, '. ') . '.' . $fin, self::META_MAX - 1, '…');
    }

    /** Ligne tarif de la fiche technique : prix affiché seulement s'il est confirmé. */
    public static function tarif(?float $prix, bool $prixAConfirmer): array
    {
        return $prixAConfirmer || ! $prix
            ? ['Tarif' => 'Sur devis, confirmé sur WhatsApp avant fabrication']
            : ['Prix' => number_format($prix, 0, ',', ' ') . ' FCFA'];
    }

    /** Colonnes textuelles communes (le site est entièrement en français : colonnes en_ et fr_ identiques). */
    public static function columns(string $nom, string $slug, string $accroche, array $atouts, array $fiche, string $meta, bool $surDemande = false): array
    {
        $html = self::description($accroche, $atouts, $surDemande);

        return [
            'en_Product_Name' => $nom, 'fr_Product_Name' => $nom,
            'en_Product_Slug' => $slug, 'fr_Product_Slug' => $slug,
            'en_About' => $meta, 'fr_About' => $meta,
            'en_Description' => $html, 'fr_Description' => $html,
            'en_ShippingReturn' => self::livraison(), 'fr_ShippingReturn' => self::livraison(),
            'en_AdditionalInformation' => self::infos($fiche), 'fr_AdditionalInformation' => self::infos($fiche),
            'Quantity' => self::MADE_TO_ORDER_STOCK,
            'Status' => 1,
            'updated_at' => now(),
        ];
    }
}
