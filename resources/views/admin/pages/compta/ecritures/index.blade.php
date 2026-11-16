@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-ecritures'])
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    $f = $filtres;
@endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'ecritures'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <ul class="cpt-tabs mb-0" aria-label="Filtrer par statut">
                <li><a href="{{ route('admin.compta.ecritures.index', array_diff_key($f, ['statut' => 1])) }}" @if (empty($f['statut'])) aria-current="page" @endif>Toutes</a></li>
                <li><a href="{{ route('admin.compta.ecritures.index', ['statut' => 'brouillon'] + $f) }}" @if (($f['statut'] ?? null) === 'brouillon') aria-current="page" @endif>Brouillons</a></li>
                <li><a href="{{ route('admin.compta.ecritures.index', ['statut' => 'validee'] + $f) }}" @if (($f['statut'] ?? null) === 'validee') aria-current="page" @endif>Validées</a></li>
            </ul>
            @can('compta-saisir')
                <a class="tf-btn btn-primary btn-sm" href="{{ route('admin.compta.ecritures.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Nouvelle écriture</a>
            @endcan
        </div>

        <form method="get" class="cpt-filtres" role="search" aria-label="Filtrer les écritures">
            @if (! empty($f['statut']))<input type="hidden" name="statut" value="{{ $f['statut'] }}">@endif
            <div class="tf-field grow"><label for="f-q">Recherche</label><input id="f-q" type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Numéro, pièce, libellé"></div>
            <div class="tf-field"><label for="f-journal">Journal</label>
                <select id="f-journal" name="journal_id"><option value="">Tous</option>@foreach ($journaux as $j)<option value="{{ $j->id }}" {{ (string) ($f['journal_id'] ?? '') === (string) $j->id ? 'selected' : '' }}>{{ $j->code }} - {{ $j->libelle }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-exercice">Exercice</label>
                <select id="f-exercice" name="exercice_id" data-auto-submit><option value="">Tous</option>@foreach ($exercices as $x)<option value="{{ $x->id }}" {{ (string) ($f['exercice_id'] ?? '') === (string) $x->id ? 'selected' : '' }}>{{ $x->libelle }}</option>@endforeach</select></div>
            @if ($periodes->isNotEmpty())
                <div class="tf-field"><label for="f-periode">Période</label>
                    <select id="f-periode" name="periode_id"><option value="">Toutes</option>@foreach ($periodes as $p)<option value="{{ $p->id }}" {{ (string) ($f['periode_id'] ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->libelle }}</option>@endforeach</select></div>
            @endif
            <div class="tf-field"><label for="f-compte">Compte (préfixe)</label><input id="f-compte" name="compte" inputmode="numeric" value="{{ $f['compte'] ?? '' }}" placeholder="Ex. 411" style="max-width:120px"></div>
            <div class="tf-field"><label for="f-du">Du</label><input id="f-du" type="date" name="du" value="{{ $f['du'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-au">au</label><input id="f-au" type="date" name="au" value="{{ $f['au'] ?? '' }}"></div>
            <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            @if ($f)<a class="tf-btn btn-stroke" href="{{ route('admin.compta.ecritures.index') }}">Réinitialiser</a>@endif
        </form>

        <p class="cpt-resume" aria-live="polite">
            <span>{{ $totaux->n }} {{ $totaux->n > 1 ? 'écritures' : 'écriture' }}</span>
            <span>Montant cumulé : <strong>{{ Money::fcfa($totaux->montant) }}</strong></span>
            @if ((int) $totaux->brouillons > 0)<span>{{ (int) $totaux->brouillons }} brouillon(s) à traiter</span>@endif
        </p>

        @can('compta-valider')
            <form method="post" action="{{ route('admin.compta.ecritures.valider_masse') }}" id="form-masse" data-confirmer="Les brouillons cochés seront validés : numéro définitif, plus de modification possible (correction par extourne)." data-confirmer-titre="Valider les écritures cochées ?" data-confirmer-bouton="Valider">@csrf</form>
        @endcan

        <div class="table-responsive">
            <table class="table table-hover align-middle cpt-table">
                <caption class="adm-sr-only">Liste des écritures</caption>
                <thead>
                    <tr>
                        @can('compta-valider')<th scope="col"><input type="checkbox" data-tout-cocher=".case-brouillon" aria-label="Cocher tous les brouillons de la page"></th>@endcan
                        <th scope="col">Date</th><th scope="col">N°</th><th scope="col" class="d-none d-md-table-cell">Pièce</th><th scope="col">Libellé</th>
                        <th scope="col" class="cpt-num">Montant</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ecritures as $e)
                        <tr>
                            @can('compta-valider')
                                <td>@if ($e->estBrouillon())<input type="checkbox" class="case-brouillon" name="ids[]" value="{{ $e->id }}" form="form-masse" aria-label="Cocher le brouillon {{ $e->libelle }}">@endif</td>
                            @endcan
                            <td>{{ $e->date_ecriture->format('d/m/Y') }}</td>
                            <td><a href="{{ route('admin.compta.ecritures.show', $e) }}"><strong>{{ $e->numero ?? $e->journal->code . ' (brouillon)' }}</strong></a></td>
                            <td class="d-none d-md-table-cell">{{ $e->piece }}</td>
                            <td>{{ $e->libelle }}@if ($e->message)<div class="small text-muted">{{ $e->message }}</div>@endif</td>
                            <td class="cpt-num">{{ Money::fcfa($e->total_debit) }}</td>
                            <td>
                                <span class="adm-badge {{ $e->classeBadge() }}">{{ $e->libelleStatut() }}</span>
                                @if ($e->extournee)<span class="adm-badge adm-badge--muted">Extournée</span>@endif
                                @if ($e->extourne_de_id)<span class="adm-badge adm-badge--info">Extourne</span>@endif
                            </td>
                            <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.compta.ecritures.show', $e) }}">Ouvrir<span class="adm-sr-only"> {{ $e->libelle }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="cpt-vide">Aucune écriture ne correspond à ces critères.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @can('compta-valider')
            @if ($ecritures->contains(fn ($e) => $e->estBrouillon()))
                <p class="mt-2"><button type="submit" form="form-masse" class="tf-btn btn-success btn-sm">Valider les brouillons cochés</button></p>
            @endif
        @endcan
        {{ $ecritures->links('pagination::bootstrap-4') }}
    </div>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
@endpush
