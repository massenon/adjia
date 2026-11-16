<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class  Locale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Refonte francophone : on repart du français et de la devise par défaut pour les sessions antérieures.
        if (session('site_version') !== 2) {
            session()->forget(['APP_LOCALE', 'lang_dir', 'currency']);
            session(['site_version' => 2]);
        }
        $avail_able_locales=['en','fr'];
        $locale=session('APP_LOCALE');
        $locale=in_array($locale,$avail_able_locales) ? $locale:config('app.locale');
        app()->setLocale($locale);
        return $next($request);
    }
}
