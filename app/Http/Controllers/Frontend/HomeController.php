<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Advertise;
use App\Models\Admin\Blog;
use App\Models\Admin\Brand;
use App\Models\Admin\CompanyStory;
use App\Models\Admin\ImageGallery;
use App\Models\Admin\Product;
use App\Models\Admin\Slider;
use App\Models\Admin\Testimonial;
use App\Models\Banner;
use App\Models\Faq;
use App\Models\ProductReview;
use App\Models\Realisation;
use App\Models\Currency;
use App\Models\Language;
use App\Models\SeoSetting;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class HomeController extends Controller
{

    public  function index()
    {
        if (file_exists(storage_path('installed'))) {
            if (!Session::has('currency')) {
                Session::put('currency', Setting::where('slug', 'default_currency')->first()->value ?? 'USD');
            }
            $data['sliders'] = Slider::latest()->get();
            $data['banner'] = Banner::first();
            $data['promotion'] = Advertise::latest()->get();
            $data['blogs'] = Blog::with('tags')->latest()->get();
            $data['brands'] = Brand::latest()->get();
            $data['story'] = CompanyStory::latest()->get();
            $base = fn () => Product::with('brand', 'category', 'colors', 'sizes', 'product_tags')->where('status', 1)->latest();
            $perPage = allsetting('home_trending_page');
            $data['products'] = $base()->take(12)->get();
            $data['new_arrivals'] = $base()->where('New_Arrival', ACTIVE)->take($perPage)->get();
            $data['best_sellings'] = $base()->where('Best_Selling', ACTIVE)->take($perPage)->get();
            $data['on_sales'] = $base()->where('On_Sale', ACTIVE)->take($perPage)->get();
            $data['featured_products'] = $base()->where('Featured_Product', ACTIVE)->take($perPage)->get();
            // Onglets d'accueil : 8 produits actifs chacun, jamais les mêmes d'un onglet à l'autre.
            // Nouveautés = les plus récents ; Tendance = produits « mis en avant » puis les plus récents ;
            // Coups de cœur = sélection éditoriale (meilleures ventes cochées, promotions) : aucune donnée de vente réelle n'est utilisée.
            $nouveautes = $base()->take(8)->get();
            $vus = $nouveautes->pluck('id');
            $completer = function ($prioritaires) use ($base, &$vus) {
                $liste = $prioritaires->reject(fn ($p) => $vus->contains($p->id))->take(8);
                if ($liste->count() < 8) {
                    $liste = $liste->concat($base()->whereNotIn('id', $vus->concat($liste->pluck('id')))->take(8 - $liste->count())->get());
                }
                $vus = $vus->concat($liste->pluck('id'));

                return $liste->values();
            };
            $data['tab_trend'] = $completer($base()->where('Featured_Product', ACTIVE)->take(30)->get());
            $data['tab_hearts'] = $completer($base()->where('Best_Selling', ACTIVE)->take(30)->get()->concat($base()->where('On_Sale', ACTIVE)->take(30)->get())->unique('id'));
            $data['tab_new'] = $nouveautes;
            $data['sign_products'] = $base()->where('en_Product_Slug', 'like', 'enseigne%')->take(4)->get();
            // « Ils nous ont fait confiance » : réalisations dont le nom du client est renseigné (un seul visuel par client).
            $data['clients'] = Realisation::publiees()->where('type', 'video')->whereNotNull('affiche')
                ->whereRaw("TRIM(COALESCE(client_nom, '')) <> ''")->get()->unique('client_nom')->take(24)->values();
            $data['testimonial'] = Testimonial::get();
            // Avis publiés uniquement (modérés) : la section n'apparaît que s'il y en a.
            $data['reviews'] = ProductReview::approved()->with('product', 'user')->latest()->take(6)->get()->filter(fn ($r) => $r->product && $r->product->status == 1)->values();
            $data['faqItems'] = Faq::orderBy('id')->take(6)->get()->map(fn ($f) => [
                trim(langConverter($f->question, $f->question_fr) ?: $f->question),
                trim(langConverter($f->answer, $f->answer_fr) ?: $f->answer),
            ])->filter(fn ($f) => $f[0] !== '' && $f[1] !== '')->values()->all();
            $seo = SeoSetting::where('slug', 'home')->first();
            $data['title'] = optional($seo)->title;
            $data['description'] = optional($seo)->description;
            $data['keywords'] = optional($seo)->keywords;
            return view('front.index', $data);
        } else {
            return redirect()->to('/install');
        }
    }
    public function theme_set(Request $request)
    {
        if (config('app.demo')) {
            session(['theme' => $request->theme]);
        }
        return redirect()->route('front');
    }
    public function localeSwitch($locale)
    {
        $lang = Language::where('locale', $locale)->first();
        session(['APP_LOCALE' => $locale, 'lang_dir' => $lang->direction]);
        return redirect()->back();
    }
    public function currencySwitch($currency)
    {
        Session::put('currency', $currency);
        return redirect()->back();
    }
}
