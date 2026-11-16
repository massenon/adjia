<?php

namespace Tests\Feature\Deploy;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\ContenuControles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ContenuControlesTest extends DeployTestCase
{
    private $chemins;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chemins = $this->fauxServeur();
        config(['atelier.photos' => [], 'atelier.videos' => []]);
    }

    private function controles(): array
    {
        return (new ContenuControles($this->chemins))->controles();
    }

    private function produit(array $images, int $statut = 1): int
    {
        return DB::table('products')->insertGetId([
            'en_Product_Name' => 'Produit de test', 'en_Product_Slug' => 'produit-de-test-' . uniqid(), 'en_About' => '-', 'Price' => 1000,
            'Primary_Image' => $images[0], 'Image2' => $images[1] ?? null, 'en_Description' => '-', 'en_ShippingReturn' => '-',
            'en_AdditionalInformation' => '-', 'fr_Product_Name' => 'Produit de test', 'fr_Product_Slug' => 'produit-de-test', 'fr_About' => '-', 'fr_Description' => '-', 'fr_ShippingReturn' => '-', 'fr_AdditionalInformation' => '-', 'Voucher' => 'ABC123', 'Status' => $statut,
        ]);
    }

    private function deposer(string $fichier): void
    {
        File::put($this->racine . '/public/uploaded_files/product_image/' . $fichier, 'x');
    }

    public function test_un_contenu_complet_est_ok()
    {
        $this->deposer('a.jpg');
        $this->deposer('b.jpg');
        $this->produit(['a.jpg', 'b.jpg']);

        foreach ($this->controles() as $controle) {
            $this->assertSame(Controle::OK, $controle->niveau, $controle->libelle . ' : ' . $controle->detail);
        }
    }

    public function test_les_images_manquantes_des_produits_actifs_sont_listees()
    {
        $this->deposer('presente.jpg');
        $this->produit(['presente.jpg', 'absente-un.jpg']);
        $this->produit(['absente-deux.jpg']);
        $this->produit(['inactif-absent.jpg'], 0);
        $controles = $this->controles();

        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'Images des produits actifs'));
        $detail = $this->detail($controles, 'Images des produits actifs');
        $this->assertStringContainsString('2 image(s) manquante(s)', $detail);
        $this->assertStringContainsString('absente-un.jpg', $detail);
        $this->assertStringContainsString('absente-deux.jpg', $detail);
        $this->assertStringNotContainsString('inactif-absent.jpg', $detail);
        $this->assertStringNotContainsString('presente.jpg', $detail);
    }

    public function test_les_videos_affiches_et_photos_d_atelier_absentes_sont_signalees()
    {
        File::ensureDirectoryExists($this->racine . '/public/uploaded_files/atelier');
        File::put($this->racine . '/public/uploaded_files/atelier/photo.jpg', 'x');
        config([
            'atelier.photos' => ['p' => ['path' => 'uploaded_files/atelier/photo.jpg']],
            'atelier.videos' => ['01' => ['src' => 'uploaded_files/atelier/videos/v1.mp4', 'poster' => 'uploaded_files/atelier/videos/posters/v1.jpg']],
        ]);
        $controles = $this->controles();

        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'Vidéos, affiches'));
        $this->assertStringContainsString('2 fichier(s) manquant(s)', $this->detail($controles, 'Vidéos, affiches'));

        File::ensureDirectoryExists($this->racine . '/public/uploaded_files/atelier/videos/posters');
        File::put($this->racine . '/public/uploaded_files/atelier/videos/v1.mp4', 'x');
        File::put($this->racine . '/public/uploaded_files/atelier/videos/posters/v1.jpg', 'x');
        $this->assertSame(Controle::OK, $this->niveau($this->controles(), 'Vidéos, affiches'));
    }

    public function test_les_fichiers_des_realisations_publiees_sont_verifies()
    {
        DB::table('realisations')->insert(['type' => 'video', 'titre' => 'T', 'slug' => 'realisation-test', 'fichier' => 'uploaded_files/realisations/absente.mp4', 'categorie' => 'autres', 'publie' => 1]);

        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($this->controles(), 'Vidéos, affiches'));
    }

    public function test_un_bundle_absent_est_bloquant()
    {
        File::delete($this->racine . '/public/frontend/amerce/js/front.min.js');

        $this->assertSame(Controle::BLOQUANT, $this->niveau($this->controles(), 'Bundles front.min'));
    }

    public function test_un_bundle_plus_ancien_que_ses_sources_avertit()
    {
        touch($this->racine . '/public/frontend/amerce/css/front.min.css', time() - 3600);
        touch($this->racine . '/public/frontend/amerce/css/a.css', time());
        $controles = $this->controles();

        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'Bundles front à jour'));
        $this->assertStringContainsString('npm run build:front', $this->detail($controles, 'Bundles front à jour'));
        $this->assertStringContainsString('front.min.css', $this->detail($controles, 'Bundles front à jour'));
        $this->assertStringNotContainsString('front.min.js', $this->detail($controles, 'Bundles front à jour'));
    }

    public function test_le_texte_arabe_dans_les_colonnes_francaises_est_rapporte_sans_afficher_le_contenu()
    {
        DB::table('testimonials')->insert(['Image' => 'x.jpg', 'Name' => 'Client', 'en_Description' => 'Très bien', 'fr_Description' => 'مرحبا بكم في المتجر', 'star' => 5]);
        $controles = $this->controles();

        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'Texte arabe'));
        $detail = $this->detail($controles, 'Texte arabe');
        $this->assertStringContainsString('testimonials.fr_Description (1)', $detail);
        $this->assertStringNotContainsString('مرحبا', $detail);

        DB::table('testimonials')->delete();
        $this->assertSame(Controle::OK, $this->niveau($this->controles(), 'Texte arabe'));
    }
}
