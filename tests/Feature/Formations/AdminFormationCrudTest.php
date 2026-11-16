<?php

namespace Tests\Feature\Formations;

use App\Models\Formation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Feature\Crm\CrmTestCase;

class AdminFormationCrudTest extends CrmTestCase
{
    private function admin()
    {
        return $this->adminAvec(['cms-list', 'cms-create', 'cms-edit', 'cms-delete']);
    }

    private function donnees(array $s = []): array
    {
        return $s + [
            'titre' => 'Formation admin test', 'niveau' => 'initiation', 'resume' => 'Résumé', 'prix' => 60000, 'duree_jours' => 2, 'duree_heures' => 12,
            'effectif_max' => 6, 'ordre' => 1, 'publie' => 1, 'programme' => "Jour 1\nJour 2",
            'sessions' => [['date_debut' => now()->addDays(15)->toDateString(), 'places' => 5, 'statut' => 'ouverte'], ['date_debut' => '', 'places' => '', 'statut' => 'ouverte']],
            'faqs' => [['question' => 'Q ?', 'reponse' => 'R.'], ['question' => '', 'reponse' => '']],
        ];
    }

    public function test_acces_refuse_aux_anonymes_et_aux_admins_sans_permission()
    {
        $this->get(route('admin.formations.index'))->assertRedirect();

        $this->actingAs($this->adminAvec(['product-list']));
        $this->getJson(route('admin.formations.index'))->assertForbidden();
        $this->postJson(route('admin.formations.store'), $this->donnees())->assertForbidden();
        $this->assertSame(0, Formation::count());
    }

    public function test_une_lecture_seule_ne_peut_pas_modifier()
    {
        $f = Formation::create(['titre' => 'X', 'niveau' => 'initiation']);
        $this->actingAs($this->adminAvec(['cms-list']));

        $this->get(route('admin.formations.index'))->assertOk();
        $this->putJson(route('admin.formations.update', $f), $this->donnees())->assertForbidden();
        $this->deleteJson(route('admin.formations.destroy', $f))->assertForbidden();
    }

    public function test_creation_avec_sessions_et_faq_et_ignore_les_lignes_vides()
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.formations.create'))->assertOk();
        $this->post(route('admin.formations.store'), $this->donnees())->assertRedirect();

        $f = Formation::firstWhere('titre', 'Formation admin test');
        $this->assertSame('formation-admin-test', $f->slug);
        $this->assertTrue($f->publie);
        $this->assertSame(1, $f->sessions()->count());
        $this->assertSame(1, $f->faqs()->count());
        $this->get(route('admin.formations.edit', $f))->assertOk()->assertSee('Formation admin test');
        $this->get(route('admin.formations.index'))->assertOk()->assertSee('Formation admin test');
    }

    public function test_validation_francaise_et_slug_unique()
    {
        $this->actingAs($this->admin());
        Formation::create(['titre' => 'Existante', 'slug' => 'existante', 'niveau' => 'initiation']);

        $this->post(route('admin.formations.store'), ['titre' => '', 'niveau' => 'expert'])->assertSessionHasErrors(['titre', 'niveau']);
        $this->post(route('admin.formations.store'), $this->donnees(['slug' => 'existante']))->assertSessionHasErrors('slug');
        $this->post(route('admin.formations.store'), $this->donnees(['prix' => -5]))->assertSessionHasErrors('prix');
    }

    public function test_modification_publication_ordre_duplication_et_suppression()
    {
        $this->actingAs($this->admin());
        $a = Formation::create(['titre' => 'A', 'niveau' => 'initiation', 'ordre' => 1, 'publie' => true]);
        $b = Formation::create(['titre' => 'B', 'niveau' => 'initiation', 'ordre' => 2, 'publie' => true]);

        $this->put(route('admin.formations.update', $a), $this->donnees(['titre' => 'A modifiée', 'publie' => 0]))->assertRedirect();
        $a->refresh();
        $this->assertSame('A modifiée', $a->titre);
        $this->assertFalse($a->publie);

        $this->post(route('admin.formations.toggle', $a));
        $this->assertTrue($a->fresh()->publie);

        $this->post(route('admin.formations.ordre', [$b, 'haut']));
        $this->assertSame([$b->id, $a->id], Formation::orderBy('ordre')->pluck('id')->all());

        $this->post(route('admin.formations.dupliquer', $a));
        $copie = Formation::where('titre', 'like', '%(copie)')->firstOrFail();
        $this->assertFalse($copie->publie);
        $this->assertNotSame($a->slug, $copie->slug);

        $this->delete(route('admin.formations.destroy', $copie));
        $this->assertNull(Formation::find($copie->id));
    }

    public function test_televersement_dimage_securise()
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.formations.store'), $this->donnees(['image' => UploadedFile::fake()->create('virus.php', 10, 'text/plain')]))
            ->assertSessionHasErrors('image');
        $this->post(route('admin.formations.store'), $this->donnees(['image' => UploadedFile::fake()->image('trop.jpg', 800, 600)->size(3000)]))
            ->assertSessionHasErrors('image');

        $this->post(route('admin.formations.store'), $this->donnees(['image' => UploadedFile::fake()->image('ok.png', 2000, 1000)]))->assertRedirect();
        $f = Formation::firstWhere('titre', 'Formation admin test');
        $chemin = public_path('uploaded_files/formations/' . $f->image);
        $this->assertFileExists($chemin);
        $this->assertStringEndsWith('.jpg', $f->image);
        $this->assertLessThanOrEqual(1280, getimagesize($chemin)[0]);

        $this->put(route('admin.formations.update', $f), $this->donnees(['supprimer_image' => 1]));
        $this->assertNull($f->fresh()->image);
        $this->assertFileDoesNotExist($chemin);
        File::delete($chemin);
    }
}
