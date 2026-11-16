@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-rapprochement'])
@section('title', $title)
@php use App\Support\Facturation\Money; $valide = $r->estValide(); @endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'rapprochements'])

    <section aria-labelledby="sit-titre">
        <h2 id="sit-titre" class="adm-sr-only">Situation du rapprochement</h2>
        <div class="adm-kpis">
            <div class="adm-card adm-kpi"><span class="adm-kpi__label">Solde du relevé</span><span class="adm-kpi__value">{{ Money::fcfa($situation['solde_releve']) }}</span><span class="adm-kpi__hint">Au {{ $r->date_releve->format('d/m/Y') }}</span></div>
            <div class="adm-card adm-kpi"><span class="adm-kpi__label">Solde comptable</span><span class="adm-kpi__value">{{ Money::fcfa($situation['solde_comptable']) }}</span><span class="adm-kpi__hint">Compte {{ $r->compte->code }}, écritures validées</span></div>
            <div class="adm-card adm-kpi"><span class="adm-kpi__label">Lignes pointées</span><span class="adm-kpi__value">{{ Money::fcfa($situation['pointees']) }}</span><span class="adm-kpi__hint">Non pointées : {{ Money::fcfa($situation['non_pointees']) }}</span></div>
            <div class="adm-card adm-kpi {{ $situation['ecart'] !== 0 ? 'adm-kpi--alert' : '' }}"><span class="adm-kpi__label">Écart</span><span class="adm-kpi__value">{{ Money::fcfa($situation['ecart']) }}</span><span class="adm-kpi__hint">{{ $situation['ecart'] === 0 ? 'Rapprochement équilibré' : 'Relevé − lignes pointées' }}</span></div>
        </div>
    </section>

    @unless ($valide)
        <div class="cpt-actions mb-3">
            @can('compta-saisir')
                <form method="post" action="{{ route('admin.compta.rapprochements.auto', $r) }}">@csrf<button class="tf-btn btn-stroke btn-sm">Rapprocher automatiquement (même montant)</button></form>
            @endcan
            @can('compta-valider')
                <form method="post" action="{{ route('admin.compta.rapprochements.valider', $r) }}" data-confirmer="Le rapprochement sera figé." data-confirmer-titre="Valider le rapprochement ?" data-confirmer-bouton="Valider">@csrf<button class="tf-btn btn-primary btn-sm" @disabled($situation['ecart'] !== 0)>Valider (écart nul)</button></form>
            @endcan
        </div>
    @endunless

    <div class="adm-grid">
        <section class="adm-card adm-col-6" aria-labelledby="rel-titre">
            <h2 class="adm-card__title" id="rel-titre">Relevé importé ({{ $releves->count() }})</h2>
            @if (! $valide)
                @can('compta-saisir')
                    <form method="post" action="{{ route('admin.compta.rapprochements.import', $r) }}" enctype="multipart/form-data" class="mb-3">
                        @csrf
                        <div class="tf-field"><label for="releve">Fichier CSV du relevé</label><input id="releve" type="file" name="releve" accept=".csv,.txt" required>
                            <span class="tf-hint">Colonnes : Date;Libellé;Débit;Crédit;Référence. <a href="{{ route('admin.compta.rapprochements.modele') }}">Télécharger le modèle</a>.</span></div>
                        <button class="tf-btn btn-stroke btn-sm">Importer</button>
                    </form>
                @endcan
            @endif
            @if ($releves->isNotEmpty())
                <div class="table-responsive">
                    <table class="table align-middle cpt-table"><caption class="adm-sr-only">Lignes du relevé</caption>
                        <thead><tr><th scope="col">Date</th><th scope="col">Libellé</th><th scope="col" class="cpt-num">Montant</th><th scope="col">Rapproché</th></tr></thead>
                        <tbody>@foreach ($releves as $l)<tr><td>{{ $l->date_operation->format('d/m/Y') }}</td><td>{{ $l->libelle }}@if ($l->reference)<div class="small text-muted">{{ $l->reference }}</div>@endif</td><td class="cpt-num {{ $l->montant < 0 ? 'cpt-negatif' : '' }}">{{ Money::nombre($l->montant) }}</td><td>{!! $l->ligne_id ? '<span class="adm-badge adm-badge--success">Oui</span>' : '<span class="adm-badge adm-badge--muted">Non</span>' !!}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            @else
                <p class="cpt-vide">Aucun relevé importé : vous pouvez aussi pointer directement les écritures.</p>
            @endif
        </section>

        <section class="adm-card adm-col-6" aria-labelledby="com-titre">
            <h2 class="adm-card__title" id="com-titre">Écritures à pointer ({{ $situation['lignes_non_pointees']->count() }})</h2>
            @can('compta-saisir')<form method="post" action="{{ route('admin.compta.rapprochements.pointer', $r) }}" id="form-pointer">@csrf</form>@endcan
            @if ($situation['lignes_non_pointees']->isNotEmpty())
                <div class="table-responsive">
                    <table class="table align-middle cpt-table"><caption class="adm-sr-only">Lignes comptables non pointées</caption>
                        <thead><tr><th scope="col"><input type="checkbox" data-tout-cocher=".case-pointage" aria-label="Tout cocher"></th><th scope="col">Date</th><th scope="col">Libellé</th><th scope="col" class="cpt-num">Entrée</th><th scope="col" class="cpt-num">Sortie</th></tr></thead>
                        <tbody>@foreach ($situation['lignes_non_pointees'] as $l)<tr>
                            <td>@unless ($valide)<input type="checkbox" class="case-pointage" name="lignes[]" value="{{ $l->id }}" form="form-pointer" data-debit="{{ $l->debit }}" data-credit="{{ $l->credit }}" aria-label="Pointer {{ $l->ecriture_libelle }}">@endunless</td>
                            <td>{{ \Carbon\Carbon::parse($l->date_ecriture)->format('d/m/Y') }}</td><td>{{ $l->ecriture_libelle }}<div class="small text-muted">{{ $l->numero }}</div></td>
                            <td class="cpt-num">{{ $l->debit ? Money::nombre($l->debit) : '' }}</td><td class="cpt-num">{{ $l->credit ? Money::nombre($l->credit) : '' }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
                @unless ($valide)
                    @can('compta-saisir')
                        <div class="cpt-selection" data-selection=".case-pointage" data-etat="ko" role="status" aria-live="polite">
                            <span>Sélection : <strong data-somme-nombre>0</strong> ligne(s)</span>
                            <span>Entrées : <strong data-somme-debit>0</strong> FCFA</span><span>Sorties : <strong data-somme-credit>0</strong> FCFA</span>
                            <button type="submit" form="form-pointer" class="tf-btn btn-primary btn-sm" data-bouton-equilibre disabled>Pointer la sélection</button>
                        </div>
                    @endcan
                @endunless
            @else
                <p class="cpt-vide">Toutes les écritures du compte antérieures au relevé sont pointées.</p>
            @endif
        </section>

        <section class="adm-card adm-col-12" aria-labelledby="poi-titre">
            <h2 class="adm-card__title" id="poi-titre">Écritures pointées ({{ $pointees->count() }})</h2>
            @if ($pointees->isNotEmpty())
                @unless ($valide)@can('compta-saisir')<form method="post" action="{{ route('admin.compta.rapprochements.depointer', $r) }}" id="form-depointer">@csrf</form>@endcan @endunless
                <div class="table-responsive">
                    <table class="table align-middle cpt-table"><caption class="adm-sr-only">Lignes pointées</caption>
                        <thead><tr><th scope="col"><span class="adm-sr-only">Sélection</span></th><th scope="col">Date</th><th scope="col">N°</th><th scope="col">Libellé</th><th scope="col" class="cpt-num">Entrée</th><th scope="col" class="cpt-num">Sortie</th></tr></thead>
                        <tbody>@foreach ($pointees as $l)<tr><td>@unless ($valide)<input type="checkbox" name="lignes[]" value="{{ $l->id }}" form="form-depointer" aria-label="Dépointer {{ $l->ecriture_libelle }}">@endunless</td><td>{{ \Carbon\Carbon::parse($l->date_ecriture)->format('d/m/Y') }}</td><td>{{ $l->numero }}</td><td>{{ $l->ecriture_libelle }}</td><td class="cpt-num">{{ $l->debit ? Money::nombre($l->debit) : '' }}</td><td class="cpt-num">{{ $l->credit ? Money::nombre($l->credit) : '' }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
                @unless ($valide)@can('compta-saisir')<button type="submit" form="form-depointer" class="tf-btn btn-stroke btn-sm mt-2">Dépointer la sélection</button>@endcan @endunless
            @else
                <p class="cpt-vide">Aucune ligne pointée pour le moment.</p>
            @endif
        </section>
    </div>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
@endpush
