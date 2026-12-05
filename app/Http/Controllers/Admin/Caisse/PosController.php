<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Models\Caisse\PointVente;
use App\Models\Caisse\Session;
use App\Services\Caisse\CaisseSettings;
use App\Services\Caisse\PinService;
use App\Services\Facturation\Parametres;
use Illuminate\Http\Request;

/** Écran de caisse plein écran (PWA) : page, Service Worker (portée /admin/caisse/), manifeste et page de repli hors ligne. */
class PosController extends Controller
{
    /** Fichiers de l'interface mis en cache pour fonctionner sans Internet. Tout changement de l'un d'eux change la version du cache. */
    private const COQUE = [
        'frontend/amerce/fonts/fonts.css',
        'frontend/amerce/fonts/dm-sans-latin.woff2',
        'admin/css/all.min.css',
        'admin/webfonts/fa-solid-900.woff2',
        'admin/webfonts/fa-regular-400.woff2',
        'admin/webfonts/fa-brands-400.woff2',
        'backend/css/caisse.css',
        'backend/css/caisse-ticket.css',
        'backend/js/caisse/vendor/qrcode.js',
        'backend/js/caisse/cart.js',
        'backend/js/caisse/store.js',
        'backend/js/caisse/queue.js',
        'backend/js/caisse/catalogue.js',
        'backend/js/caisse/sync.js',
        'backend/js/caisse/ticket.js',
        'backend/js/caisse/pos.js',
    ];

    public function index(Request $request, PinService $pins, CaisseSettings $reglages, Parametres $facturation)
    {
        $user = $request->user();
        $sessions = Session::where('statut', Session::OUVERTE)->with('caissier:id,name')->get()->keyBy('point_vente_id');
        $pointsVente = PointVente::where('actif', true)->orderBy('id')->get()->map(fn (PointVente $pv) => [
            'id' => $pv->id, 'nom' => $pv->nom, 'format_ticket' => $pv->format_ticket,
            'session' => ($s = $sessions->get($pv->id)) ? ['id' => $s->id, 'caissier_id' => $s->caissier_id, 'caissier' => $s->caissier?->name, 'ouverte_le' => $s->ouverte_le->toIso8601String(), 'fond_caisse' => $s->fond_caisse] : null,
        ])->all();

        $config = [
            'utilisateur' => ['id' => $user->id, 'nom' => $user->name],
            'pointsVente' => $pointsVente,
            'aPin' => $pins->possede($user),
            'droits' => ['remise' => $user->can('caisse-remise'), 'cloturer' => $user->can('caisse-cloturer')],
            'verrouMinutes' => (int) $reglages->get('verrou_minutes'),
            'jeton' => csrf_token(),
            'swVersion' => $this->version(),
            'urls' => [
                'sw' => route('admin.caisse.sw', [], false), 'scope' => route('admin.caisse.pos', [], false), 'horsLigne' => route('admin.caisse.hors-ligne', [], false),
                'etat' => route('admin.caisse.api.etat', [], false), 'jeton' => route('admin.caisse.api.jeton', [], false),
                'catalogue' => route('admin.caisse.api.catalogue', [], false), 'parametres' => route('admin.caisse.api.parametres', [], false),
                'clients' => route('admin.caisse.api.clients', [], false), 'sync' => route('admin.caisse.api.ventes.sync', [], false),
                'ouvrir' => route('admin.caisse.api.sessions.ouvrir', [], false), 'cloturer' => route('admin.caisse.api.sessions.cloturer', ['session' => '__ID__'], false),
                'mouvement' => route('admin.caisse.api.mouvements.store', ['session' => '__ID__'], false),
                'pinVerifier' => route('admin.caisse.api.pin.verifier', [], false), 'pinDefinir' => route('admin.caisse.pin.definir', [], false),
                'reauth' => route('admin.caisse.api.reauth', [], false), 'ticket' => route('admin.caisse.ventes.ticket', ['vente' => '__ID__'], false),
                'ventes' => route('admin.caisse.ventes.index', [], false), 'quitter' => route('admin.logout', [], false), 'admin' => route('admin.caisse.dashboard', [], false),
            ],
        ];

        return view('caisse.pos', ['config' => $config, 'societe' => $facturation->get('raison_sociale')])->withHeaders(['Cache-Control' => 'no-store']);
    }

    /** Service Worker : le texte du fichier public est complété par la version et la liste des fichiers de la coque. */
    public function serviceWorker()
    {
        $source = file_get_contents(public_path('backend/js/caisse/sw.js'));
        $coque = array_map(fn ($f) => '/' . $f, self::COQUE);
        $js = str_replace(['__VERSION__', '__COQUE__', '__REPLI__'], [$this->version(), json_encode($coque, JSON_UNESCAPED_SLASHES), json_encode(route('admin.caisse.hors-ligne', [], false), JSON_UNESCAPED_SLASHES)], $source);

        return response($js, 200, ['Content-Type' => 'application/javascript; charset=UTF-8', 'Service-Worker-Allowed' => '/admin/caisse/', 'Cache-Control' => 'no-cache']);
    }

    public function manifest()
    {
        return response()->json([
            'name' => 'Caisse ' . ((string) app(Parametres::class)->get('raison_sociale') ?: config('app.name')),
            'short_name' => 'Caisse',
            'lang' => 'fr',
            'start_url' => route('admin.caisse.pos', [], false),
            'scope' => '/admin/caisse/',
            'display' => 'fullscreen',
            'display_override' => ['fullscreen', 'standalone'],
            'background_color' => '#F7F7F7',
            'theme_color' => '#986848',
            'icons' => [
                ['src' => '/frontend/amerce/images/logo/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/frontend/amerce/images/logo/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/frontend/amerce/images/logo/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }

    public function horsLigne()
    {
        return response()->view('caisse.hors-ligne')->header('Cache-Control', 'no-cache');
    }

    /** Empreinte des fichiers de la coque : change à chaque déploiement qui modifie l'interface de caisse. */
    private function version(): string
    {
        $empreinte = collect(self::COQUE)->map(fn ($f) => $f . ':' . (@filemtime(public_path($f)) ?: 0))->implode('|');

        return substr(md5($empreinte . '|' . @filemtime(public_path('backend/js/caisse/sw.js'))), 0, 12);
    }
}
