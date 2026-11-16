<?php

namespace Tests\Feature\Reviews;

use App\Models\Admin\Testimonial;
use App\Models\ProductReview;
use App\Models\User;
use Database\Seeders\RemoveDemoSocialProofSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Feature\ShopTestCase;

class RemoveDemoSocialProofSeederTest extends ShopTestCase
{
    private string $backup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'demo-social-proof-' . uniqid() . '.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->backup);
        parent::tearDown();
    }

    private function seeder(): RemoveDemoSocialProofSeeder
    {
        $seeder = new RemoveDemoSocialProofSeeder();
        $seeder->backupFile = $this->backup;

        return $seeder;
    }

    private function testimonial(string $name, string $fr): int
    {
        return DB::table('testimonials')->insertGetId(['Image' => 'x.jpg', 'Name' => $name, 'en_Description' => 'Texte', 'fr_Description' => $fr, 'star' => 5]);
    }

    public function test_supprime_les_faux_temoignages_et_les_avis_de_demonstration_puis_les_restaure()
    {
        $fake = $this->testimonial('Marie L', 'لا توجد طبقة مبتكرة لإيقافها');
        $real = $this->testimonial('Cliente réelle', 'Très bon accueil, travail soigné.');
        $demo = User::factory()->create(['name' => 'William Smith']);
        $customer = User::factory()->create(['name' => 'Awa Dossou']);
        $productId = $this->makeProduct();
        $demoReview = ProductReview::create(['rating' => 5, 'feedback' => 'Faux avis de démonstration', 'product_id' => $productId, 'user_id' => $demo->id]);
        $realReview = ProductReview::create(['rating' => 4, 'feedback' => 'Vrai avis client', 'product_id' => $productId, 'user_id' => $customer->id]);

        $this->seeder()->run();

        $this->assertNull(Testimonial::find($fake));
        $this->assertNotNull(Testimonial::find($real));
        $this->assertNull(ProductReview::find($demoReview->id));
        $this->assertNotNull(ProductReview::find($realReview->id));
        $this->assertFileExists($this->backup);

        $this->seeder()->restore();

        $this->assertNotNull(Testimonial::find($fake));
        $this->assertNotNull(ProductReview::find($demoReview->id));
    }

    public function test_relancer_le_seeder_est_sans_effet()
    {
        $this->testimonial('Marie L', 'لا توجد طبقة مبتكرة لإيقافها');

        $this->seeder()->run();
        $this->seeder()->run();

        $this->assertSame(0, DB::table('testimonials')->count());
    }

    public function test_refuse_de_s_executer_en_production()
    {
        $id = $this->testimonial('Marie L', 'لا توجد طبقة مبتكرة لإيقافها');
        $this->app['env'] = 'production';

        $this->seeder()->run();

        $this->assertNotNull(Testimonial::find($id));
        $this->assertFileDoesNotExist($this->backup);
    }
}
