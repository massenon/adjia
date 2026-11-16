<?php

namespace Database\Seeders;

use App\Models\Caisse\PointVente;
use App\Models\Stock\Emplacement;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions du module Caisse (attribuées au rôle « Super Admin ») et points de vente par défaut (Atelier, Boutique),
 * liés aux emplacements de stock du même nom s'ils existent. Idempotent : ne modifie rien de ce qui existe déjà.
 */
class CaissePermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'caisse-voir',
        'caisse-vendre',
        'caisse-remise',
        'caisse-retour',
        'caisse-cloturer',
        'caisse-rapports',
        'caisse-parametres',
    ];

    public const POINTS_VENTE = [
        'atelier' => ['Atelier', 'atelier'],
        'boutique' => ['Boutique', 'magasin'],
    ];

    public function run()
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        foreach (self::PERMISSIONS as $nom) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $nom, 'guard_name' => 'web']));
        }

        foreach (self::POINTS_VENTE as $code => [$nom, $emplacement]) {
            PointVente::firstOrCreate(['code' => $code], ['nom' => $nom, 'format_ticket' => '80', 'actif' => true, 'emplacement_id' => Emplacement::where('code', $emplacement)->value('id')]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
