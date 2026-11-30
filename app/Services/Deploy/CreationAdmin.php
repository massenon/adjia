<?php

namespace App\Services\Deploy;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Création ou promotion d'un administrateur de rôle « Super Admin » (toutes les permissions existantes). Le mot de passe n'est jamais journalisé. */
class CreationAdmin
{
    public const ROLE = 'Super Admin';

    /** @return string[] erreurs de validation de l'adresse (vide si elle est valide) */
    public function erreursEmail(string $email): array
    {
        $v = Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:190']]);

        return $v->errors()->all();
    }

    public function utilisateur(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function creer(string $email, string $nom, string $motDePasse): User
    {
        return DB::transaction(function () use ($email, $nom, $motDePasse) {
            $user = new User(['name' => $nom, 'email' => $email]);
            $user->password = Hash::make($motDePasse);
            $user->is_admin = 1;
            $user->status = 1;
            $user->save();
            $this->donnerRole($user);
            Log::info('adjia.admin_cree', ['user_id' => $user->id]);

            return $user;
        });
    }

    /** Un compte existant devient administrateur ; son mot de passe actuel est conservé. */
    public function promouvoir(User $user): User
    {
        return DB::transaction(function () use ($user) {
            $user->is_admin = 1;
            $user->status = 1;
            $user->save();
            $this->donnerRole($user);
            Log::info('adjia.admin_promu', ['user_id' => $user->id]);

            return $user;
        });
    }

    private function donnerRole(User $user): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $role = Role::firstOrCreate(['name' => self::ROLE, 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::where('guard_name', 'web')->get());
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
