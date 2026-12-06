<?php

namespace Tests\Feature\Realisations;

use App\Models\Realisation;
use Database\Seeders\RealisationsAtelierSeeder;
use Database\Seeders\RealisationsClientsSeeder;
use Database\Seeders\RealisationsNouveautesSeeder;
use Database\Seeders\RealisationsSeeder;
use Tests\Feature\Seo\SeoTestCase;

class RealisationsAtelierTest extends SeoTestCase
{
    private function photosAffichees(): array
    {
        return Realisation::publiees()->where('type', 'photo')->pluck('slug')->all();
    }

    public function test_la_section_photos_compte_4_photos_dont_les_2_nouvelles_en_tete()
    {
        $this->seed(RealisationsSeeder::class);
        $this->seed(RealisationsAtelierSeeder::class);
        $this->seed(RealisationsAtelierSeeder::class); // idempotent

        $this->assertSame([
            'realisation-adjia-photo-pose-enseigne-imprimee', 'realisation-adjia-photo-assemblage-lettres-dorees',
            'realisation-adjia-photo-lettres', 'realisation-adjia-photo-decoupe',
        ], $this->photosAffichees());
        foreach (Realisation::where('type', 'photo')->get() as $r) {
            $this->assertFileExists(public_path($r->fichier));
        }
        $html = $this->get(route('realisations.index'))->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, 'class="adjia-gallery-cap"'));
    }

    public function test_les_4_anciennes_photos_sont_retirees_d_une_base_existante()
    {
        // Base déjà en ligne : les 6 photos d'origine existent.
        foreach (['lettres', 'decoupe', 'equipe', 'sac1', 'sac2', 'pose'] as $i => $cle) {
            Realisation::create(['type' => 'photo', 'slug' => 'realisation-adjia-photo-' . $cle, 'titre' => $cle, 'fichier' => 'uploaded_files/atelier/atelier-adjia-equipe-fabrication-enseigne.jpg', 'categorie' => 'autres', 'publie' => true, 'ordre' => $i + 1]);
        }

        $this->seed(RealisationsAtelierSeeder::class);

        $this->assertSame(4, count($this->photosAffichees()));
        foreach (RealisationsAtelierSeeder::RETIREES as $cle) {
            $this->assertFalse(Realisation::where('slug', 'realisation-adjia-photo-' . $cle)->exists());
        }
        // Les fichiers retirés restent disponibles pour les autres pages du site.
        foreach (['equipe', 'sac1', 'sac2', 'pose'] as $cle) {
            $this->assertFileExists(public_path(config("atelier.photos.$cle.path")));
        }
    }

    public function test_les_4_nouvelles_videos_sont_en_tete_avec_leurs_clients_et_leurs_fichiers()
    {
        $this->seed(RealisationsNouveautesSeeder::class);
        $this->seed(RealisationsSeeder::class);
        $this->seed(RealisationsClientsSeeder::class);

        $videos = Realisation::publiees()->where('type', 'video')->get();
        $this->assertSame([43, 44, 45, 46, 14], $videos->take(5)->map(fn ($r) => (int) substr($r->slug, -2))->all());
        $this->assertSame('HLAB Hydro Laboratoire', Realisation::where('slug', 'realisation-adjia-video-43')->value('client_nom'));
        $this->assertNull(Realisation::where('slug', 'realisation-adjia-video-44')->value('client_nom')); // aucun nom lisible
        $this->assertSame('Perfume House by Abeke 229', Realisation::where('slug', 'realisation-adjia-video-45')->value('client_nom'));
        $this->assertSame('Fusion Studio', Realisation::where('slug', 'realisation-adjia-video-46')->value('client_nom'));
        foreach ($videos->take(4) as $r) {
            $this->assertFileExists(public_path($r->fichier));
            $this->assertFileExists(public_path($r->affiche));
        }
    }
}
