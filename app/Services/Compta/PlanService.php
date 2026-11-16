<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;

/**
 * Évolutions du plan comptable : un sous-compte ne peut être créé que sous un compte existant (son code commence par celui
 * du compte parent) ; les comptes importés ne sont jamais supprimés, seulement désactivés.
 */
class PlanService
{
    public function __construct(private ComptaAudit $audit)
    {
    }

    public function creerSousCompte(string $codeParent, string $code, string $libelle, ?int $userId): Compte
    {
        $code = trim($code);
        $parent = Compte::where('code', trim($codeParent))->first();
        if ($parent === null) {
            throw new ComptaException('Le compte parent « ' . $codeParent . ' » n’existe pas dans le plan : un sous-compte se crée toujours sous un compte existant.');
        }
        if (! preg_match('/^[1-9]\d{2,9}$/', $code)) {
            throw new ComptaException('Le code doit comporter de 3 à 10 chiffres et ne pas commencer par 0.');
        }
        if (strlen($code) <= strlen($parent->code) || ! str_starts_with($code, $parent->code)) {
            throw new ComptaException('Le code du sous-compte doit commencer par celui du compte parent (' . $parent->code . ') et être plus long.');
        }
        if (Compte::where('code', $code)->exists()) {
            throw new ComptaException('Le compte ' . $code . ' existe déjà.');
        }
        // Le vrai parent est le plus long préfixe existant (le sous-compte peut se glisser sous un compte plus précis).
        $reel = $parent;
        for ($n = strlen($code) - 1; $n > strlen($parent->code); $n--) {
            if (($candidat = Compte::where('code', substr($code, 0, $n))->first()) !== null) {
                $reel = $candidat;
                break;
            }
        }

        $compte = Compte::create([
            'code' => $code, 'libelle' => mb_substr(trim($libelle), 0, 255), 'classe' => (int) $code[0], 'niveau' => $reel->niveau + 1, 'parent_id' => $reel->id,
            'type' => $reel->type, 'lettrable' => $reel->lettrable, 'imputable' => true, 'actif' => true, 'source' => 'utilisateur', 'created_by' => $userId,
        ]);
        $this->audit->noter('compte_cree', 'compte', $compte->id, $compte->intitule(), $userId);

        return $compte;
    }

    public function basculer(Compte $compte, ?int $userId): Compte
    {
        $compte->update(['actif' => ! $compte->actif]);
        $this->audit->noter($compte->actif ? 'compte_active' : 'compte_desactive', 'compte', $compte->id, $compte->code, $userId);

        return $compte;
    }
}
