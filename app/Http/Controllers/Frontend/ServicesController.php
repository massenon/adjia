<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Category;
use App\Models\Admin\Product;
use App\Models\Faq;
use App\Models\Realisation;

class ServicesController extends Controller
{
    public function index()
    {
        $categories = Category::where('Status', 1)->orderBy('id')->get();

        return view('front.pages.services.index', [
            'categories' => $categories,
            'services' => config('adjia-services'),
            // Chiffres de la bande : tous comptés en base (jamais saisis à la main).
            'stats' => [
                'categories' => $categories->count(),
                'produits' => Product::where('status', 1)->count(),
                'videos' => Realisation::publiees()->where('type', 'video')->count(),
            ],
            'produits' => Product::where('status', 1)->latest('id')->take(4)->get(),
            'faqs' => Faq::orderBy('id')->take(8)->get(),
        ]);
    }
}
