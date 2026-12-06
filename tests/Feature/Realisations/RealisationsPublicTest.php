<?php

namespace Tests\Feature\Realisations;

use App\Models\Realisation;
use Database\Seeders\RealisationsSeeder;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Seo\SeoTestCase;

class RealisationsPublicTest extends SeoTestCase
{
    private function video(array $s = []): Realisation
    {
        return Realisation::create($s + [
            'type' => 'video', 'titre' => 'Vidéo test', 'fichier' => 'uploaded_files/atelier/videos/web/atelier-adjia-realisation-04.mp4',
            'affiche' => 'uploaded_files/atelier/videos/posters/atelier-adjia-realisation-04.jpg', 'largeur' => 480, 'hauteur' => 848,
            'categorie' => 'enseignes', 'publie' => true, 'ordre' => 1,
        ]);
    }

    public function test_le_seeder_importe_13_videos_et_2_photos_sans_inventer_de_client_et_reste_idempotent()
    {
        $this->seed(RealisationsSeeder::class);
        $this->seed(RealisationsSeeder::class);

        $this->assertSame(13, Realisation::where('type', 'video')->count());
        $this->assertSame(2, Realisation::where('type', 'photo')->count());
        $this->assertSame(0, Realisation::whereNotNull('citation')->orWhereNotNull('client_nom')->orWhereNotNull('client_fonction')->count());
        foreach (Realisation::all() as $r) {
            $this->assertFileExists(public_path($r->fichier));
        }
    }

    public function test_la_page_publique_affiche_filtres_galerie_videos_et_donnees_structurees()
    {
        $this->seed(RealisationsSeeder::class);
        Realisation::where('slug', 'realisation-adjia-video-02')->update(['publie' => false]);

        $html = $this->get(route('realisations.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('data-filter="trophees"', $html);
        $this->assertStringContainsString('aria-pressed', $html);
        $this->assertSame(12, substr_count($html, '<video '));
        $this->assertSame(12, substr_count($html, 'preload="none"'));
        $this->assertStringNotContainsString('autoplay', $html);
        $this->assertStringNotContainsString('<blockquote', $html);
        $this->assertStringNotContainsString('Ils nous ont fait confiance', $html);

        $blocs = collect(preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m) ? $m[1] : [])->map(fn ($j) => json_decode($j, true));
        $this->assertSame(12, $blocs->where('@type', 'VideoObject')->count());
        $this->assertSame(1, $blocs->where('@type', 'CollectionPage')->count());
        $this->assertSame(1, $blocs->where('@type', 'BreadcrumbList')->count());
        $video = $blocs->firstWhere('@type', 'VideoObject');
        foreach (['name', 'description', 'thumbnailUrl', 'uploadDate', 'contentUrl'] as $cle) {
            $this->assertNotEmpty($video[$cle], $cle);
        }
        foreach ($m[1] as $json) {
            $this->assertStringNotContainsString('atelier-adjia-realisation-02.mp4', $json);
        }
        preg_match_all('#<img [^>]*>#', $html, $imgs);
        foreach ($imgs[0] as $img) {
            $this->assertMatchesRegularExpression('#\salt="[^"]+"#', $img);
            $this->assertMatchesRegularExpression('#\stitle="[^"]+"#', $img);
        }
    }

    public function test_la_carte_temoignage_n_affiche_citation_et_client_que_s_ils_sont_renseignes()
    {
        $this->video(['slug' => 'sans-citation', 'titre' => 'Sans citation']);
        $this->video(['slug' => 'avec-citation', 'titre' => 'Avec citation', 'citation' => 'Très satisfait du travail.', 'client_nom' => 'Client Exemple', 'client_fonction' => 'Gérant']);

        $html = $this->get(route('realisations.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<blockquote'));
        $this->assertStringContainsString('Très satisfait du travail.', $html);
        $this->assertStringContainsString('Client Exemple', $html);
        $this->assertStringContainsString('Ils nous ont fait confiance', $html);
    }

    public function test_sitemap_et_seo_incluent_la_page()
    {
        Cache::forget('seo.sitemap');
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('realisations.index'), false);
    }
}
