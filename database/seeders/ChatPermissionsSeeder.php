<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Permissions de l'assistant de chat, attribuées au rôle « Super Admin ». Idempotent. */
class ChatPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'chat-list', 'chat-kb-create', 'chat-kb-edit', 'chat-kb-delete', 'chat-kb-import', 'chat-kb-export',
        'chat-conversation-edit', 'chat-conversation-delete', 'chat-settings',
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
