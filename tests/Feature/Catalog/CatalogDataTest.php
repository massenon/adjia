<?php

namespace Tests\Feature\Catalog;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Support\Catalog\ProductClassifier;
use App\Support\Catalog\ProductCopy;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Tests purement unitaires (aucune base) : règles de classement et cohérence des données du catalogue.
 */
class CatalogDataTest extends TestCase
{
    /** Nombre minimal d'images visibles par catégorie (somme des images distinctes des produits actifs). */
    public const MIN_IMAGES = 10;

    /** Écarts connus faute de photos fournies : catégorie => plancher actuel (voir docs/CATALOGUE.md). */
    public const KNOWN_SHORTFALL = [6 => 8];

    private function data(): array
    {
        return require database_path('data/adjia_catalogue.php');
    }

    private function snapshot(): array
    {
        return require database_path('data/adjia_catalogue_snapshot.php');
    }

    #[DataProvider('titres')]
    public function test_regles_de_classement(string $titre, int $categorie)
    {
        $this->assertSame($categorie, ProductClassifier::classify($titre), $titre);
    }

    public static function titres(): array
    {
        return [
            'horloge' => ['Horloge murale en bois', 5],
            'porte-clés' => ['Porte-clés acrylique gravé', 7],
            'lampe' => ['Lampe LED cœur', 14],
            'veilleuse' => ['Veilleuse portrait de couple', 14],
            'cadre couple' => ['Cadre couple, dessin au trait', 12],
            'cadre calendrier' => ['Cadre calendrier en bois', 15],
            'date importante' => ['Cadre acrylique date importante', 15],
            'calendrier de table' => ['Calendrier de table lumineux', 9],
            'tableau' => ['Tableau photo imprimé', 13],
            'arbre de vie' => ['Arbre de vie en cercle', 13],
            'décoration murale' => ['Décoration murale en métal', 11],
            'mot en bois' => ['Mot en bois « Parrain »', 11],
            'infini' => ['Infini mural, prénoms du couple', 11],
            'trophée' => ['Trophée en verre gravé', 16],
            'cristal' => ['Pièce en cristal gravée', 16],
            'plaque anniversaire' => ['Plaque acrylique noces d’or', 15],
            'coque' => ['Coque de téléphone', 6],
            'pochette' => ['Pochette de téléphone', 6],
            'enseigne' => ['Enseigne extérieure lumineuse', 8],
            'plaque professionnelle' => ['Plaque professionnelle, impression UV', 8],
            'qr' => ['Plaque de code QR', 8],
            'roll-up' => ['Roll-up 85 x 200 cm', 8],
            'signalétique' => ['Signalétique d’indication pour portes', 8],
            'reste 3D' => ['Décoration cœur géométrique en cuivre', 1],
            'dessous de verre (pas un trophée)' => ['Dessous de verre en bois ajouré', 1],
            'majuscules' => ['HORLOGE MURALE MODERNE', 5],
        ];
    }

    public function test_chaque_produit_reclasse_suit_les_regles()
    {
        foreach ($this->data()['produits'] as $id => [$cat, , $nom]) {
            $this->assertSame($cat, ProductClassifier::classify($nom), "Produit $id « $nom » : catégorie $cat attendue.");
        }
    }

    public function test_les_produits_deja_actifs_et_nouveaux_sont_bien_classes()
    {
        $produits = require database_path('data/adjia_products.php');
        foreach ($produits['nouveaux'] as $p) {
            $this->assertSame($p['cat'], ProductClassifier::classify($p['nom']), $p['nom']);
        }
        foreach ($this->data()['existants_marques'] as $id => $marque) {
            $this->assertArrayHasKey($marque, $this->data()['marques']);
            $this->assertArrayHasKey($id, $produits['existants']);
        }
    }

    public function test_textes_courts_propres_et_sans_preuve_sociale()
    {
        $data = $this->data();
        $slugs = [];
        foreach ($data['produits'] as $id => [, $marque, $nom, $gabarit, $accroche]) {
            $this->assertLessThanOrEqual(70, mb_strlen($nom), "Titre trop long : $nom");
            $this->assertDoesNotMatchRegularExpression('/etsy|aliexpress|amazon|\|/i', $nom, "Titre non nettoyé : $nom");
            $this->assertArrayHasKey($marque, $data['marques']);
            $this->assertArrayHasKey($gabarit, $data['gabarits']);
            $this->assertSame(1, preg_match('/^\p{Lu}/u', $nom), "Majuscule initiale : $nom");

            $slug = Str::slug($nom);
            $this->assertArrayNotHasKey($slug, $slugs, "Slug dupliqué : $slug");
            $slugs[$slug] = true;

            $this->assertLessThanOrEqual(ProductCopy::META_MAX, mb_strlen(ProductCopy::meta($nom, 3000, false)), "Méta trop longue : $nom");
            $html = ProductCopy::description($accroche, $data['gabarits'][$gabarit]['atouts']);
            $this->assertStringContainsString('Prêt à vous démarquer', $html);
            $this->assertDoesNotMatchRegularExpression('/★|⭐|\d+\s?(avis|clients? satisfaits)|best[- ]?seller|note de \d/iu', $html, "Preuve sociale interdite : $nom");
        }
    }

