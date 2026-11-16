<?php

namespace Tests\Feature\Realisations;

use App\Models\Realisation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Feature\Crm\CrmTestCase;

class RealisationsAdminTest extends CrmTestCase
{
    private function video(array $s = []): Realisation
    {
        return Realisation::create($s + [
            'type' => 'video', 'titre' => 'Vidéo test', 'fichier' => 'uploaded_files/atelier/videos/web/atelier-adjia-realisation-04.mp4',
            'affiche' => 'uploaded_files/atelier/videos/posters/atelier-adjia-realisation-04.jpg', 'largeur' => 480, 'hauteur' => 848,
            'categorie' => 'enseignes', 'publie' => true, 'ordre' => 1,
        ]);
    }

    public function test_admin_crud_complet_et_permissions()
    {
        $this->get(route('admin.realisations.index'))->assertRedirect();
        $this->actingAs($this->adminAvec(['product-list']));
        $this->getJson(route('admin.realisations.index'))->assertForbidden();

        $this->actingAs($this->adminAvec(['cms-list', 'cms-create', 'cms-edit', 'cms-delete']));
        $this->get(route('admin.realisations.index'))->assertOk();
        $this->get(route('admin.realisations.create'))->assertOk();

        $photo = UploadedFile::fake()->image('enseigne.jpg', 800, 600);
        $this->post(route('admin.realisations.store'), [
            'type' => 'photo', 'titre' => 'Enseigne admin test', 'categorie' => 'enseignes', 'ordre' => 99, 'publie' => 1, 'fichier' => $photo,
        ])->assertRedirect();
        $r = Realisation::firstWhere('titre', 'Enseigne admin test');
        $this->assertSame('enseigne-admin-test', $r->slug);
        $this->assertMatchesRegularExpression('#^uploaded_files/realisations/[A-Za-z0-9]{32}\.jpg$#', $r->fichier);
        $this->assertFileExists(public_path($r->fichier));
        $this->assertSame(800, $r->largeur);

        $this->get(route('admin.realisations.edit', $r))->assertOk()->assertSee('Enseigne admin test');
        $this->put(route('admin.realisations.update', $r), ['type' => 'photo', 'titre' => 'Titre modifié', 'categorie' => 'decoration', 'ordre' => 99, 'publie' => 0])->assertRedirect();
        $r->refresh();
        $this->assertSame('Titre modifié', $r->titre);
        $this->assertFalse($r->publie);

        $this->post(route('admin.realisations.toggle', $r))->assertRedirect();
        $this->assertTrue($r->fresh()->publie);

        $fichier = public_path($r->fichier);
        $this->delete(route('admin.realisations.destroy', $r))->assertRedirect(route('admin.realisations.index'));
        $this->assertNull(Realisation::find($r->id));
        $this->assertFileDoesNotExist($fichier);
    }

    public function test_admin_refuse_un_faux_fichier_et_ne_supprime_jamais_les_medias_d_atelier()
    {
        $this->actingAs($this->adminAvec(['cms-list', 'cms-create', 'cms-edit', 'cms-delete']));

        $faux = UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;');
        $this->postJson(route('admin.realisations.store'), ['type' => 'photo', 'titre' => 'Piège', 'categorie' => 'autres', 'fichier' => $faux])
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);
        $this->postJson(route('admin.realisations.store'), ['type' => 'video', 'titre' => 'Sans média', 'categorie' => 'autres'])
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);
        $this->assertSame(0, Realisation::count());

        $atelier = $this->video(['slug' => 'atelier-protege']);
        $this->delete(route('admin.realisations.destroy', $atelier))->assertRedirect();
        $this->assertTrue(File::exists(public_path('uploaded_files/atelier/videos/web/atelier-adjia-realisation-04.mp4')));
        $this->assertTrue(File::exists(public_path('uploaded_files/atelier/videos/posters/atelier-adjia-realisation-04.jpg')));
    }

    public function test_ordre_monte_et_descend()
    {
        $a = $this->video(['slug' => 'a', 'titre' => 'A', 'ordre' => 1]);
        $b = $this->video(['slug' => 'b', 'titre' => 'B', 'ordre' => 2]);
        $this->actingAs($this->adminAvec(['cms-list', 'cms-edit']));

        $this->post(route('admin.realisations.ordre', [$b, 'haut']))->assertRedirect();

        $this->assertLessThan($a->fresh()->ordre, $b->fresh()->ordre);
        $this->withoutExceptionHandling();
        $this->expectException(NotFoundHttpException::class);
        $this->post(route('admin.realisations.ordre', [$b, 'nimporte']));
    }
}
