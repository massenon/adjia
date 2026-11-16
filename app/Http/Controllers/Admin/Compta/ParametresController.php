<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compta\ParametresRequest;
use App\Models\Compta\Compte;
use App\Models\Compta\Journal;
use App\Services\Compta\AccountMapping;
use App\Services\Compta\ComptaAudit;
use App\Services\Compta\ComptaSettings;

class ParametresController extends Controller
{
    public function edit(AccountMapping $mapping, ComptaSettings $reglages)
    {
        $codes = array_filter($mapping->tous());

        return view('admin.pages.compta.parametres', [
            'title' => 'Paramètres de la comptabilité',
            'definition' => AccountMapping::DEFINITION, 'valeurs' => $mapping->tous(),
            'existants' => Compte::whereIn('code', $codes)->pluck('libelle', 'code'),
            'journaux' => Journal::orderBy('code')->get(), 'longueur' => $reglages->longueurSequence(),
        ]);
    }

    public function update(ParametresRequest $request, AccountMapping $mapping, ComptaSettings $reglages, ComptaAudit $audit)
    {
        $mapping->enregistrer($request->mapping());
        $d = $request->validated();
        $reglages->enregistrer(['longueur_sequence' => (string) $d['longueur_sequence']]);
        foreach ($d['journaux'] ?? [] as $id => $j) {
            Journal::whereKey($id)->update(['libelle' => $j['libelle'], 'actif' => (bool) ($j['actif'] ?? false)]);
        }
        $nouveau = $d['nouveau_journal'] ?? [];
        if (! empty($nouveau['code'])) {
            Journal::create(['code' => $nouveau['code'], 'libelle' => $nouveau['libelle'], 'type' => $nouveau['type'], 'actif' => true]);
        }
        $audit->noter('parametres', null, null, 'Correspondances de comptes, journaux et formats', $request->user()->id);

        return redirect()->route('admin.compta.parametres.edit')->with('success', 'Paramètres enregistrés. Les écritures déjà générées ne changent pas ; les prochaines utiliseront ces comptes.');
    }
}
