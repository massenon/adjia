<?php

namespace Tests\Feature\Crm;

use App\Models\Crm\Client;
use App\Models\User;
use ArrayObject;
use Database\Seeders\CrmPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

abstract class CrmTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Garde-fou : RefreshDatabase vide la base, on refuse de tourner ailleurs que sur une base de test.
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName(), 'Les tests CRM doivent utiliser une base *_test.');

        // Les vues admin lisent des réglages du site (non installés en test) : on fournit des valeurs vides.
        View::share('allsettings', new class extends ArrayObject {
            public function offsetExists($key): bool
            {
                return true;
            }

            public function offsetGet($key): mixed
            {
                return '';
            }
        });
    }

    /** Administrateur disposant de toutes les permissions CRM (rôle « Super Admin »). */
    protected function superAdmin(): User
    {
        $this->seed(CrmPermissionsSeeder::class);
        $admin = $this->creerUtilisateur(1);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    /** Administrateur limité à certaines permissions. */
    protected function adminAvec(array $permissions): User
    {
        $admin = $this->creerUtilisateur(1);
        foreach ($permissions as $nom) {
            Permission::firstOrCreate(['name' => $nom, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    protected function creerUtilisateur(int $estAdmin): User
    {
        static $n = 0;
        $n++;

        return User::forceCreate([
            'name' => "Utilisateur $n",
            'email' => "utilisateur$n@exemple.test",
            'password' => Hash::make('secret-test'),
            'is_admin' => $estAdmin,
        ]);
    }

    /** Capture les données passées à une vue (le middleware cookie-consent empêche d'utiliser viewData). */
    protected function capturerVue(string $vue): ArrayObject
    {
        $capture = new ArrayObject();
        View::composer($vue, function ($view) use ($capture) {
            foreach ($view->getData() as $cle => $valeur) {
                $capture[$cle] = $valeur;
            }
        });

        return $capture;
    }

    protected function donneesClient(array $surcharge = []): array
    {
        return array_merge([
            'nom' => 'Awa Test',
            'telephone' => '+229 01 00 00 00 01',
            'email' => 'awa@exemple.test',
            'source' => 'site',
            'statut' => 'prospect',
        ], $surcharge);
    }

    protected function client(array $attributs = []): Client
    {
        return Client::factory()->create($attributs);
    }
}
