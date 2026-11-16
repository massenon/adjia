<?php

namespace App\Support\Admin;

use App\Http\Controllers\Frontend\SeoController;
use App\Models\Admin\Product;
use App\Models\ClickEvent;
use App\Models\SeoSetting;

/**
 * Contrôles SEO internes (aucune donnée externe) : couverture des balises meta, pages les plus cliquées,
 * présence du sitemap et de robots.txt. Les positions de mots-clés et les backlinks ne sont PAS calculés ici :
 * ils exigent Google Search Console ou un outil externe.
 */
class SeoAudit
{
    public const TITLE_MIN = 10;
    public const TITLE_MAX = 60;
    public const DESC_MIN = 70;
    public const DESC_MAX = 160;

    /** Pages gérées dans « SEO par page » (voir Menu::SEO_PAGES). */
    public const PAGES = ['home' => 'Accueil', 'about-us' => 'À propos', 'contact' => 'Contact', 'blog' => 'Blog', 'all-products' => 'Produits'];

    /** @return array{pages: array, produits: array} */
    public function couverture(): array
    {
        $settings = SeoSetting::whereIn('slug', array_keys(self::PAGES))->get()->keyBy('slug');
        $pages = [];
        foreach (self::PAGES as $slug => $label) {
            $s = $settings->get($slug);
            $pages[] = [
                'slug' => $slug,
                'label' => $label,
                'problemes' => $this->problemes((string) ($s->title ?? ''), (string) ($s->description ?? '')),
            ];
        }

        $total = 0;
        $sansDescription = 0;
        $titresLongs = 0;
        $exemples = [];
        Product::where('Status', ACTIVE)->select('id', 'fr_Product_Name', 'fr_Description')->orderBy('id')
            ->chunk(200, function ($chunk) use (&$total, &$sansDescription, &$titresLongs, &$exemples) {
                foreach ($chunk as $p) {
                    $total++;
                    $titre = trim((string) $p->fr_Product_Name);
                    $desc = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $p->fr_Description))));
                    $manque = mb_strlen($desc) < self::DESC_MIN;
                    $long = mb_strlen($titre) > self::TITLE_MAX;
                    $sansDescription += $manque ? 1 : 0;
                    $titresLongs += $long ? 1 : 0;
                    if (($manque || $long) && count($exemples) < 5) {
                        $exemples[] = ['id' => $p->id, 'nom' => $titre, 'manque' => $manque, 'long' => $long];
                    }
                }
            });

        return ['pages' => $pages, 'produits' => compact('total', 'sansDescription', 'titresLongs', 'exemples')];
    }

    /** @return list<string> */
    private function problemes(string $title, string $description): array
    {
        $out = [];
        $t = mb_strlen(trim($title));
        $d = mb_strlen(trim($description));
        if ($t === 0) {
            $out[] = 'titre manquant';
        } elseif ($t < self::TITLE_MIN || $t > self::TITLE_MAX) {
            $out[] = 'titre de ' . $t . ' caractères (idéal : ' . self::TITLE_MIN . ' à ' . self::TITLE_MAX . ')';
        }
        if ($d === 0) {
            $out[] = 'méta-description manquante';
        } elseif ($d < self::DESC_MIN || $d > self::DESC_MAX) {
            $out[] = 'méta-description de ' . $d . ' caractères (idéal : ' . self::DESC_MIN . ' à ' . self::DESC_MAX . ')';
        }

        return $out;
    }

    /** Pages publiques les plus cliquées sur la période. */
    public function pagesLesPlusCliquees(int $days = 30, int $limit = 5)
    {
        return ClickEvent::where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->whereNotNull('page')->selectRaw('page, COUNT(*) as total')
            ->groupBy('page')->orderByDesc('total')->limit($limit)->get();
    }

    /** Contrôle du sitemap et de robots.txt tels que servis par le site. */
    public function indexation(): array
    {
        $controller = app(SeoController::class);
        $result = ['sitemap_urls' => null, 'robots_ok' => false, 'robots_sitemap' => false, 'robots_bloque_tout' => false];
        try {
            $result['sitemap_urls'] = substr_count((string) $controller->sitemap()->getContent(), '<url>');
        } catch (\Throwable $e) {
            report($e);
        }
        try {
            $robots = (string) $controller->robots()->getContent();
            $result['robots_ok'] = $robots !== '';
            $result['robots_sitemap'] = (bool) preg_match('/^Sitemap:\s*\S+/mi', $robots);
            $result['robots_bloque_tout'] = (bool) preg_match('/^Disallow:\s*\/\s*$/m', $robots);
        } catch (\Throwable $e) {
            report($e);
        }

        return $result;
    }
}
