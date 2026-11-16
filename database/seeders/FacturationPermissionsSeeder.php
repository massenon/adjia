<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée les permissions du module Facturation et les attribue au rôle « Super Admin ». Idempotent.
 */
class FacturationPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'facturation-dashboard',
        'facturation-list',
        'facturation-create',
        'facturation-edit',
        'facturation-delete',
        'facturation-issue',
        'facturation-payment',
        'facturation-avoir',
        'facturation-export',
        'facturation-settings',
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
