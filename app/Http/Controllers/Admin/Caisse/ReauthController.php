<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Ré-authentification de l'écran de caisse quand la session Laravel a expiré : le caissier se reconnecte SANS quitter l'écran,
 * donc sans perdre la file des ventes en attente. L'appelant compare l'identifiant renvoyé à celui de la file.
 */
class ReauthController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']], ['required' => 'Ce champ est obligatoire.', 'email' => 'Adresse e-mail invalide.']);
        $user = User::where('email', $v['email'])->where('is_admin', 1)->first();

        if ($user === null || ! Hash::check($v['password'], $user->password) || $user->status == INACTIVE || ! $user->can('caisse-vendre')) {
            return response()->json(['message' => 'Identifiants incorrects ou accès à la caisse refusé.'], 422);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['utilisateur' => ['id' => $user->id, 'nom' => $user->name], 'jeton' => csrf_token()])->header('Cache-Control', 'no-store');
    }
}
