<?php

namespace Tests\Feature\Deploy;

use App\Models\User;
use App\Services\Deploy\ComptesDemo;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ComptesDemoTest extends DeployTestCase
{
    private function utilisateur(string $email, string $nom, int $admin = 0, int $status = 1): User
    {
        $u = new User(['name' => $nom, 'email' => $email]);
        $u->password = Hash::make('Facteur-Test-2026!');
        $u->is_admin = $admin;
        $u->status = $status;
        $u->save();

        return $u;
    }

    /** Un seul vrai administrateur (hors démonstration) : les autres administrateurs actifs sont neutralisés dans la transaction du test. */
    private function etatInitial(): array
    {
        DB::table('users')->update(['status' => 0]);
        $vrai = $this->utilisateur('responsable@exemple.test', 'Responsable', 1);
        $demo = $this->utilisateur('user1@gmail.com', 'William Smith');

        return [$vrai, $demo];
    }

    public function test_detection_par_adresse_et_par_nom()
    {
        $a = $this->utilisateur('user3@gmail.com', 'Quelqu un');
        $b = $this->utilisateur('client@exemple.test', 'Roger Rover');
        $c = $this->utilisateur('client2@exemple.test', 'Cliente Reelle');

        $ids = array_column((new ComptesDemo())->lister(), 'id');

        $this->assertContains($a->id, $ids);
        $this->assertContains($b->id, $ids);
        $this->assertNotContains($c->id, $ids);
    }

    public function test_la_liste_ne_montre_ni_adresse_ni_mot_de_passe()
    {
        [, $demo] = $this->etatInitial();

        Artisan::call('adjia:comptes-demo');
        $sortie = Artisan::output();

        $this->assertStringContainsString('supprimable', $sortie);
        $this->assertStringNotContainsString('@', $sortie);
        $this->assertStringNotContainsString('William', $sortie);
        $this->assertStringNotContainsString((string) $demo->password, $sortie);
    }

    public function test_suppression_avec_donnees_liees_et_compteurs()
    {
        [$vrai, $demo] = $this->etatInitial();
        DB::table('model_has_roles')->insert(['role_id' => DB::table('roles')->insertGetId(['name' => 'RoleDemoTest', 'guard_name' => 'web']), 'model_type' => User::class, 'model_id' => $demo->id]);

        $code = Artisan::call('adjia:supprimer-comptes-demo', ['--confirmer' => true]);
        $sortie = Artisan::output();

        $this->assertSame(0, $code);
        $this->assertNull(User::find($demo->id));
        $this->assertNotNull(User::find($vrai->id));
        $this->assertSame(0, DB::table('model_has_roles')->where('model_id', $demo->id)->where('model_type', User::class)->count());
        $this->assertStringContainsString('Supprimé : 1 utilisateur(s)', $sortie);
        $this->assertStringNotContainsString('@', $sortie);
    }

    public function test_dry_run_ne_modifie_rien()
    {
        [, $demo] = $this->etatInitial();

        $code = Artisan::call('adjia:supprimer-comptes-demo', ['--dry-run' => true]);

        $this->assertSame(0, $code);
        $this->assertNotNull(User::find($demo->id));
        $this->assertStringContainsString('Simulation', Artisan::output());
    }

    public function test_sans_confirmation_rien_n_est_supprime()
    {
        [, $demo] = $this->etatInitial();

        $code = Artisan::call('adjia:supprimer-comptes-demo', ['--no-interaction' => true]);

        $this->assertSame(1, $code);
        $this->assertNotNull(User::find($demo->id));
    }

    public function test_refus_de_supprimer_le_dernier_administrateur_actif()
    {
        DB::table('users')->update(['status' => 0]);
        $demoAdmin = $this->utilisateur('superadmin@gmail.com', 'Super Admin', 1);

        $code = Artisan::call('adjia:supprimer-comptes-demo', ['--confirmer' => true]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('dernier administrateur', Artisan::output());
        $this->assertNotNull(User::find($demoAdmin->id));
        $this->expectException(\RuntimeException::class);
        (new ComptesDemo())->supprimer();
    }

    public function test_un_utilisateur_avec_commande_est_protege_et_liste_avec_son_motif()
    {
        [, $demo] = $this->etatInitial();
        $protege = $this->utilisateur('user2@gmail.com', 'Roger Rover');
        DB::table('orders')->insert(['User_Id' => $protege->id, 'created_at' => now(), 'updated_at' => now()]);

        $plan = (new ComptesDemo())->analyser();
        Artisan::call('adjia:supprimer-comptes-demo', ['--confirmer' => true]);
        $sortie = Artisan::output();

        $this->assertSame([$protege->id], array_column($plan['ignores'], 'id'));
        $this->assertSame(['commandes'], $plan['ignores'][0]['motifs']);
        $this->assertNotNull(User::find($protege->id));
        $this->assertNull(User::find($demo->id));
        $this->assertStringContainsString('ignoré', $sortie);
        $this->assertStringContainsString('commandes', $sortie);
    }
}
