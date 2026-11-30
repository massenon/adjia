<?php

namespace Tests\Feature\Deploy;

use App\Models\User;
use App\Services\Deploy\PolitiqueMotDePasse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

class ComptesAdminTest extends DeployTestCase
{
    private const FORT = 'Verte-Prairie-2026!';

    public function test_creation_avec_saisie_masquee_attribue_le_role_et_toutes_les_permissions()
    {
        Permission::firstOrCreate(['name' => 'permission-test-ci', 'guard_name' => 'web']);

        $this->artisan('adjia:creer-admin', ['email' => 'nouveau@exemple.test', '--nom' => 'Nouvel Admin'])
            ->expectsQuestion('Mot de passe (saisie masquée)', self::FORT)
            ->expectsQuestion('Confirmer le mot de passe', self::FORT)
            ->assertExitCode(0);

        $user = User::where('email', 'nouveau@exemple.test')->firstOrFail();
        $this->assertSame(1, (int) $user->is_admin);
        $this->assertTrue($user->hasRole('Super Admin'));
        $this->assertTrue($user->can('permission-test-ci'));
        $this->assertTrue(Hash::check(self::FORT, $user->password));
    }

    public function test_mot_de_passe_faible_refuse_et_aucun_compte_cree()
    {
        $this->artisan('adjia:creer-admin', ['email' => 'faible@exemple.test'])
            ->expectsQuestion('Mot de passe (saisie masquée)', 'password')
            ->assertExitCode(1);

        $this->assertNull(User::where('email', 'faible@exemple.test')->first());
    }

    public function test_deux_saisies_differentes_sont_refusees()
    {
        $this->artisan('adjia:creer-admin', ['email' => 'diff@exemple.test'])
            ->expectsQuestion('Mot de passe (saisie masquée)', self::FORT)
            ->expectsQuestion('Confirmer le mot de passe', self::FORT . 'x')
            ->assertExitCode(1);

        $this->assertNull(User::where('email', 'diff@exemple.test')->first());
    }

    public function test_politique_regles_et_generation()
    {
        $p = new PolitiqueMotDePasse();

        $this->assertSame([], $p->erreurs(self::FORT));
        $this->assertNotSame([], $p->erreurs('Court1!'));
        $this->assertNotSame([], $p->erreurs('sansmajuscule-2026!'));
        $this->assertNotSame([], $p->erreurs('SansChiffre-Ici!!!'));
        $this->assertNotSame([], $p->erreurs('SansSymbole2026Ab'));
        for ($i = 0; $i < 20; $i++) {
            $this->assertSame([], $p->erreurs($p->generer()));
        }
    }

    public function test_adresse_invalide_ou_dupliquee_refusee()
    {
        $this->assertSame(1, Artisan::call('adjia:creer-admin', ['email' => 'pas-une-adresse', '--generer' => true]));
        $this->assertStringContainsString('Adresse e-mail invalide', Artisan::output());

        User::unguarded(fn () => User::create(['name' => 'Existant', 'email' => 'existant@exemple.test', 'password' => Hash::make(self::FORT), 'is_admin' => 0, 'status' => 1]));
        $this->assertSame(1, Artisan::call('adjia:creer-admin', ['email' => 'existant@exemple.test', '--generer' => true]));
        $this->assertStringContainsString('Un compte existe déjà', Artisan::output());
        $this->assertSame(0, (int) User::where('email', 'existant@exemple.test')->value('is_admin'));
    }

    public function test_promotion_conserve_le_mot_de_passe()
    {
        $u = User::unguarded(fn () => User::create(['name' => 'Cliente', 'email' => 'cliente@exemple.test', 'password' => Hash::make(self::FORT), 'is_admin' => 0, 'status' => 1]));

        $this->artisan('adjia:creer-admin', ['email' => 'cliente@exemple.test', '--promouvoir' => true])->assertExitCode(0);

        $u->refresh();
        $this->assertSame(1, (int) $u->is_admin);
        $this->assertTrue($u->hasRole('Super Admin'));
        $this->assertTrue(Hash::check(self::FORT, $u->password));
    }

    public function test_generation_affiche_le_mot_de_passe_une_fois_sans_le_journaliser()
    {
        $code = Artisan::call('adjia:creer-admin', ['email' => 'genere@exemple.test', '--generer' => true]);
        $sortie = Artisan::output();

        $this->assertSame(0, $code);
        $this->assertStringContainsString('UNE SEULE fois', $sortie);
        $this->assertStringContainsString('Le changer', $sortie);
        $user = User::where('email', 'genere@exemple.test')->firstOrFail();
        preg_match('/^\s{2}(\S+)\s*$/m', $sortie, $m);
        $this->assertTrue(Hash::check($m[1], $user->password));
        $this->assertSame(1, substr_count($sortie, $m[1]));
        $this->assertStringNotContainsString('genere@exemple.test', $sortie);
    }

    public function test_non_interactif_sans_generer_est_refuse()
    {
        $code = Artisan::call('adjia:creer-admin', ['email' => 'ni@exemple.test', '--no-interaction' => true]);
        $this->assertNull(User::where('email', 'ni@exemple.test')->first());
        $this->assertSame(1, $code);
        $this->assertStringContainsString('--generer', Artisan::output());
    }

    public function test_aucune_option_ne_prend_le_mot_de_passe_en_argument()
    {
        $definition = Artisan::all()['adjia:creer-admin']->getDefinition();
        foreach (array_merge(array_keys($definition->getOptions()), array_keys($definition->getArguments())) as $nom) {
            $this->assertStringNotContainsString('pass', strtolower($nom));
            $this->assertStringNotContainsString('mot', strtolower($nom));
        }
    }
}
