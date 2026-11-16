<?php

namespace App\Http\Controllers\Admin\Facturation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturation\ParametresRequest;
use App\Services\Facturation\Parametres;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ParametresController extends Controller
{
    private const DOSSIER_LOGO = 'uploaded_files/facturation';

    public function edit(Parametres $parametres)
    {
        return view('admin.pages.facturation.parametres', [
            'title' => 'Paramètres de facturation',
            'p' => $parametres->tous(),
            'logo' => $parametres->get('logo') !== '' ? asset(self::DOSSIER_LOGO . '/' . basename($parametres->get('logo'))) : null,
        ]);
    }

    public function update(ParametresRequest $request, Parametres $parametres)
    {
        $valeurs = collect($request->validated())->except(['logo', 'supprimer_logo'])->map(fn ($v) => (string) ($v ?? ''))->all();
        $valeurs['tva_taux'] = str_replace(',', '.', $valeurs['tva_taux']);

        if ($request->boolean('supprimer_logo') || $request->hasFile('logo')) {
            $this->supprimerLogo($parametres->get('logo'));
            $valeurs['logo'] = '';
        }
        if ($request->hasFile('logo')) {
            $fichier = $request->file('logo');
            $nom = Str::random(24) . '.' . ($fichier->guessExtension() === 'png' ? 'png' : 'jpg');
            File::ensureDirectoryExists(public_path(self::DOSSIER_LOGO));
            $fichier->move(public_path(self::DOSSIER_LOGO), $nom);
            $valeurs['logo'] = $nom;
        }

        $parametres->enregistrer($valeurs);

        return redirect()->route('admin.facturation.parametres.edit')->with('success', 'Paramètres enregistrés. Ils s’appliquent aux prochains documents émis ; les documents déjà émis ne changent pas.');
    }

    private function supprimerLogo(string $logo): void
    {
        if ($logo !== '') {
            File::delete(public_path(self::DOSSIER_LOGO . '/' . basename($logo)));
        }
    }
}
