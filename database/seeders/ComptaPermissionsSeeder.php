<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Crée les permissions du module Comptabilité et les attribue au rôle « Super Admin ». Idempotent. */
class ComptaPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'compta-voir',
        'compta-saisir',
        'compta-valider',
        'compta-cloturer',
        'compta-parametrer',
        'compta-exporter',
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
