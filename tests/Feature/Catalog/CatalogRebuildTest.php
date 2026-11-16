<?php

namespace Tests\Feature\Catalog;

use App\Models\Admin\Category;
use Database\Seeders\AdjiaCatalogRebuildSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Seo\SeoTestCase;

/**
 * Reconstruction du catalogue dans la base de test (annulée en fin de test) : idempotence, activation,
 * prix à valider, SEO non régressé (JSON-LD, sitemap).
 */
class CatalogRebuildTest extends SeoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new AdjiaCatalogRebuildSeeder())->run();
    }

    private function etat(): array
    {
        return [DB::table('products')->count(), DB::table('brands')->count(), DB::table('categories')->count(), DB::table('products')->where('Status', 1)->count()];
    }

    public function test_le_seeder_est_idempotent()
    {
        $avant = $this->etat();
        (new AdjiaCatalogRebuildSeeder())->run();

        $this->assertSame($avant, $this->etat());
    }

    public function test_les_douze_categories_sont_actives_et_ont_des_produits_actifs()
    {
        $this->assertSame(12, Category::where('Status', 1)->count());
        foreach (Category::all() as $c) {
            $this->assertGreaterThanOrEqual(1, DB::table('products')->where('Category_Id', $c->id)->where('Status', 1)->count(), $c->en_Category_Name);
        }
    }

    public function test_chaque_categorie_affiche_assez_d_images_en_base()
    {
        $images = [];
        foreach (DB::table('products')->where('Status', 1)->get() as $p) {
            foreach (['Primary_Image', 'Image2', 'Image3', 'Image4', 'Image5'] as $col) {
                if ($p->$col) {
                    $images[$p->Category_Id][$p->$col] = true;
                }
            }
        }
        foreach (Category::pluck('id') as $id) {
            $this->assertGreaterThanOrEqual(CatalogDataTest::KNOWN_SHORTFALL[$id] ?? CatalogDataTest::MIN_IMAGES, count($images[$id] ?? []), "Catégorie $id");
        }
    }

    public function test_aucune_photo_principale_en_double_parmi_les_produits_actifs()
    {
        $dups = DB::table('products')->where('Status', 1)->select('Primary_Image')->groupBy('Primary_Image')->havingRaw('count(*) > 1')->pluck('Primary_Image');
        $this->assertCount(0, $dups, 'Doublons : ' . $dups->implode(', '));
    }

    public function test_produits_actifs_sur_commande_prix_a_valider_et_textes_francais()
    {
        $actifs = DB::table('products')->where('Status', 1)->get();
        $this->assertGreaterThan(60, $actifs->count());
        foreach ($actifs as $p) {
            $this->assertSame(999, (int) $p->Quantity, $p->en_Product_Name);
            $this->assertSame($p->en_Product_Name, $p->fr_Product_Name);
            $this->assertSame($p->en_Description, $p->fr_Description);
            $this->assertLessThanOrEqual(155, mb_strlen($p->en_About), $p->en_Product_Name);
            $this->assertStringContainsString('Prêt à vous démarquer', $p->fr_Description);
            $this->assertNotNull($p->Brand_Id);
            if ((int) $p->Price === 10000) {
                $this->assertSame(1, (int) $p->price_from, "Prix provisoire affiché « à partir de » : {$p->en_Product_Name}");
                $this->assertStringNotContainsString('10 000', $p->fr_About);
            }
        }
    }

    public function test_marques_occasions_en_francais_et_etiquettes_traduites()
    {
        $names = DB::table('brands')->pluck('fr_BrandName')->all();
        foreach (["Cadeaux d'anniversaire", 'Cadeaux de mariage', 'Enseignes et signalétique', 'Trophées et récompenses'] as $n) {
            $this->assertContains($n, $names);
        }
        $this->assertSame(DB::table('brands')->pluck('en_BrandName')->all(), $names);
        $this->assertSame(0, DB::table('products')->whereIn('ItemTag', ['NEW', 'HOT'])->count());
    }

    public function test_fiche_produit_reclassee_expose_json_ld_et_figure_au_sitemap()
    {
        $p = DB::table('products')->where('Status', 1)->where('Category_Id', 5)->first();
        $html = $this->get(route('single.product', $p->en_Product_Slug))->assertOk()->getContent();
        $this->assertStringContainsString('"@type":"Product"', str_replace('": "', '":"', json_encode($this->jsonLd($html), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)));

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString(route('single.product', $p->en_Product_Slug), $sitemap);
        $inactif = DB::table('products')->where('Status', 0)->first();
        if ($inactif) {
            $this->assertStringNotContainsString(route('single.product', $inactif->en_Product_Slug) . '<', $sitemap);
        }
    }
}
