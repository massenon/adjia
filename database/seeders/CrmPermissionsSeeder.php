<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée les permissions du module CRM et les attribue au rôle « Super Admin ». Idempotent.
 */
class CrmPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'crm-dashboard',
        'crm-client-list', 'crm-client-create', 'crm-client-edit', 'crm-client-delete',
        'crm-client-export', 'crm-client-import',
        'crm-opportunite-list', 'crm-opportunite-create', 'crm-opportunite-edit', 'crm-opportunite-delete',
        'crm-relance-list', 'crm-relance-create', 'crm-relance-edit', 'crm-relance-delete',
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
