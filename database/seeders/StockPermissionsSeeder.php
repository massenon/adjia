<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée les permissions des modules Stock (stock-*) et Achats (achats-*) et les attribue au rôle « Super Admin ». Idempotent.
 */
class StockPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'stock-dashboard', 'stock-list', 'stock-create', 'stock-edit', 'stock-delete', 'stock-movement',
        'stock-inventory', 'stock-bom', 'stock-manufacturing', 'stock-import', 'stock-export', 'stock-settings',
        'achats-list', 'achats-create', 'achats-edit', 'achats-delete', 'achats-send', 'achats-receive', 'achats-reorder',
    ];

    public function run()
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        foreach (self::PERMISSIONS as $nom) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $nom, 'guard_name' => 'web']));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
