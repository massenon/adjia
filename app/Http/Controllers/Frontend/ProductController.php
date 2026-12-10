<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Brand;
use App\Models\Admin\Category;
use App\Models\Admin\Color;
use App\Models\Admin\Product;
use App\Models\Admin\Size;
use App\Models\Currency;
use App\Models\SeoSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    private const PER_PAGE = 12;

    public function singleProduct($slug)
    {
        $product = Product::where('en_Product_Slug', $slug)->where('status', 1)
            ->with('brand', 'category', 'colors', 'sizes', 'product_tags', 'product_reviews', 'product_reviews.user', 'realisations')
            ->firstOrFail();

        $data['similar_product'] = Product::where('status', 1)
            ->where('Category_Id', $product->Category_Id)
            ->where('id', '!=', $product->id)
            ->latest()->take(4)->get();
        $data['products'] = $product;

        $name = langConverter($product->en_Product_Name, $product->fr_Product_Name);
        $about = trim(strip_tags(langConverter($product->en_About, $product->fr_About)));
        $data['title'] = $name;
        $data['description'] = Str::limit($about ?: $name, 155, '');
        $data['keywords'] = collect([$name, optional($product->category)->en_Category_Name])
            ->merge($product->product_tags->pluck('tag'))->filter()->implode(', ');

        return view('front.pages.product.single_product', $data);
    }

    public function allProduct()
    {
        return $this->catalogPage(Product::query(), 'front.pages.product.all_product');
    }

    public function productListLeftSidebar()
    {
        return $this->catalogPage(Product::query(), 'front.pages.product.left_sidebar');
    }

    private function categoryBySlug($slug): Category
    {
        return Category::where('en_Category_Slug', $slug)->firstOrFail();
    }

    private function brandBySlug($slug): Brand
    {
        return Brand::where('en_BrandSlug', $slug)->firstOrFail();
    }

    public function CategoryWiseProduct($slug)
    {
        $category = $this->categoryBySlug($slug);
        return $this->catalogPage(Product::where('Category_Id', $category->id), 'front.pages.product.category_wise_product', ['category_m' => $category]);
    }

    public function CategoryWiseProductLeft($slug)
    {
        $category = $this->categoryBySlug($slug);
        return $this->catalogPage(Product::where('Category_Id', $category->id), 'front.pages.product.category_wise_product_left', ['category_m' => $category]);
    }

    public function BrandWiseProduct($slug)
    {
        $brand = $this->brandBySlug($slug);
        return $this->catalogPage(Product::where('Brand_Id', $brand->id), 'front.pages.product.brand_wise_product', ['category_m' => $brand]);
    }

    public function BrandWiseProductLeft($slug)
    {
        $brand = $this->brandBySlug($slug);
        return $this->catalogPage(Product::where('Brand_Id', $brand->id), 'front.pages.product.brand_wise_product_left', ['category_m' => $brand]);
    }

    /** Tri AJAX : renvoie le fragment HTML de la grille. */
    public function productSorting(Request $request)
    {
        return $this->catalogFragment($request, 'front.pages.product.filter_product');
    }

    /** Filtrage AJAX : renvoie le fragment HTML de la grille. */
    public function productFiltering(Request $request)
    {
        return $this->catalogFragment($request, 'front.pages.product.filter_product');
    }

    public function productSortingLeftSide(Request $request)
    {
        return $this->catalogFragment($request, 'front.pages.product.filter_leftsidebar');
    }

    public function productFilteringLeftSide(Request $request)
    {
        return $this->catalogFragment($request, 'front.pages.product.filter_leftsidebar');
    }

    public function CategorySearchProduct(Request $request)
    {
        $search = trim((string) $request->search);
        $query = Product::where(function ($q) use ($search) {
            $q->where('en_Product_Name', 'LIKE', "%{$search}%")
                ->orWhere('fr_Product_Name', 'LIKE', "%{$search}%");
        });
        if ($request->category) {
            $query->where('Category_Id', $request->category);
        }

        $products = $this->applyListing($query, $request)->paginate(self::PER_PAGE)->withQueryString();
        if ($products->isEmpty()) {
            return view('front.pages.product.empty-product', [
                'title' => __('Aucun résultat'),
                'description' => __('Aucun produit ne correspond à votre recherche.'),
                'keywords' => '',
                'search' => $search,
            ]);
        }

        return view('front.pages.product.search-result', $this->sidebarData() + [
            'products' => $products,
            'search' => $search,
            'title' => __('Résultats pour') . ' « ' . $search . ' »',
            'description' => __('Résultats de recherche pour') . ' « ' . $search . ' »',
            'keywords' => $search,
        ]);
    }

    /** Page catalogue complète (première page rendue côté serveur). */
    private function catalogPage($query, string $view, array $extra = [])
    {
        $products = $this->applyListing($query, request())->paginate(self::PER_PAGE)->withQueryString();
        $seo = SeoSetting::where('slug', 'all-products')->first();
        $name = null;
        if (isset($extra['category_m'])) {
            $m = $extra['category_m'];
            $name = $m instanceof Brand
                ? langConverter($m->en_BrandName, $m->fr_BrandName)
                : langConverter($m->en_Category_Name, $m->fr_Category_Name);
        }

        return view($view, $this->sidebarData() + $extra + [
            'products' => $products,
            'title' => $name ?: ($seo->title ?? __('Tous les produits')),
            'description' => $name ? __('Découvrez notre sélection') . ' ' . $name . ' ' . __('chez Adjia Company.') : ($seo->description ?? ''),
            'keywords' => $name ?: ($seo->keywords ?? ''),
        ]);
    }

    /** Réponse AJAX : grille filtrée + pagination. */
    private function catalogFragment(Request $request, string $view)
    {
        abort_unless($request->ajax(), 404);

        $query = Product::query();
        if ($request->category_id) {
            $query->where('Category_Id', $request->category_id);
        }
        if ($request->brand_id) {
            $query->where('Brand_Id', $request->brand_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('en_Product_Name', 'LIKE', "%{$s}%")->orWhere('fr_Product_Name', 'LIKE', "%{$s}%");
            });
        }

        $filters = $this->applyListing($query, $request)->paginate(self::PER_PAGE)->withQueryString();

        return view($view, compact('filters'));
    }

    /** Filtres (marques, couleurs, tailles, prix) et tri communs. */
    private function applyListing($query, Request $request)
    {
        $query->with('brand', 'category')->where('status', 1);

        if ($ids = array_filter((array) $request->input('brands'))) {
            $query->whereIn('Brand_Id', $ids);
        }
        if ($ids = array_filter((array) $request->input('colors'))) {
            $query->whereHas('colors', fn ($q) => $q->whereIn('colors.id', $ids));
        }
        if ($ids = array_filter((array) $request->input('sizes'))) {
            $query->whereHas('sizes', fn ($q) => $q->whereIn('sizes.id', $ids));
        }

        // Les prix saisis sont dans la devise affichée ; la base est en USD.
        $rate = $this->currencyRate();
        $effective = 'COALESCE(NULLIF(Discount_Price, 0), Price)';
        if ($request->filled('min') && is_numeric($request->min)) {
            $query->whereRaw("$effective >= ?", [$request->min / $rate]);
        }
        if ($request->filled('max') && is_numeric($request->max)) {
            $query->whereRaw("$effective <= ?", [$request->max / $rate]);
        }

        switch ($request->input('sort')) {
            case 'a-z':
                return $query->orderBy('en_Product_Name');
            case 'z-a':
                return $query->orderByDesc('en_Product_Name');
            case 'price-asc':
                return $query->orderByRaw("$effective ASC");
            case 'price-desc':
                return $query->orderByRaw("$effective DESC");
            default:
                return $query->latest();
        }
    }

    private function currencyRate(): float
    {
        $currency = session()->has('currency') ? Currency::where('currency', session('currency'))->first() : null;
        return ($currency && $currency->convert_from_usd > 0) ? (float) $currency->convert_from_usd : 1.0;
    }

    /** Données du panneau de filtres (avec effectifs). */
    private function sidebarData(): array
    {
        return [
            'category' => Category::withCount('products')->where(fn ($q) => $q->whereNull('en_Description')->orWhereNull('Category_Icon'))->get(),
            'colors' => Color::withCount('products')->get(),
            'sizes' => Size::withCount('products')->get(),
            'brands' => Brand::withCount('products')->get(),
        ];
    }
}
