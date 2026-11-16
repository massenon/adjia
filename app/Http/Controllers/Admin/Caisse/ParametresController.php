<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caisse\ParametresRequest;
use App\Http\Requests\Caisse\PinRequest;
use App\Models\Caisse\PointVente;
use App\Models\Stock\Emplacement;
use App\Services\Caisse\Audit;
use App\Services\Caisse\CaisseSettings;
use App\Services\Caisse\PinService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Réglages de la caisse (points de vente, format de ticket, plafonds de remise, textes) et code PIN personnel du caissier. */
class ParametresController extends Controller
{
    public function edit(CaisseSettings $reglages)
    {
        return view('admin.pages.caisse.parametres', [
            'title' => 'Paramètres de la caisse',
            'valeurs' => $reglages->tous(),
            'pointsVente' => PointVente::orderBy('id')->get(),
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'formats' => PointVente::FORMATS,
        ]);
    }

    public function update(ParametresRequest $request, CaisseSettings $reglages, Audit $audit)
    {
        DB::transaction(function () use ($request, $reglages) {
            $reglages->enregistrer($request->reglages());
            foreach ($request->validated()['points_vente'] as $id => $p) {
                PointVente::whereKey((int) $id)->update([
                    'nom' => $p['nom'], 'format_ticket' => $p['format_ticket'], 'emplacement_id' => $p['emplacement_id'] ?? null, 'actif' => ! empty($p['actif']),
                ]);
            }
        });
        $audit->noter('parametres', null, null, 'Plafonds ' . $request->input('remise_ligne_max_pct') . ' % / ' . $request->input('remise_globale_max_pct') . ' %', $request->user()->id);

        return redirect()->route('admin.caisse.parametres.edit')->with('success', 'Paramètres de la caisse enregistrés.');
    }

    /** Définit le code PIN du caissier connecté ; le mot de passe du compte est exigé. */
    public function definirPin(PinRequest $request, PinService $pins)
    {
        if (! Hash::check((string) $request->input('mot_de_passe'), $request->user()->password)) {
            throw ValidationException::withMessages(['mot_de_passe' => 'Mot de passe incorrect.']);
        }
        $pins->definir($request->user(), (string) $request->input('pin'));

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'Code PIN enregistré.');
    }
}
