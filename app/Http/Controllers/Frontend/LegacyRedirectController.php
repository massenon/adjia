<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Brand;
use App\Models\Admin\Category;
use Illuminate\Http\RedirectResponse;

/**
 * Redirections 301 des anciennes URLs anglaises (conservation du référencement).
 * Contrôleur (et non closures) pour que « php artisan route:cache » fonctionne.
 */
class LegacyRedirectController extends Controller
{
    public function product(string $slug): RedirectResponse
    {
        return redirect()->route('single.product', $slug, 301);
    }

    public function category($id): RedirectResponse
    {
        return redirect()->route('category.product', Category::findOrFail($id), 301);
    }

    public function brand($id): RedirectResponse
    {
        return redirect()->route('brand.product', Brand::findOrFail($id), 301);
    }

    public function search(): RedirectResponse
    {
        return redirect()->route('category.search', request()->query(), 301);
    }
}
