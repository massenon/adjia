<?php

namespace App\Services\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\Caisse\Caissier;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Code PIN du caissier : verrouille l'écran de caisse entre deux clients. Haché en base, jamais renvoyé ;
 * 5 essais erronés bloquent la vérification pendant 5 minutes. Ce n'est pas un second mot de passe : la session reste la référence.
 */
class PinService
{
    public const ESSAIS_MAX = 5;
    public const BLOCAGE_MINUTES = 5;

    public function __construct(private Audit $audit)
    {
    }

    public function possede(User $user): bool
    {
        return Caissier::where('user_id', $user->id)->exists();
    }

    public function definir(User $user, string $pin): void
    {
        if (! preg_match('/^\d{4,6}$/', $pin)) {
            throw new CaisseException('Le code PIN comporte 4 à 6 chiffres.');
        }
        Caissier::updateOrCreate(['user_id' => $user->id], ['pin_hash' => Hash::make($pin), 'essais' => 0, 'verrouille_jusqu' => null]);
        $this->audit->noter('pin_defini', 'user', $user->id, null, $user->id);
    }

    /** @throws CaisseException si le PIN est absent, bloqué ou erroné */
    public function verifier(User $user, string $pin): void
    {
        $caissier = Caissier::where('user_id', $user->id)->first();
        if ($caissier === null) {
            throw new CaisseException('Aucun code PIN défini : créez-le dans Caisse > Paramètres.');
        }
        if ($caissier->verrouille_jusqu && $caissier->verrouille_jusqu->isFuture()) {
            throw new CaisseException('Trop d’essais : réessayez dans ' . max(1, (int) ceil(now()->diffInSeconds($caissier->verrouille_jusqu) / 60)) . ' minute(s).');
        }
        if (! Hash::check($pin, $caissier->pin_hash)) {
            $essais = $caissier->essais + 1;
            $blocage = $essais >= self::ESSAIS_MAX;
            $caissier->forceFill(['essais' => $blocage ? 0 : $essais, 'verrouille_jusqu' => $blocage ? now()->addMinutes(self::BLOCAGE_MINUTES) : null])->save();
            if ($blocage) {
                $this->audit->noter('pin_bloque', 'user', $user->id, null, $user->id);
            }
            throw new CaisseException($blocage ? 'Trop d’essais : code bloqué ' . self::BLOCAGE_MINUTES . ' minutes.' : 'Code PIN incorrect.');
        }
        if ($caissier->essais > 0 || $caissier->verrouille_jusqu) {
            $caissier->forceFill(['essais' => 0, 'verrouille_jusqu' => null])->save();
        }
    }
}
