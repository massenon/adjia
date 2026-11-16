<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catalogue ADJIA : 18 nouveaux produits + réécriture des 10 produits actifs (idempotent).
 * Les images sont préparées par database/data/prepare_product_images.py (public/uploaded_files/product_image).
 * Produits fabriqués sur commande : stock volontairement élevé pour ne jamais afficher « rupture ».
 */
class AdjiaProductsSeeder extends Seeder
{
    private const MADE_TO_ORDER_STOCK = 999;

    public function run(): void
    {
        $data = require database_path('data/adjia_products.php');
        $brands = $this->brands();

        foreach ($data['nouveaux'] as $p) {
            $images = [];
            for ($i = 1; $i <= $p['images']; $i++) {
                $images[] = "{$p['slug']}-{$i}.jpg";
            }
            DB::table('products')->updateOrInsert(
                ['en_Product_Slug' => $p['slug']],
                $this->row($p, $brands[$p['brand']]) + [
                    'Category_Id' => $p['cat'],
                    'Primary_Image' => $images[0],
                    'Image2' => $images[1] ?? null,
                    'Image3' => $images[2] ?? null,
                    'Image4' => $images[3] ?? null,
                    'Image5' => $images[4] ?? null,
                    'Voucher' => strtoupper(substr(md5($p['slug']), 0, 6)),
                    'type' => 1,
                    'New_Arrival' => 1,
                    'Featured_Product' => $p['vedette'] ? 1 : 0,
                    'created_at' => now(),
                ]
            );
        }

        foreach ($data['existants'] as $id => $p) {
            $brandId = DB::table('products')->where('id', $id)->value('Brand_Id') ?? $brands['enseignes'];
            DB::table('products')->where('id', $id)->update($this->row($p + ['depuis' => false], $brandId));
        }
    }

    /** Colonnes textuelles communes (FR dans les colonnes en_ et fr_ : le site est entièrement francophone). */
    private function row(array $p, int $brandId): array
    {
        $html = $this->description($p);
        return [
            'Brand_Id' => $brandId,
            'en_Product_Name' => $p['nom'],
            'fr_Product_Name' => $p['nom'],
            'en_Product_Slug' => $p['slug'],
            'en_About' => $p['meta'],
            'fr_About' => $p['meta'],
            'en_Description' => $html,
            'fr_Description' => $html,
            'en_ShippingReturn' => $this->livraison(),
            'fr_ShippingReturn' => $this->livraison(),
            'en_AdditionalInformation' => $this->infos($p['fiche']),
            'fr_AdditionalInformation' => $this->infos($p['fiche']),
            'Quantity' => self::MADE_TO_ORDER_STOCK,
            'Status' => 1,
            'updated_at' => now(),
        ] + (isset($p['prix']) ? [
            'Price' => $p['prix'], 'Discount' => 0, 'Discount_Price' => $p['prix'], 'price_from' => $p['depuis'] ? 1 : 0,
        ] : []);
    }

    /** Structure AIDA : Attention (accroche) → Intérêt/Désir (FAB) → Action (processus + CTA). */
    private function description(array $p): string
    {
        $e = fn (string $s) => e($s);
        $atouts = '';
        foreach ($p['atouts'] as [$feature, $benefit]) {
            $atouts .= '<li><strong>' . $e($feature) . '</strong> : ' . $e($benefit) . '.</li>';
        }

        return '<p><strong>' . $e($p['accroche']) . '</strong></p>'
            . '<h3>Pourquoi vous allez l’adorer</h3><ul>' . $atouts . '</ul>'
            . '<h3>Comment ça se passe</h3><ol>'
            . '<li>Vous nous écrivez sur WhatsApp avec votre logo, votre texte ou votre idée.</li>'
            . '<li>Nous vous proposons un visuel et un devis clair.</li>'
            . '<li>Nous fabriquons dans notre atelier d’Abomey-Calavi, puis nous livrons.</li></ol>'
            . '<p><strong>Prêt à vous démarquer ?</strong> Commandez en ligne ou demandez votre devis gratuit sur WhatsApp : nous vous répondons rapidement.</p>';
    }

    private function infos(array $fiche): string
    {
        $items = '';
        foreach ($fiche as $label => $value) {
            $items .= '<li><strong>' . e($label) . ' :</strong> ' . e($value) . '</li>';
        }
        return '<ul>' . $items . '</ul><p>Produit fabriqué sur commande dans l’atelier ADJIA.</p>';
    }

    private function livraison(): string
    {
        return '<p>Chaque commande est emballée avec soin avant livraison.</p>'
            . '<p>Livraison depuis Abomey-Calavi vers Cotonou et le reste du Bénin ; frais et délai précisés avant validation.</p>'
            . '<p>Pièce personnalisée : nous validons ensemble le visuel avant fabrication. En cas de défaut de fabrication, contactez-nous : nous trouvons une solution.</p>';
    }

    /** Marques de regroupement ajoutées pour les nouveaux produits (les marques existantes sont des occasions cadeaux). */
    private function brands(): array
    {
        $out = [];
        foreach (['enseignes' => 'Enseignes et signalétique', 'trophees' => 'Trophées et récompenses'] as $key => $name) {
            $slug = $key === 'enseignes' ? 'enseignes-signaletique' : 'trophees-recompenses';
            $existing = DB::table('brands')->where('en_BrandSlug', $slug)->value('id');
            $out[$key] = $existing ?: DB::table('brands')->insertGetId([
                'en_BrandName' => $name, 'fr_BrandName' => $name,
                'en_BrandSlug' => $slug, 'fr_BrandSlug' => $slug,
                'BrandImage' => '', 'Status' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        return $out;
    }
}
