<?php

namespace Tests\Feature\Seo;

use App\Models\Admin\Brand;
use App\Models\Admin\Category;
use App\Models\Admin\Product;
use App\Models\Currency;
use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Base des tests SEO : base MySQL dédiée *_test, chaque test est annulé en fin d'exécution (aucune donnée persistante).
 */
abstract class SeoTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName(), 'Les tests SEO doivent utiliser une base *_test.');

        // Les réglages du site ne sont pas installés dans la base de test : valeurs réalistes injectées dans les vues.
        $settings = [
            'app_title' => 'ADJIA Company', 'call_us' => '+229 01 63 77 87 79', 'email' => 'contact@example.test',
            'address' => 'Atelier ADJIA', 'state' => 'Abomey-Calavi', 'country' => 'Bénin', 'main_logo' => 'logo.png',
            'favicon' => 'favicon.png', 'meta_description' => 'Impression, découpe laser et gravure.',
            'news_letter' => 'Newsletter', 'estimating_delivery' => '3 à 5 jours', 'shipping_charge' => '0', 'shipping_free_text' => 'Livraison offerte', 'footer_title' => 'ADJIA', 'default_currency' => 'XOF', 'cart_enabled' => '1',
        ];
        foreach ($settings as $slug => $value) {
            Setting::updateOrCreate(['slug' => $slug], ['value' => $value]);
        }
        View::share('allsettings', $settings);
        View::share('all_menus', collect());

        Currency::updateOrCreate(['currency' => 'XOF'], ['iso' => 'xof', 'symbol' => 'FCFA', 'position' => 'after', 'convert_from_usd' => 1]);

        foreach (['home' => 'Accueil', 'about-us' => 'À propos', 'blog' => 'Blog', 'contact' => 'Contact', 'shop' => 'Boutique'] as $slug => $name) {
            Menu::unguarded(fn () => Menu::updateOrCreate(['slug' => $slug], ['en_name' => $name, 'fr_name' => $name, 'is_static' => 1, 'status' => 1, 'url' => '/']));
        }
    }

    protected function makeProduct(array $attributes = []): Product
    {
        $category = Category::first() ?? Category::unguarded(fn () => Category::create([
            'en_Category_Name' => 'Enseignes', 'fr_Category_Name' => 'Enseignes',
            'en_Category_Slug' => 'enseignes', 'fr_Category_Slug' => 'enseignes', 'Status' => 1,
        ]));
        $brand = Brand::first() ?? Brand::unguarded(fn () => Brand::create(['en_BrandName' => 'ADJIA', 'fr_BrandName' => 'ADJIA', 'BrandImage' => 'adjia.png', 'en_BrandSlug' => 'adjia', 'fr_BrandSlug' => 'adjia', 'Status' => 1]));
        $slug = 'produit-' . uniqid();

        return Product::unguarded(fn () => Product::create(array_merge([
            'Category_Id' => $category->id, 'Brand_Id' => $brand->id,
            'en_Product_Name' => 'Enseigne ' . $slug, 'fr_Product_Name' => 'Enseigne ' . $slug,
            'en_Product_Slug' => $slug, 'fr_Product_Slug' => $slug,
            'en_About' => 'Une enseigne personnalisée.', 'fr_About' => 'Une enseigne personnalisée.',
            'Price' => 25000, 'Discount' => 0, 'Discount_Price' => 25000, 'Quantity' => 5, 'Sold' => 0,
            'Primary_Image' => 'absent.jpg', 'Status' => 1, 'type' => 1,
            'en_Description' => 'Description', 'fr_Description' => 'Description',
            'en_ShippingReturn' => 'Livraison', 'fr_ShippingReturn' => 'Livraison',
            'en_AdditionalInformation' => 'Infos', 'fr_AdditionalInformation' => 'Infos', 'Voucher' => '',
        ], $attributes)));
    }

    /** Blocs JSON-LD décodés d'une page HTML. */
    protected function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }
}
