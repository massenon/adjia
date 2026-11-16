<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Le panneau d'administration est toujours en français (libellés dans resources/lang/fr.json).
 */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale('fr');
        session(['APP_LOCALE' => 'fr', 'lang_dir' => 'ltr']);

        return $next($request);
    }
}