    public function test_la_meta_ne_depasse_jamais_155_caracteres_et_cache_le_prix_a_confirmer()
    {
        $long = str_repeat('Enseigne extérieure lumineuse très longue ', 8);
        $this->assertLessThanOrEqual(155, mb_strlen(ProductCopy::meta($long, 250000, false)));
        $this->assertStringNotContainsString('FCFA', ProductCopy::meta('Horloge murale', 10000, true));
        $this->assertStringContainsString('3 000 FCFA', ProductCopy::meta('Porte-clés', 3000, false));
    }

    /** Lignes actives après reconstruction : [catégorie, identifiant, images]. */
    /** 1..n, et aucun numéro pour n = 0 (range(1, 0) renverrait [1, 0]). */
    private function numeros(int $n): array
    {
        return $n > 0 ? range(1, $n) : [];
    }

    private function actifs(): array
    {
        $data = $this->data();
        $snap = $this->snapshot();
        $products = require database_path('data/adjia_products.php');
        $rows = [];
        foreach ($data['produits'] as $id => [$cat]) {
            $rows[] = [$cat, "h$id", $snap[$id]['images']];
        }
        foreach ($products['nouveaux'] as $p) {
            $images = array_merge(
                array_map(fn ($i) => "{$p['slug']}-v$i.jpg", $this->numeros($p['nouvelles'] ?? 0)),
                array_map(fn ($i) => "{$p['slug']}-$i.jpg", $this->numeros($p['images']))
            );
            $rows[] = [$p['cat'], $p['slug'], array_slice($images, 0, 5)];
        }
        foreach ($products['existants'] as $id => $p) {
            $rows[] = [ProductClassifier::classify($p['nom']), "e$id", $snap[$id]['images']];
        }

        return $rows;
    }

    public function test_aucun_doublon_de_photo_principale_parmi_les_produits_actifs()
    {
        $primaires = [];
        foreach ($this->actifs() as [, $id, $images]) {
            $this->assertNotEmpty($images, "$id sans image");
            $this->assertArrayNotHasKey($images[0], $primaires, "Photo principale partagée : $id");
            $primaires[$images[0]] = $id;
            $this->assertSame($images, array_values(array_unique($images)), "Images répétées dans $id");
            $this->assertLessThanOrEqual(5, count($images));
        }
        $this->assertSame([], array_intersect($this->data()['doublons'], array_keys($this->data()['produits'])), 'Un doublon ne peut pas être réactivé.');
    }

    public function test_chaque_categorie_a_assez_d_images_et_de_produits()
    {
        $images = $produits = [];
        foreach ($this->actifs() as [$cat, , $imgs]) {
            $produits[$cat] = ($produits[$cat] ?? 0) + 1;
            foreach ($imgs as $f) {
                $images[$cat][$f] = true;
            }
        }

        foreach ([1, 5, 6, 7, 8, 9, 11, 12, 13, 14, 15, 16] as $cat) {
            $min = self::KNOWN_SHORTFALL[$cat] ?? self::MIN_IMAGES;
            $this->assertGreaterThanOrEqual($min, count($images[$cat] ?? []), "Catégorie $cat : images insuffisantes.");
            $this->assertGreaterThanOrEqual(2, $produits[$cat] ?? 0, "Catégorie $cat : produits insuffisants.");
        }
    }

    public function test_les_fichiers_image_references_existent_si_le_dossier_est_present()
    {
        $dir = public_path('uploaded_files/product_image');
        if (! is_dir($dir)) {
            $this->markTestSkipped('uploaded_files est hors dépôt : dossier absent sur cette machine.');
        }
        foreach ($this->actifs() as [, $id, $imgs]) {
            foreach ($imgs as $f) {
                $this->assertFileExists("$dir/$f", "Image manquante pour $id");
            }
        }
    }
}
