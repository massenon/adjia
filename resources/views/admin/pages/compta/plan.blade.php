@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-plan'])
@section('title', $title)
@php use App\Models\Compta\Compte; @endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => 'Plan comptable SYSCOHADA', 'actif' => 'plan'])

    <div class="bg-style p-3 mb-30">
        <form method="get" class="cpt-filtres" role="search" aria-label="Rechercher un compte">
            <div class="tf-field grow">
                <label for="plan-q">Rechercher par code ou libellé (dans tout le plan)</label>
                <input id="plan-q" type="search" name="q" value="{{ $q }}" placeholder="Ex. 411, loyer, banque">
            </div>
            <button type="submit" class="tf-btn btn-primary">Rechercher</button>
            @if ($q !== '')<a class="tf-btn btn-stroke" href="{{ route('admin.compta.plan.index', ['classe' => $classe]) }}">Réinitialiser</a>@endif
            @can('compta-parametrer')
                <button type="button" class="tf-btn btn-stroke" data-bs-toggle="modal" data-bs-target="#modal-compte" data-parent="">Ajouter un sous-compte</button>
            @endcan
        </form>

        <ul class="cpt-tabs" aria-label="Classes du plan comptable">
            @foreach (Compte::CLASSES as $n => $libelle)
                <li><a href="{{ route('admin.compta.plan.index', ['classe' => $n]) }}" @if (! $recherche && $classe === $n) aria-current="page" @endif title="{{ $libelle }}">Classe {{ $n }} <span class="cpt-count">{{ $compteurs[$n] ?? 0 }}</span></a></li>
            @endforeach
        </ul>
        <p class="cpt-resume">
            <span>@if ($recherche)Résultats de « {{ $q }} » : <strong>{{ $comptes->total() }}</strong> compte(s)@else<strong>Classe {{ $classe }}</strong> : {{ Compte::CLASSES[$classe] }}@endif</span>
            @unless ($recherche)<span id="plan-compte" aria-live="polite">{{ $comptes->count() }} compte(s) affiché(s)</span>@endunless
        </p>
        @unless ($recherche)
            <div class="tf-field" style="max-width:420px">
                <label for="plan-filtre">Filtrer cette classe (instantané)</label>
                <input id="plan-filtre" type="search" data-filtre-table="#plan-table" data-filtre-compte="plan-compte" placeholder="Tapez quelques lettres ou chiffres">
            </div>
        @endunless

        <div class="table-responsive">
            <table class="table table-hover align-middle cpt-table" id="plan-table">
                <caption class="adm-sr-only">Comptes du plan comptable</caption>
                <thead>
                    <tr>
                        <th scope="col">Code</th><th scope="col">Libellé</th><th scope="col" class="d-none d-md-table-cell">Type</th>
                        <th scope="col" class="d-none d-md-table-cell">Imputation</th><th scope="col">État</th>@can('compta-parametrer')<th scope="col"><span class="adm-sr-only">Actions</span></th>@endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse ($comptes as $c)
                        <tr>
                            <td class="cpt-code"><span class="cpt-arbre-niveau" style="padding-left: {{ max($c->niveau - 1, 0) * 14 }}px">{{ $c->code }}</span></td>
                            <td class="{{ $c->actif ? '' : 'cpt-inactif' }}">{{ $c->libelle }}@if ($c->source === 'utilisateur') <span class="adm-badge adm-badge--info">Ajouté</span>@endif</td>
                            <td class="d-none d-md-table-cell">{{ ['general' => 'Général', 'client' => 'Auxiliaire client', 'fournisseur' => 'Auxiliaire fournisseur'][$c->type] }}</td>
                            <td class="d-none d-md-table-cell">{{ $c->imputable ? 'Imputable' : 'Regroupement' }}</td>
                            <td><span class="adm-badge {{ $c->actif ? 'adm-badge--success' : 'adm-badge--muted' }}">{{ $c->actif ? 'Actif' : 'Désactivé' }}</span></td>
                            @can('compta-parametrer')
                                <td class="text-end">
                                    <div class="cpt-actions justify-content-end">
                                        <button type="button" class="tf-btn btn-stroke btn-sm" data-bs-toggle="modal" data-bs-target="#modal-compte" data-parent="{{ $c->code }}">Sous-compte<span class="adm-sr-only"> de {{ $c->code }}</span></button>
                                        @if ($c->imputable)
                                            <form method="post" action="{{ route('admin.compta.plan.activation', $c) }}" @if ($c->actif) data-confirmer="Le compte {{ $c->code }} n’acceptera plus de nouvelle écriture. Ses écritures existantes ne changent pas." data-confirmer-titre="Désactiver ce compte ?" data-confirmer-bouton="Désactiver" data-danger @endif>
                                                @csrf
                                                <button class="tf-btn btn-stroke btn-sm">{{ $c->actif ? 'Désactiver' : 'Activer' }}<span class="adm-sr-only"> {{ $c->code }}</span></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="6" class="cpt-vide">Aucun compte ne correspond.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($recherche){{ $comptes->links('pagination::bootstrap-4') }}@endif
    </div>

    @can('compta-parametrer')
        @php $ouvrir = $errors->has('code') || $errors->has('parent') || $errors->has('libelle'); @endphp
        <div class="modal fade" id="modal-compte" tabindex="-1" aria-labelledby="modal-compte-titre" aria-hidden="true" @if ($ouvrir) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-compte-titre">Ajouter un sous-compte</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <form method="post" action="{{ route('admin.compta.plan.store') }}" novalidate>
                        @csrf
                        <div class="modal-body">
                            <div class="cpt-modal-cols">
                                <section aria-labelledby="sc-aide">
                                    <h3 class="h6 mb-3" id="sc-aide">À savoir</h3>
                                    <div class="cpt-modal-resume">
                                        <ul class="mb-0">
                                            <li>Un sous-compte se crée toujours <strong>sous un compte existant</strong> du plan : son code commence par celui du compte parent.</li>
                                            <li>Il comporte de 3 à 10 chiffres, sans commencer par 0.</li>
                                            <li>Sous un compte client (411) ou fournisseur (401), il devient lui aussi un compte de tiers.</li>
                                            <li>Les comptes du plan SYSCOHADA fourni ne se suppriment pas : on les désactive.</li>
                                        </ul>
                                    </div>
                                </section>
                                <section aria-labelledby="sc-form">
                                    <h3 class="h6 mb-3" id="sc-form">Nouveau sous-compte</h3>
                                    <div class="tf-field">
                                        <label for="sc-parent">Compte parent (code) *</label>
                                        <input id="sc-parent" name="parent" inputmode="numeric" value="{{ old('parent') }}" required @error('parent') aria-invalid="true" aria-describedby="sc-parent-e" @enderror>
                                        @error('parent')<span class="tf-error" id="sc-parent-e">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="tf-field">
                                        <label for="sc-code">Code du sous-compte *</label>
                                        <input id="sc-code" name="code" inputmode="numeric" value="{{ old('code') }}" required @error('code') aria-invalid="true" aria-describedby="sc-code-e" @enderror>
                                        @error('code')<span class="tf-error" id="sc-code-e">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="tf-field mb-0">
                                        <label for="sc-libelle">Libellé *</label>
                                        <input id="sc-libelle" name="libelle" value="{{ old('libelle') }}" maxlength="255" required @error('libelle') aria-invalid="true" aria-describedby="sc-libelle-e" @enderror>
                                        @error('libelle')<span class="tf-error" id="sc-libelle-e">{{ $message }}</span>@enderror
                                    </div>
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="tf-btn btn-primary">Créer le sous-compte</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
    <script>
        document.getElementById('modal-compte')?.addEventListener('show.bs.modal', function (e) {
            var p = e.relatedTarget && e.relatedTarget.dataset ? e.relatedTarget.dataset.parent : null;
            if (p !== null && p !== undefined) { document.getElementById('sc-parent').value = p; }
        });
    </script>
@endpush
