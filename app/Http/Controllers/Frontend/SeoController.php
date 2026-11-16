<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Blog;
use App\Models\Admin\Category;
use App\Models\Admin\Product;
use App\Models\Formation;
use App\Models\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SeoController extends Controller
{
    /** Sitemap XML dynamique (produits actifs, catégories, blog, pages, services), mis en cache 1 h. */
    public function sitemap()
    {
        $xml = Cache::remember('seo.sitemap', 3600, fn () => $this->buildSitemap()->render());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** robots.txt dynamique : l'URL du sitemap suit le domaine courant. */
    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /compte',
            'Disallow: /panier',
            'Disallow: /commande',
            'Disallow: /paiements',
            'Disallow: /recherche',
            'Disallow: /coupon',
            'Disallow: /locale/',
            'Disallow: /currency/',
            'Disallow: /boutique/barre-laterale',
            'Disallow: /boutique/tri',
            'Disallow: /boutique/filtre',
            'Disallow: /categorie/lateral/',
            'Disallow: /marque/lateral/',
            'Allow: /uploaded_files/',
            'Allow: /frontend/',
            'Allow: /media/',
            '',
            'Sitemap: ' . route('sitemap'),
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function buildSitemap(): Sitemap
    {
        $sitemap = Sitemap::create();
        $add = fn (string $url, $lastmod = null, string $freq = Url::CHANGE_FREQUENCY_MONTHLY, float $priority = 0.5) => $sitemap->add(
            Url::create($url)->setLastModificationDate(Carbon::parse($lastmod ?? now()))->setChangeFrequency($freq)->setPriority($priority)
        );

        $add(route('front'), now(), Url::CHANGE_FREQUENCY_DAILY, 1.0);
        $add(route('all.product'), Product::where('status', 1)->max('updated_at'), Url::CHANGE_FREQUENCY_DAILY, 0.9);
        foreach (['services', 'realisations.index', 'formations.index', 'about.us', 'contact.us', 'blog', 'faq', 'shipping.return', 'terms.conditions', 'privacy.policy', 'refund.policy'] as $route) {
            $add(route($route), null, Url::CHANGE_FREQUENCY_MONTHLY, 0.5);
        }

        Category::whereHas('products', fn ($q) => $q->where('status', 1))->get()
            ->each(fn ($c) => $add(route('category.product', $c), $c->updated_at, Url::CHANGE_FREQUENCY_WEEKLY, 0.8));

        Product::where('status', 1)->orderBy('id')->get(['id', 'en_Product_Slug', 'updated_at'])
            ->each(fn ($p) => $add(route('single.product', $p->en_Product_Slug), $p->updated_at, Url::CHANGE_FREQUENCY_WEEKLY, 0.7));

        Blog::orderBy('id')->get(['id', 'slug', 'updated_at'])
            ->each(fn ($b) => $add(route('blog.details', $b->slug), $b->updated_at, Url::CHANGE_FREQUENCY_MONTHLY, 0.6));

        Formation::publiees()->get(['slug', 'updated_at'])
            ->each(fn ($f) => $add(route('formations.show', $f->slug), $f->updated_at, Url::CHANGE_FREQUENCY_MONTHLY, 0.6));

        Page::orderBy('id')->get(['slug', 'updated_at'])
            ->each(fn ($p) => $add(route('page.single', $p->slug), $p->updated_at, Url::CHANGE_FREQUENCY_YEARLY, 0.3));

        return $sitemap;
    }
}
